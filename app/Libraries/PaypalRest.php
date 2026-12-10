<?php

namespace App\Libraries;

/**
 * Cliente mínimo de la API REST de PayPal (Checkout / Orders v2).
 *
 * Variables del .env:
 *   PAYPAL_ENVIRONMENT   = sandbox | production
 *   PAYPAL_CLIENT_ID     = Client ID de la App (developer.paypal.com)
 *   PAYPAL_CLIENT_SECRET = Secret de la App
 *   PAYPAL_CURRENCY      = MXN
 */
class PaypalRest
{
    private string $baseUrl;
    private string $clientId;
    private string $secret;

    public function __construct()
    {
        $ambiente = strtolower(trim((string) env('PAYPAL_ENVIRONMENT', 'sandbox')));

        $this->baseUrl = $ambiente === 'production'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';

        $this->clientId = trim((string) env('PAYPAL_CLIENT_ID', ''));
        $this->secret = trim((string) env('PAYPAL_CLIENT_SECRET', ''));
    }

    public function configurado(): bool
    {
        return $this->clientId !== '' && $this->secret !== '';
    }

    /** Token OAuth2 (se reutiliza mientras no expire). */
    private function accessToken(): string
    {
        $cache = cache();
        $claveCache = 'paypal_token_' . md5($this->baseUrl . $this->clientId);

        $token = $cache->get($claveCache);
        if (is_string($token) && $token !== '') {
            return $token;
        }

        $respuesta = $this->http(
            'POST',
            '/v1/oauth2/token',
            'grant_type=client_credentials',
            [
                'Content-Type: application/x-www-form-urlencoded',
                'Authorization: Basic ' . base64_encode($this->clientId . ':' . $this->secret),
            ]
        );

        $token = (string) ($respuesta['body']['access_token'] ?? '');
        if ($respuesta['status'] !== 200 || $token === '') {
            throw new \RuntimeException('PayPal: no se pudo obtener el token de acceso (HTTP ' . $respuesta['status'] . ' '
                . ($respuesta['body']['error'] ?? '') . ': ' . ($respuesta['body']['error_description'] ?? '') . ').');
        }

        $expira = (int) ($respuesta['body']['expires_in'] ?? 3600);
        $cache->save($claveCache, $token, max(60, $expira - 300));

        return $token;
    }

    /** Crea la orden en PayPal. Regresa la respuesta completa (id, status, links). */
    public function crearOrden(array $datos, string $idempotencia): array
    {
        $respuesta = $this->api('POST', '/v2/checkout/orders', $datos, $idempotencia);

        if (!in_array($respuesta['status'], [200, 201], true) || empty($respuesta['body']['id'])) {
            throw new \RuntimeException('PayPal: no se pudo crear la orden. ' . $this->detalleError($respuesta));
        }

        return $respuesta['body'];
    }

    /** Cobra (captura) una orden aprobada por el comprador. */
    public function capturarOrden(string $paypalOrderId): array
    {
        $respuesta = $this->api(
            'POST',
            '/v2/checkout/orders/' . rawurlencode($paypalOrderId) . '/capture',
            null,
            'capture-' . $paypalOrderId
        );

        // Ya se había capturado antes (doble clic, recarga): se consulta su estado.
        if ($respuesta['status'] === 422 && $this->esErrorPaypal($respuesta, 'ORDER_ALREADY_CAPTURED')) {
            return $this->consultarOrden($paypalOrderId);
        }

        if (!in_array($respuesta['status'], [200, 201], true)) {
            throw new \RuntimeException('PayPal: no se pudo capturar el pago. ' . $this->detalleError($respuesta));
        }

        return $respuesta['body'];
    }

    public function consultarOrden(string $paypalOrderId): array
    {
        $respuesta = $this->api('GET', '/v2/checkout/orders/' . rawurlencode($paypalOrderId));

        if ($respuesta['status'] !== 200) {
            throw new \RuntimeException('PayPal: no se pudo consultar la orden. ' . $this->detalleError($respuesta));
        }

        return $respuesta['body'];
    }

    /** URL a la que se manda al comprador para aprobar el pago. */
    public static function urlAprobacion(array $orden): string
    {
        foreach ($orden['links'] ?? [] as $link) {
            if (in_array($link['rel'] ?? '', ['payer-action', 'approve'], true)) {
                return (string) $link['href'];
            }
        }

        return '';
    }

    /**
     * URL pública absoluta para PayPal (return y cancel).
     * PayPal no sigue redirecciones, por eso se usa PAYPAL_BASE_URL (https, sin barra final)
     * cuando está definida en .env.
     */
    public static function urlPublica(string $ruta): string
    {
        $base = trim((string) env('PAYPAL_BASE_URL', ''));
        if ($base === '') {
            $base = base_url();
        }

        return rtrim($base, '/') . '/' . ltrim($ruta, '/');
    }

