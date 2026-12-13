<?php

namespace App\Controllers;

use App\Models\ClienteModel;
use App\Models\UsuarioModel;

class Cliente extends BaseController
{
    /**
     * Pantalla principal del cliente.
     */
    public function index()
    {
        $session = session();

        // Solo permitir el acceso a clientes autenticados.
        if (
            !$session->has('User_ID') ||
            (int) $session->get('Rol') !== 2
        ) {
            return redirect()->to(base_url('login'));
        }

        $data = [
            'Titulo' => 'Dashboard',
            'Descripcion' => ''
        ];

        $data_nav = [
            'menu_activo' => 'dashboard'
        ];

        echo view('templates/header');
        echo view('templates/nav-top', $data_nav);
        echo view('customer/dashboard', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    /**
     * Decide si el usuario debe iniciar sesión
     * o puede continuar con su compra.
     */
    public function continuar_compra()
    {
        $session = session();

        $esClienteAutenticado =
            $session->has('User_ID') &&
            (int) $session->get('Rol') === 2;

        if (!$esClienteAutenticado) {
            return redirect()->to(
                base_url('login?redirect=carrito/paso2')
            );
        }

        return redirect()->to(base_url('carrito/paso2'));
    }

    /**
     * Paso 2 del proceso de compra.
     */
    public function paso2()
    {
        $session = session();

        if (
            !$session->has('User_ID') ||
            (int) $session->get('Rol') !== 2
        ) {
            return redirect()->to(
                base_url('login?redirect=carrito/paso2')
            );
        }

        $userId = (int) $session->get('User_ID');
        $db = \Config\Database::connect();
        $direcciones = $db->table('cat_direcciones')
            ->where('id_user', $userId)
            ->orderBy('id_direccion', 'DESC')
            ->get()->getResult();
        $facturaciones = $db->table('cat_datos_facturacion')
            ->where('id_user', $userId)
            ->orderBy('id_facturacion', 'DESC')
            ->get()->getResult();

        $data = [
            'Titulo' => 'Datos Adicionales',
            'Descripcion' => '',
            'direcciones' => $direcciones,
            'facturaciones' => $facturaciones,
            'direccionSeleccionada' => $session->get('Checkout_Id_Direccion'),
            'facturacionSeleccionada' => $session->get('Checkout_Id_Facturacion')
        ];

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view('store/step2', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    /** Guarda por separado la dirección de entrega y la fiscal elegidas. */

    public function seleccionar_domicilios()
    {
        $session = session();
        $usuarioModel = new UsuarioModel();

        if (!$session->has('User_ID') || (int) $session->get('Rol') !== 2) {
            return redirect()->to(base_url('login?redirect=carrito/paso2'));
        }

        $userId = (int) $session->get('User_ID');

        $idTipoEnvio = (int) $this->request->getPost('id_tipo_envio');
        $idTipoPago = (int) $this->request->getPost('id_tipo_pago');
        $requiereFactura = (int) $this->request->getPost('requiere_factura_hidden');

        $direccionId = (int) $this->request->getPost('id_direccion');
        $facturacionId = (int) $this->request->getPost('id_facturacion');

        // Detectar si se capturó un domicilio nuevo.
        $nuevaDireccion = $this->request->getPost('nueva_direccion') === '1';

        // El cliente siempre debe elegir tipo de envío y método de pago.
        if (!in_array($idTipoEnvio, [1, 2], true) || !in_array($idTipoPago, [1, 2], true)) {
            return redirect()->to(base_url('carrito'))
                ->with('checkout_error', 'Selecciona tu Tipo de envío y tu Método de pago.');
        }

        // ==========================================
        // 0. VALIDAR CONSTANCIA DE SITUACIÓN FISCAL (opcional)
        // ==========================================

        $archivoConstancia = null;

        if ($requiereFactura === 1) {
            $archivo = $this->request->getFile('fiscal_constancia');

            if ($archivo && $archivo->getError() !== UPLOAD_ERR_NO_FILE) {
                $errorConstancia = $this->validarConstancia($archivo);

                if ($errorConstancia !== null) {
                    return redirect()->to(base_url('carrito/paso2'))
                        ->with('checkout_address_error', $errorConstancia);
                }

                $archivoConstancia = $archivo;
            }
        }

        // ==========================================
        // 1. REGISTRAR NUEVA DIRECCIÓN DE ENTREGA
        // ==========================================

        if ($idTipoEnvio === 1 && $nuevaDireccion) {

            $token = (string) $session->get('Token');

            if ($token === '') {
                return redirect()->to(base_url('carrito/paso2'))
                    ->with('checkout_address_error', 'Tu sesión no contiene un token válido.');
            }

            // Validación en servidor: algunos navegadores (p. ej. el autocompletado de Safari)
            // envían el formulario sin Estado/País, lo que deja direcciones incompletas.
            $obligatorios = ['recibe', 'calle', 'numero', 'telefono', 'colonia', 'municipio', 'codigo_postal'];
            foreach ($obligatorios as $campo) {
                if (trim((string) $this->request->getPost('entrega_' . $campo)) === '') {
                    return redirect()->to(base_url('carrito/paso2'))
                        ->with('checkout_address_error', 'Completa todos los datos obligatorios de tu domicilio de entrega.');
                }
            }
            if ((int) $this->request->getPost('entrega_estado') < 1 || (int) $this->request->getPost('entrega_pais') < 1) {
                return redirect()->to(base_url('carrito/paso2'))
                    ->with('checkout_address_error', 'Selecciona el Estado y el País de tu domicilio de entrega.');
            }

            $resultado = $usuarioModel->registra_direccion(
                $token,
                $this->request->getPost('entrega_recibe'),
                $this->request->getPost('entrega_calle'),
                $this->request->getPost('entrega_numero'),
                $this->request->getPost('entrega_interior'),
                $this->request->getPost('entrega_colonia'),
                $this->request->getPost('entrega_municipio'),
                $this->request->getPost('entrega_estado'),
                $this->request->getPost('entrega_codigo_postal'),
                $this->request->getPost('entrega_referencia'),
                $this->request->getPost('entrega_notas_adicionales'),
                $this->request->getPost('entrega_pais'),
                $this->request->getPost('entrega_telefono')
            );

            // Verificar que se haya guardado correctamente.
            if (
                ($resultado['Code'] ?? null) !== REQUEST_SUCCESS ||
                empty($resultado['Id'])
            ) {
                return redirect()->to(base_url('carrito/paso2'))
                    ->with('checkout_address_error', 'No fue posible registrar el domicilio.');
            }

            // Recuperar el ID generado por la base de datos.
            $direccionId = (int) $resultado['Id'];
        }


        // ==========================================
        // REGISTRAR NUEVA DIRECCIÓN FISCAL
        // ==========================================

        $nuevaFacturacion = $this->request->getPost('nueva_facturacion') === '1';

        // Si no requiere factura, no debe conservar ningún domicilio fiscal.
        if ($requiereFactura !== 1) {
            $facturacionId = 0;
        }

        // Si está capturando uno nuevo, ignorar cualquier ID anterior.
        if ($requiereFactura === 1 && $nuevaFacturacion) {
            $facturacionId = 0;
        }

        if ($requiereFactura === 1 && $nuevaFacturacion) {

            $token = (string) $session->get('Token');

            if ($token === '') {
                return redirect()->to(base_url('carrito/paso2'))
                    ->with('checkout_address_error', 'Tu sesión no contiene un token válido.');
            }

            // La constancia se guarda por orden (uploads/constancias/c{id_orden}_...).
            $documentoFiscal = null;

            $resultadoFiscal = $usuarioModel->registra_facturacion(
                $token,
                $this->request->getPost('fiscal_razon_social'),
                $this->request->getPost('fiscal_rfc'),
                $this->request->getPost('fiscal_curp'),
                $this->request->getPost('fiscal_nombres'),
                $this->request->getPost('fiscal_paterno'),
                $this->request->getPost('fiscal_materno'),
                $this->request->getPost('fiscal_calle'),
                $this->request->getPost('fiscal_numero'),
                $this->request->getPost('fiscal_interior'),
                $this->request->getPost('fiscal_colonia'),
                $this->request->getPost('fiscal_municipio'),
                $this->request->getPost('fiscal_estado'),
                $this->request->getPost('fiscal_codigo_postal'),
                $this->request->getPost('fiscal_pais'),
                $this->request->getPost('fiscal_uso_cfdi'),
                $this->request->getPost('fiscal_tipo_persona'),
                $documentoFiscal
            );

            if (
                ($resultadoFiscal['Code'] ?? null) !== REQUEST_SUCCESS ||
                empty($resultadoFiscal['Id'])
            ) {
                return redirect()->to(base_url('carrito/paso2'))
                    ->with('checkout_address_error', 'No fue posible registrar los datos fiscales.');
            }

            // Recuperar el ID generado.
            $facturacionId = (int) $resultadoFiscal['Id'];
        }


        // ==========================================
        // 2. RECOGER EN OFICINA
        // ==========================================

        if ($idTipoEnvio === 2) {
            $direccionId = 0;
        }

        if ($idTipoEnvio === 1 && $direccionId <= 0) {
            return redirect()->to(base_url('carrito/paso2'))
                ->with('checkout_address_error', 'Debes seleccionar o registrar un domicilio de entrega.');
        }

        if ($requiereFactura === 1 && $facturacionId <= 0) {
            return redirect()->to(base_url('carrito/paso2'))
                ->with('checkout_address_error', 'Debes seleccionar o registrar un domicilio fiscal.');
        }

        if (!in_array($requiereFactura, [0, 1], true)) {
            return redirect()->to(base_url('carrito/paso2'))
                ->with('checkout_address_error', 'La opción de facturación no es válida.');
        }


        // ==========================================
        // 3. VALIDAR PROPIEDAD DE LOS DOMICILIOS
        // ==========================================

        if (!$usuarioModel->valida_domicilios_usuario(
            $userId,
            $direccionId,
            $facturacionId
        )) {
            return redirect()->to(base_url('carrito/paso2'))
                ->with('checkout_address_error', 'Una de las direcciones seleccionadas no pertenece a tu cuenta.');
        }

        // ==========================================
        // 4. GUARDAR DATOS EN SESIÓN
        // ==========================================

        // Constancia: se guarda temporalmente hasta que exista la orden.
        if ($requiereFactura !== 1) {
            $this->eliminarConstanciaTemporal();
        } elseif ($archivoConstancia) {
            $this->eliminarConstanciaTemporal();

            $rutaTmp = WRITEPATH . 'uploads/constancias_tmp/';
            if (!is_dir($rutaTmp)) {
                mkdir($rutaTmp, 0755, true);
            }

            $nombreTmp = 'u' . $userId . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4))
                . '.' . strtolower($archivoConstancia->getClientExtension());
            $archivoConstancia->move($rutaTmp, $nombreTmp);

            $session->set('Checkout_Constancia_Tmp', $nombreTmp);
        }

        $session->set([
            'Checkout_Id_Direccion' => $direccionId,
            'Checkout_Id_Facturacion' => $facturacionId,
            'Checkout_Id_Tipo_Envio' => $idTipoEnvio,
            'Checkout_Id_Tipo_Pago' => $idTipoPago,
            'Checkout_Requiere_Factura' => $requiereFactura
        ]);

        // ==========================================
        // 5. CONTINUAR AL PASO 3
        // ==========================================

        return redirect()->to(base_url('carrito/paso3'));
    }


    /**
     * Valida la constancia de situación fiscal: PDF o imagen, máximo 5 MB.
     * Regresa el mensaje de error o null si es válida.
     */
    private function validarConstancia($archivo): ?string
    {
        if (!$archivo->isValid() || $archivo->hasMoved()) {
            return 'No fue posible recibir la constancia de situación fiscal. Intenta nuevamente.';
        }

        $extension = strtolower($archivo->getClientExtension());
        $mime = $archivo->getMimeType();

        $permitidos = [
            'pdf'  => ['application/pdf'],
            'jpg'  => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png'  => ['image/png'],
        ];

        if (!isset($permitidos[$extension]) || !in_array($mime, $permitidos[$extension], true)) {
            return 'La constancia debe ser un archivo PDF, JPG o PNG.';
        }

        if ($archivo->getSize() > 5 * 1024 * 1024) {
            return 'La constancia no debe pesar más de 5 MB.';
        }

        return null;
    }

    /** Elimina la constancia temporal del checkout, si existe. */
    private function eliminarConstanciaTemporal(): void
    {
        $session = session();
        $nombre = basename((string) $session->get('Checkout_Constancia_Tmp'));

        if ($nombre !== '' && is_file(WRITEPATH . 'uploads/constancias_tmp/' . $nombre)) {
            @unlink(WRITEPATH . 'uploads/constancias_tmp/' . $nombre);
        }

        $session->remove('Checkout_Constancia_Tmp');
    }

    /**
     * Paso 3: Verificar orden.
     */
    public function paso3()
    {
        $session = session();

        if (
            !$session->has('User_ID') ||
            (int) $session->get('Rol') !== 2
        ) {
            return redirect()->to(base_url('login?redirect=carrito/paso2'));
        }

        $userId = (int) $session->get('User_ID');
        $db = \Config\Database::connect();

        $idDireccion = (int) $session->get('Checkout_Id_Direccion');
        $idFacturacion = (int) $session->get('Checkout_Id_Facturacion');
        $idTipoEnvio = (int) $session->get('Checkout_Id_Tipo_Envio');
        $idTipoPago = (int) $session->get('Checkout_Id_Tipo_Pago');
        $requiereFactura = (int) $session->get('Checkout_Requiere_Factura');

        // Sin tipo de envío o pago, el cliente debe elegirlos en el carrito.
        if (!in_array($idTipoEnvio, [1, 2], true) || !in_array($idTipoPago, [1, 2], true)) {
            return redirect()->to(base_url('carrito'))
                ->with('checkout_error', 'Selecciona tu Tipo de envío y tu Método de pago.');
        }

        // Envío a domicilio sin dirección (p. ej. cambió la opción en el carrito).
        if ($idTipoEnvio === 1 && $idDireccion < 1) {
            return redirect()->to(base_url('carrito/paso2'))
                ->with('checkout_address_error', 'Selecciona o registra tu domicilio de entrega.');
        }

        if ($requiereFactura === 1 && $idFacturacion < 1) {
            return redirect()->to(base_url('carrito/paso2'))
                ->with('checkout_address_error', 'Selecciona o registra tu domicilio fiscal.');
        }

        $direccion = null;
        $facturacion = null;

        if ($idDireccion > 0) {
            $direccion = $db->table('cat_direcciones')
                ->where('id_direccion', $idDireccion)
                ->where('id_user', $userId)
                ->get()->getRow();
        }

        if ($idFacturacion > 0) {
            $facturacion = $db->table('cat_datos_facturacion')
                ->where('id_facturacion', $idFacturacion)
                ->where('id_user', $userId)
                ->get()->getRow();
        }

        $data = [
            'Titulo' => 'Verificar orden',
            'Descripcion' => '',
            'direccionEnvio' => $direccion,
            'datosFacturacion' => $facturacion,
            'idTipoEnvio' => $idTipoEnvio,
            'idTipoPago' => $idTipoPago,
            'requiereFactura' => $requiereFactura,
            'constanciaAdjunta' => (string) $session->get('Checkout_Constancia_Tmp') !== '',
            'cargarScriptsCarrito' => true,
            'cargarScriptCheckoutPaso3' => true
        ];

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view('store/step3', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }


    /**
     * Orden del cliente en sesión (o null si no le pertenece / no existe).
     */
    private function ordenDelCliente(int $idOrden): ?array
    {
        $session = session();
        $userId = (int) $session->get('User_ID');

        if ($idOrden < 1 || $userId < 1) {
            return null;
        }

        return \Config\Database::connect()->table('plap_t_orden')
            ->where('id_orden', $idOrden)
            ->where('id_user', $userId)
            ->get()
            ->getRowArray();
    }

    /**
     * Regreso de PayPal después de que el cliente aprobó el pago (API REST, Orders v2).
     * Aquí el servidor COBRA la orden (capture) y, si todo cuadra, la marca como Pagada (2).
     *
     * La validación no depende de la sesión: el token (id de la orden de PayPal) debe
     * coincidir con el guardado en plap_t_orden.verify_sign al crear el pago.
     */
    public function paypal_success()
    {
        $session = session();

        $idOrden = (int) $this->request->getGet('id_orden');
        $token = trim((string) $this->request->getGet('token'));

        $resultado = $this->capturarPagoPaypal($idOrden, $token);

        if ($resultado['estado'] === 'pagado') {
            // La compra terminó: limpiar la selección del checkout.
            $session->remove([
                'Checkout_Id_Direccion',
                'Checkout_Id_Facturacion',
                'Checkout_Id_Tipo_Envio',
                'Checkout_Id_Tipo_Pago',
                'Checkout_Requiere_Factura'
            ]);
        }

        $data = [
            'Titulo' => $resultado['estado'] === 'pagado' ? 'Compra exitosa' : 'Pago no confirmado',
            'Descripcion' => '',
            'idOrden' => $resultado['estado'] === 'invalido' ? 0 : $idOrden,
            'estado' => $resultado['estado'],
            'mensaje' => $resultado['mensaje'],
        ];

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view('store/success', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    /**
     * Captura el pago en PayPal y actualiza la orden.
     * estado: pagado | pendiente | error | invalido
     */
    private function capturarPagoPaypal(int $idOrden, string $token): array
    {
        $db = \Config\Database::connect();

        $orden = $idOrden > 0
            ? $db->table('plap_t_orden')->where('id_orden', $idOrden)->get()->getRowArray()
            : null;

        if (!$orden || $token === '' || !hash_equals((string) ($orden['verify_sign'] ?? ''), $token)) {
            $this->ipnLog('error', 'REST: regreso no válido para la orden ' . $idOrden . ' token ' . $token);
            return ['estado' => 'invalido', 'mensaje' => 'No encontramos el pago de este pedido.'];
        }

        if ((int) $orden['id_estatus_pago'] === 2) {
            return ['estado' => 'pagado', 'mensaje' => ''];
        }

        try {
            $paypal = (new \App\Libraries\PaypalRest())->capturarOrden($token);
        } catch (\Throwable $e) {
            $this->ipnLog('error', 'REST: orden ' . $idOrden . ': ' . $e->getMessage());
            return [
                'estado' => 'error',
                'mensaje' => 'PayPal no pudo completar el cobro. Si el cargo aparece en tu cuenta, contáctanos con tu número de pedido.',
            ];
        }

        $unidad = $paypal['purchase_units'][0] ?? [];
        $captura = $unidad['payments']['captures'][0] ?? [];
        $estatusCaptura = (string) ($captura['status'] ?? '');
        $captureId = (string) ($captura['id'] ?? '');
        $monto = round((float) ($captura['amount']['value'] ?? 0), 2);
        $moneda = strtoupper((string) ($captura['amount']['currency_code'] ?? ''));
        $customId = (string) ($captura['custom_id'] ?? ($unidad['custom_id'] ?? ''));

        $this->ipnLog('info', 'REST: orden ' . $idOrden . ' PayPal ' . $token . ' status ' . ($paypal['status'] ?? '')
            . ' captura ' . $captureId . ' ' . $estatusCaptura . ' ' . $monto . ' ' . $moneda);

        // Validaciones: orden correcta, moneda y monto iguales al total guardado.
        $monedaEsperada = strtoupper(trim((string) env('PAYPAL_CURRENCY', 'MXN')));

        if ($customId !== (string) $idOrden || $moneda !== $monedaEsperada
            || abs($monto - round((float) $orden['total'], 2)) > 0.009) {
            $this->ipnLog('error', 'REST: datos del pago no coinciden con la orden ' . $idOrden
                . ' (custom ' . $customId . ', ' . $monto . ' ' . $moneda . ' vs ' . $orden['total'] . ')');
            return [
                'estado' => 'error',
                'mensaje' => 'El pago recibido no coincide con tu pedido. Contáctanos con tu número de pedido.',
            ];
        }

        if ($estatusCaptura !== 'COMPLETED') {
            // PENDING: PayPal lo está revisando; se queda Sin pagar hasta confirmarse.
            $db->table('plap_t_orden')
                ->where('id_orden', $idOrden)
                ->update(['txn_id' => $captureId ?: null]);

            return [
                'estado' => 'pendiente',
                'mensaje' => 'PayPal está revisando tu pago. Te avisaremos por correo en cuanto se confirme.',
            ];
        }

        $resumen = [
            'paypal_order_id' => $token,
            'capture_id'      => $captureId,
            'status'          => $estatusCaptura,
            'amount'          => $monto,
            'currency'        => $moneda,
            'payer_id'        => $paypal['payer']['payer_id'] ?? null,
            'payer_email'     => $paypal['payer']['email_address'] ?? null,
            'payer_name'      => trim(($paypal['payer']['name']['given_name'] ?? '') . ' ' . ($paypal['payer']['name']['surname'] ?? '')),
            'create_time'     => $captura['create_time'] ?? null,
        ];

        $db->table('plap_t_orden')
            ->where('id_orden', $idOrden)
            ->where('id_estatus_pago !=', 2)
            ->update([
                'id_estatus_pago' => 2,
                // Órdenes de depósito (p. ej. placas especiales) pagadas en línea después.
                'id_tipo_pago'    => 1,
                'payer_id'        => $resumen['payer_id'],
                'txn_id'          => $captureId,
                'paypal'          => json_encode($resumen, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'fecha_pagado'    => date('Y-m-d H:i:s'),
                'fecha_cancelado' => null,
            ]);

        if ($db->affectedRows() > 0) {
            $this->ipnLog('info', 'REST: orden ' . $idOrden . ' marcada como pagada.');

            $correo = (new ClienteModel())->envia_correo_estatus_pedido((int) $orden['id_user'], $idOrden);
            if ((int) ($correo['Status'] ?? 0) !== 1) {
                $this->ipnLog('error', 'REST: no se envió el correo de la orden ' . $idOrden . ': ' . ($correo['Msg'] ?? ''));
            }
        }

        return ['estado' => 'pagado', 'mensaje' => ''];
    }

    /**
     * El cliente canceló el pago en PayPal: la orden pasa a Cancelado (3).
     * El carrito se conserva para que pueda intentarlo de nuevo.
     */
    public function paypal_cancel()
    {
        $idOrden = (int) $this->request->getGet('id_orden');
        $orden = $this->ordenDelCliente($idOrden);

        $cancelada = false;

        if ($orden && (int) $orden['id_estatus_pago'] === 1) {
            $respuesta = (new ClienteModel())->orden_cancelada($idOrden);
            $cancelada = ($respuesta['Code'] ?? null) === REQUEST_SUCCESS;
        }

        $data = [
            'Titulo' => 'Compra cancelada',
            'Descripcion' => '',
            'idOrden' => $orden ? (int) $orden['id_orden'] : 0,
            'cancelada' => $cancelada,
        ];

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view('store/cancel', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    /**
     * IPN de PayPal (POST carrito/verify).
     *
     * - Se valida el mensaje con PayPal (_notify-validate).
     * - Se valida: pago completado, cuenta receptora, moneda, monto y txn_id único.
     * - Se marca la orden como Pagada (2), se guarda fecha_pagado y se envía el correo.
     *
     * Responde 200 cuando el mensaje se procesó o se descartó (PayPal deja de reenviar)
     * y 500 solo si no se pudo verificar con PayPal (PayPal lo reintentará).
     */
    public function verify()
    {
        $rawBody = (string) $this->request->getBody();

        $this->logIpn('ENTRADA ' . $this->request->getMethod() . ' desde ' . $this->request->getIPAddress()
            . ' (' . strlen($rawBody) . ' bytes)');

        if ($rawBody === '') {
            return $this->response->setStatusCode(400)->setBody('Empty notification');
        }

        parse_str($rawBody, $paypal);
        $idOrden = (int) ($paypal['custom'] ?? 0);

        $this->ipnLog('info', 'IPN recibido para la orden ' . $idOrden . ' txn ' . ($paypal['txn_id'] ?? ''));

        // 1. Verificar el mensaje con PayPal.
        $ambiente = strtolower(trim((string) env('PAYPAL_ENVIRONMENT', 'sandbox')));
        $verifyUrl = $ambiente === 'production'
            ? 'https://ipnpb.paypal.com/cgi-bin/webscr'
            : 'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr';

        $ch = curl_init($verifyUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => 'cmd=_notify-validate&' . $rawBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Connection: Close', 'User-Agent: PLAPERS-IPN'],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 20,
        ]);
        $respuestaPaypal = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errorCurl = curl_error($ch);
        unset($ch);

        if ($respuestaPaypal === false || $httpCode !== 200) {
            $this->ipnLog('error', 'IPN: no se pudo verificar con PayPal (' . $httpCode . ') ' . $errorCurl);
            return $this->response->setStatusCode(500)->setBody('Verification unavailable');
        }

        if (trim((string) $respuestaPaypal) !== 'VERIFIED') {
            $this->ipnLog('error', 'IPN: mensaje no verificado. PayPal dice: ' . trim((string) $respuestaPaypal));
            return $this->response->setStatusCode(200)->setBody('OK');
        }

        try {
            $this->procesarIpnVerificado($idOrden, $paypal);
        } catch (\Throwable $e) {
            $this->ipnLog('error', 'IPN: error procesando la orden ' . $idOrden . ': ' . $e->getMessage());
        }

        return $this->response->setStatusCode(200)->setBody('OK');
    }

    /**
     * Bitácora propia del IPN: writable/logs/paypal-ipn-AAAA-MM.log
     * Registra cada aviso recibido y su resultado (también los exitosos).
     */
    private function ipnLog(string $nivel, string $mensaje): void
    {
        $this->logIpn(strtoupper($nivel) . ' ' . $mensaje);

        // Los problemas también van al log de CodeIgniter.
        if ($nivel !== 'info') {
            log_message($nivel, $mensaje);
        }
    }

    private function logIpn(string $mensaje): void
    {
        $linea = date('Y-m-d H:i:s') . ' ' . $mensaje . PHP_EOL;
        @file_put_contents(WRITEPATH . 'logs/paypal-ipn-' . date('Y-m') . '.log', $linea, FILE_APPEND | LOCK_EX);
    }

    /** Aplica un IPN ya verificado por PayPal. */
    private function procesarIpnVerificado(int $idOrden, array $paypal): void
    {
        $estatus = trim((string) ($paypal['payment_status'] ?? ''));
        $txnId = trim((string) ($paypal['txn_id'] ?? ''));

        if ($estatus !== 'Completed') {
            $this->ipnLog('info', 'IPN: pago no completado (' . $estatus . ') para la orden ' . $idOrden);
            return;
        }

        if ($idOrden < 1 || $txnId === '') {
            $this->ipnLog('error', 'IPN: falta custom (orden) o txn_id.');
            return;
        }

        // Cuenta receptora.
        $business = strtolower(trim((string) env('PAYPAL_BUSINESS')));
        $receptor = strtolower(trim((string) ($paypal['receiver_email'] ?? '')));
        $negocio = strtolower(trim((string) ($paypal['business'] ?? '')));

        if ($business === '' || ($receptor !== $business && $negocio !== $business)) {
            $this->ipnLog('error', 'IPN: cuenta receptora no válida (' . $receptor . ') para la orden ' . $idOrden);
            return;
        }

        // Moneda.
        $moneda = strtoupper(trim((string) env('PAYPAL_CURRENCY', 'MXN')));
        if (strtoupper(trim((string) ($paypal['mc_currency'] ?? ''))) !== $moneda) {
            $this->ipnLog('error', 'IPN: moneda no válida para la orden ' . $idOrden);
            return;
        }

        $db = \Config\Database::connect();

        $orden = $db->table('plap_t_orden')
            ->where('id_orden', $idOrden)
            ->get()
            ->getRowArray();

        if (!$orden) {
            $this->ipnLog('error', 'IPN: no existe la orden ' . $idOrden);
            return;
        }

        if ((int) $orden['id_estatus_pago'] === 2) {
            $this->ipnLog('info', 'IPN: la orden ' . $idOrden . ' ya estaba pagada.');
            return;
        }

        // Monto: debe coincidir con el total guardado de la orden.
        $monto = round((float) ($paypal['mc_gross'] ?? 0), 2);
        if (abs($monto - round((float) $orden['total'], 2)) > 0.009) {
            $this->ipnLog('error', 'IPN: monto ' . $monto . ' distinto al total ' . $orden['total'] . ' de la orden ' . $idOrden);
            return;
        }

        // txn_id no usado en otra orden.
        $repetido = $db->table('plap_t_orden')
            ->where('txn_id', $txnId)
            ->where('id_orden !=', $idOrden)
            ->countAllResults();

        if ($repetido > 0) {
            $this->ipnLog('error', 'IPN: txn_id ' . $txnId . ' ya registrado en otra orden.');
            return;
        }

        if ((int) $orden['id_estatus_pago'] === 3) {
            $this->ipnLog('warning', 'IPN: se recibió el pago de la orden cancelada ' . $idOrden . '; se marca como pagada.');
        }

        $datosPaypal = [];
        foreach ($paypal as $clave => $valor) {
            $datosPaypal[] = $clave . ':' . (is_array($valor) ? json_encode($valor) : $valor);
        }

        $db->table('plap_t_orden')
            ->where('id_orden', $idOrden)
            ->update([
                'id_estatus_pago' => 2,
                'payer_id'        => $paypal['payer_id'] ?? null,
                'txn_id'          => $txnId,
                'verify_sign'     => $paypal['verify_sign'] ?? null,
                'paypal'          => implode('|', $datosPaypal),
                'fecha_pagado'    => date('Y-m-d H:i:s'),
            ]);

        $this->ipnLog('info', 'IPN: orden ' . $idOrden . ' marcada como pagada.');

        // Correo "ya recibimos tu pedido y pago" (como en plapers_prod).
        $resultado = (new ClienteModel())->envia_correo_estatus_pedido((int) $orden['id_user'], $idOrden);
        if ((int) ($resultado['Status'] ?? 0) !== 1) {
            $this->ipnLog('error', 'IPN: no se envió el correo de la orden ' . $idOrden . ': ' . ($resultado['Msg'] ?? ''));
        }
    }
}