    /**
     * Crea la orden de PayPal para un pedido de Plapers y guarda su id en
     * plap_t_orden.verify_sign (se valida al regresar con el token).
     *
     * $items: [['nombre' => ..., 'sku' => ..., 'cantidad' => int, 'precio' => float], ...]
     * $rutaRetorno / $rutaCancelar: rutas relativas del sitio.
     * Regresa ['order_id' => ..., 'approve_url' => ...].
     */
    public function crearOrdenPedido(int $idOrden, array $items, float $envio, float $total, string $rutaRetorno, string $rutaCancelar): array
    {
        $moneda = strtoupper(trim((string) env('PAYPAL_CURRENCY', 'MXN')));
        $formato = static fn ($valor) => number_format((float) $valor, 2, '.', '');

        $lineas = [];
        $sumaItems = 0.0;

        foreach ($items as $item) {
            $precio = round((float) $item['precio'], 2);
            $cantidad = (int) $item['cantidad'];

            $lineas[] = [
                'name'        => mb_substr((string) ($item['nombre'] ?: 'Placa personalizada'), 0, 127),
                'sku'         => (string) ($item['sku'] ?? ''),
                'quantity'    => (string) $cantidad,
                'unit_amount' => ['currency_code' => $moneda, 'value' => $formato($precio)],
                'category'    => 'PHYSICAL_GOODS',
            ];

            $sumaItems += $precio * $cantidad;
        }

        $sumaItems = round($sumaItems, 2);

        $unidad = [
            'reference_id' => 'PLAPERS-' . $idOrden,
            'custom_id'    => (string) $idOrden,
            'description'  => 'Plapers - Pedido #' . $idOrden,
            'amount'       => ['currency_code' => $moneda, 'value' => $formato($total)],
        ];

        // El desglose solo se manda si cuadra exacto con el total (PayPal lo exige).
        if (abs($sumaItems + $envio - $total) < 0.005) {
            $unidad['amount']['breakdown'] = [
                'item_total' => ['currency_code' => $moneda, 'value' => $formato($sumaItems)],
                'shipping'   => ['currency_code' => $moneda, 'value' => $formato($envio)],
            ];
            $unidad['items'] = $lineas;
        }

        $orden = $this->crearOrden([
            'intent'         => 'CAPTURE',
            'purchase_units' => [$unidad],
            'payment_source' => [
                'paypal' => [
                    'experience_context' => [
                        'brand_name'          => 'Plapers',
                        'locale'              => 'es-MX',
                        'shipping_preference' => 'NO_SHIPPING',
                        'user_action'         => 'PAY_NOW',
                        'return_url'          => self::urlPublica($rutaRetorno),
                        'cancel_url'          => self::urlPublica($rutaCancelar),
                    ],
                ],
            ],
        ], 'plapers-orden-' . $idOrden . '-' . bin2hex(random_bytes(4)));

        $approveUrl = self::urlAprobacion($orden);
        if ($approveUrl === '') {
            throw new \RuntimeException('PayPal no regresó la liga de pago.');
        }

        \Config\Database::connect()->table('plap_t_orden')
            ->where('id_orden', $idOrden)
            ->update(['verify_sign' => $orden['id']]);

        return ['order_id' => $orden['id'], 'approve_url' => $approveUrl];
    }

    private function api(string $metodo, string $ruta, ?array $cuerpo = null, ?string $idempotencia = null): array
    {
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->accessToken(),
            'Prefer: return=representation',
        ];

        if ($idempotencia !== null) {
            $headers[] = 'PayPal-Request-Id: ' . $idempotencia;
        }

        $json = null;
        if ($metodo === 'POST') {
            $json = $cuerpo === null ? '{}' : json_encode($cuerpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return $this->http($metodo, $ruta, $json, $headers);
    }

    private function http(string $metodo, string $ruta, ?string $cuerpo, array $headers): array
    {
        $ch = curl_init($this->baseUrl . $ruta);

        $opciones = [
            CURLOPT_CUSTOMREQUEST  => $metodo,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
        ];

        if ($cuerpo !== null) {
            $opciones[CURLOPT_POSTFIELDS] = $cuerpo;
        }

        curl_setopt_array($ch, $opciones);

        $respuesta = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        unset($ch);

        if ($respuesta === false) {
            throw new \RuntimeException('PayPal: error de conexión (' . $error . ').');
        }

        $body = json_decode((string) $respuesta, true);

        return [
            'status' => $status,
            'body'   => is_array($body) ? $body : [],
            'raw'    => (string) $respuesta,
        ];
    }

    private function esErrorPaypal(array $respuesta, string $issue): bool
    {
        foreach ($respuesta['body']['details'] ?? [] as $detalle) {
            if (($detalle['issue'] ?? '') === $issue) {
                return true;
            }
        }

        return false;
    }

    private function detalleError(array $respuesta): string
    {
        $body = $respuesta['body'];
        $texto = 'HTTP ' . $respuesta['status'];

        if (!empty($body['name'])) {
            $texto .= ' ' . $body['name'];
        }

        foreach ($body['details'] ?? [] as $detalle) {
            $texto .= ' [' . ($detalle['issue'] ?? '') . ': ' . ($detalle['description'] ?? '') . ']';
        }

        if (!empty($body['debug_id'])) {
            $texto .= ' debug_id=' . $body['debug_id'];
        }

        return $texto;
    }
}
