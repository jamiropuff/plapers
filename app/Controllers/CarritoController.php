<?php

namespace App\Controllers;

use App\Models\CatalogosModel;
use App\Models\ProductoModel;
use App\Models\CategoriaModel;
use App\Models\UsuarioModel;

class CarritoController extends BaseController
{

    protected $catalogosModel;
    protected $productoModel;
    protected $categoriaModel;
    protected $usuarioModel;

    public function __construct()
    {
        $this->catalogosModel = new CatalogosModel();
        $this->productoModel = new ProductoModel();
        $this->categoriaModel = new CategoriaModel();
        $this->usuarioModel = new UsuarioModel();
    }

    public function carrito()
    {

        $data = array(
            'Titulo' => "Carrito",
            'Descripcion' => "Carrito de compras",
            'cargarScriptsCarrito' => true
        );

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view('store/cart', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    public function catalogos()
    {
        $method = $this->request->getMethod(true);
        if ($method === 'GET') {
            $response = $this->catalogosModel->catalogos();
        } else {
            $response['Code'] = METHOD_NOT_ALLOWED;
            $response['Msg'] = MSG_METHOD_NOT_ALLOWED;
        }
        return $this->response->setJSON($response);
    }

    /**
     * POST carrito/cotizar
     * Regresa los precios y totales calculados con la misma regla que se cobra.
     * El tipo de usuario se toma de la sesión (1 si no hay sesión).
     */
    public function cotizar()
    {
        $session = session();

        $productos = $this->request->getPost('productos');
        if (is_string($productos)) {
            $productos = json_decode($productos, true);
        }

        if (!is_array($productos) || empty($productos)) {
            return $this->response->setJSON([
                'Code' => REQUEST_SUCCESS,
                'precios' => [],
                'totales' => null
            ]);
        }

        $tipoUsuario = $this->tipoUsuarioSesion();
        $idTipoEnvio = (int) $this->request->getPost('id_tipo_envio');

        try {
            $cotizacion = $this->catalogosModel->cotizarCarrito($productos, $tipoUsuario, $idTipoEnvio);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(400)->setJSON([
                'Code' => 400,
                'Msg' => $e->getMessage()
            ]);
        }

        $precios = [];
        foreach ($cotizacion['detalle'] as $registro) {
            $precios[$registro['indice']] = [
                'precio_unitario' => $registro['precio_unitario'],
                'importe' => $registro['importe'],
                'tipo_precio' => $registro['tipo_precio'],
            ];
        }

        return $this->response->setJSON([
            'Code' => REQUEST_SUCCESS,
            'tipo_usuario' => $tipoUsuario,
            'precios' => $precios,
            'totales' => [
                'total_placas' => $cotizacion['total_placas'],
                'total_productos' => $cotizacion['total_productos'],
                'subtotal' => $cotizacion['subtotal'],
                'iva' => $cotizacion['iva'],
                'envio' => $cotizacion['envio'],
                'total' => $cotizacion['total'],
            ]
        ]);
    }

    /**
     * POST carrito/opciones
     * Sincroniza en sesión el tipo de envío y el método de pago elegidos en el carrito.
     */
    public function opciones()
    {
        $session = session();

        if (!$session->has('User_ID') || (int) $session->get('Rol') !== 2) {
            // Sin sesión no hay nada que sincronizar; el paso 2 lo hará después.
            return $this->response->setJSON(['Code' => REQUEST_SUCCESS, 'sincronizado' => false]);
        }

        $tipoEnvio = (string) $this->request->getPost('tipo_envio');
        $metodoPago = strtoupper((string) $this->request->getPost('metodo_pago'));

        $idTipoEnvio = $tipoEnvio === 'true' ? 1 : ($tipoEnvio === 'false' ? 2 : 0);
        $idTipoPago = $metodoPago === 'PAYPAL' ? 1 : ($metodoPago === 'DEPOSITO' ? 2 : 0);

        if ($idTipoEnvio > 0) {
            $session->set('Checkout_Id_Tipo_Envio', $idTipoEnvio);

            // Recoger en oficina no lleva domicilio de entrega.
            if ($idTipoEnvio === 2) {
                $session->set('Checkout_Id_Direccion', 0);
            }
        }

        if ($idTipoPago > 0) {
            $session->set('Checkout_Id_Tipo_Pago', $idTipoPago);
        }

        return $this->response->setJSON([
            'Code' => REQUEST_SUCCESS,
            'sincronizado' => true,
            'id_tipo_envio' => (int) $session->get('Checkout_Id_Tipo_Envio'),
            'id_tipo_pago' => (int) $session->get('Checkout_Id_Tipo_Pago')
        ]);
    }

    /** Tipo de usuario de la sesión: 2 con descuento, 1 normal. */
    private function tipoUsuarioSesion(): int
    {
        $tipo = (int) session()->get('Tipo_Usuario');
        return $tipo === 2 ? 2 : 1;
    }

    /**
     * URL pública absoluta para PayPal (return, cancel y notify).
     * PayPal no sigue redirecciones, por eso se usa PAYPAL_BASE_URL (https, sin barra final)
     * cuando está definida en .env.
     */
    private function urlPaypal(string $ruta): string
    {
        $base = trim((string) env('PAYPAL_BASE_URL', ''));
        if ($base === '') {
            $base = base_url();
        }

        return rtrim($base, '/') . '/' . ltrim($ruta, '/');
    }

    /**
     * Mueve la constancia temporal del checkout a uploads/constancias/c{id_orden}_{YmdHis}.ext
     * y la registra en la orden.
     */
    private function guardarConstanciaOrden(int $idOrden): void
    {
        $session = session();
        $temporal = basename((string) $session->get('Checkout_Constancia_Tmp'));

        if ($temporal === '') {
            return;
        }

        $origen = WRITEPATH . 'uploads/constancias_tmp/' . $temporal;

        if (!is_file($origen)) {
            $session->remove('Checkout_Constancia_Tmp');
            return;
        }

        $extension = strtolower(pathinfo($temporal, PATHINFO_EXTENSION));
        $destinoDir = ROOTPATH . 'uploads/constancias/';

        if (!is_dir($destinoDir)) {
            mkdir($destinoDir, 0755, true);
        }

        $nombre = 'c' . $idOrden . '_' . date('YmdHis') . '.' . $extension;

        if (!rename($origen, $destinoDir . $nombre)) {
            log_message('error', 'No se pudo mover la constancia de la orden ' . $idOrden);
            return;
        }

        \Config\Database::connect()->table('plap_t_orden')
            ->where('id_orden', $idOrden)
            ->update([
                'constancia' => $nombre,
                'fecha_constancia' => date('Y-m-d H:i:s')
            ]);

        $session->remove('Checkout_Constancia_Tmp');
    }


    /**
     * Crea la orden en PayPal (Orders v2) y guarda su id en plap_t_orden.verify_sign.
     * Regresa ['order_id' => ..., 'approve_url' => ...].
     */
    private function crearOrdenPaypal(\App\Libraries\PaypalRest $paypalRest, int $idOrden, array $detalle, float $envio, float $total): array
    {
        $moneda = strtoupper(trim((string) env('PAYPAL_CURRENCY', 'MXN')));
        $formato = static fn ($valor) => number_format((float) $valor, 2, '.', '');

        $items = [];
        $sumaItems = 0.0;

        foreach ($detalle as $registro) {
            $producto = $registro['producto'];
            $precio = round((float) $registro['precio_unitario'], 2);
            $cantidad = (int) $registro['cantidad'];

            $items[] = [
                'name'        => mb_substr((string) ($producto['nom_producto'] ?? 'Placa personalizada'), 0, 127),
                'sku'         => (string) ($producto['id_producto'] ?? ''),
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
            $unidad['items'] = $items;
        }

        $orden = $paypalRest->crearOrden([
            'intent'         => 'CAPTURE',
            'purchase_units' => [$unidad],
            'payment_source' => [
                'paypal' => [
                    'experience_context' => [
                        'brand_name'          => 'Plapers',
                        'locale'              => 'es-MX',
                        'shipping_preference' => 'NO_SHIPPING',
                        'user_action'         => 'PAY_NOW',
                        'return_url'          => $this->urlPaypal('carrito/success?id_orden=' . $idOrden),
                        'cancel_url'          => $this->urlPaypal('carrito/cancel?id_orden=' . $idOrden),
                    ],
                ],
            ],
        ], 'plapers-orden-' . $idOrden . '-' . bin2hex(random_bytes(4)));

        $approveUrl = \App\Libraries\PaypalRest::urlAprobacion($orden);
        if ($approveUrl === '') {
            throw new \RuntimeException('PayPal no regresó la liga de pago.');
        }

        // verify_sign guarda el id de la orden de PayPal para validar el regreso (token).
        \Config\Database::connect()->table('plap_t_orden')
            ->where('id_orden', $idOrden)
            ->update(['verify_sign' => $orden['id']]);

        return ['order_id' => $orden['id'], 'approve_url' => $approveUrl];
    }

    /** Registra la orden (plap_t_orden) y regresa su id. */
    private function registrarOrden(string $token, int $idTipoPago, int $idEstatusPago, int $idTipoEnvio, int $idEstatusPedido, float $subtotal, float $iva, float $envio, float $total, int $idDireccion, int $idFacturacion, string $notas, int $idUso): int
    {
        $respuesta = $this->usuarioModel->registra_orden(
            $token, $idTipoPago, $idEstatusPago, $idTipoEnvio, $idEstatusPedido,
            $subtotal, $iva, $envio, $total,
            $idDireccion, $idFacturacion, $notas, $idUso
        );

        if (!isset($respuesta['Code']) || (int) $respuesta['Code'] !== REQUEST_SUCCESS) {
            throw new \RuntimeException($respuesta['Msg'] ?? 'No se pudo registrar la orden.');
        }

        $idOrden = (int) $respuesta['Id'];

        if ($idOrden < 1) {
            throw new \RuntimeException('No se obtuvo el identificador de la orden.');
        }

        return $idOrden;
    }

    /** Registra los renglones (plap_t_orden_producto) de una orden. */
    private function registrarRenglones(string $token, int $idOrden, array $detalle): void
    {
        foreach ($detalle as $registro) {
            $item = $registro['item'];
            $producto = $registro['producto'];
            $personalizacion = $item['personalizacion'] ?? [];

            $linea1 = $personalizacion['linea1'] ?? [];
            $linea2 = $personalizacion['linea2'] ?? [];
            $linea3 = $personalizacion['linea3'] ?? [];

            $respuesta = $this->usuarioModel->registra_producto(
                $token,
                $idOrden,
                (int) $producto['id_producto'],
                $registro['nom_categoria'] ?? ($item['nom_categoria'] ?? ''),
                $registro['nom_producto'] ?? ($producto['nom_producto'] ?? ($item['nom_producto'] ?? '')),
                $personalizacion['posicion'] ?? 0,
                $linea1['texto'] ?? '',
                (int) ($linea1['fuente'] ?? 0),
                (int) ($linea1['caracteres'] ?? 0),
                $linea2['texto'] ?? '',
                (int) ($linea2['fuente'] ?? 0),
                (int) ($linea2['caracteres'] ?? 0),
                $linea3['texto'] ?? '',
                (int) ($linea3['fuente'] ?? 0),
                (int) ($linea3['caracteres'] ?? 0),
                (int) ($personalizacion['color'] ?? 0),
                (int) ($personalizacion['acabado'] ?? 0),
                $item['foto'] ?? '',
                $registro['cantidad'],
                $registro['precio_unitario'],
                $registro['importe'],
                $item['imagen_personalizada'] ?? null
            );

            if (!isset($respuesta['Code']) || (int) $respuesta['Code'] !== REQUEST_SUCCESS) {
                throw new \RuntimeException($respuesta['Msg'] ?? 'No se pudo registrar un producto.');
            }
        }
    }

    /** Renglones de placas especiales: producto modelo (americana blanca), precio por cotizar. */
    private function detalleEspeciales(array $items): array
    {
        $producto = \Config\Database::connect()->table('plap_cat_productos')
            ->where('id_producto', \App\Controllers\Placas::ID_PRODUCTO_ESPECIAL)
            ->get()
            ->getRowArray();

        if (!$producto) {
            throw new \RuntimeException('El producto modelo de las placas especiales no existe.');
        }

        $detalle = [];

        foreach ($items as $item) {
            $cantidad = (int) ($item['cantidad'] ?? 0);

            if ($cantidad < 1) {
                throw new \RuntimeException('Cantidad no válida en una placa especial.');
            }

            $detalle[] = [
                'item' => $item,
                'producto' => $producto,
                'cantidad' => $cantidad,
                'precio_unitario' => 0,
                'importe' => 0,
                'nom_categoria' => 'Placa especial',
                'nom_producto' => 'PLACA ESPECIAL',
            ];
        }

        return $detalle;
    }

    public function procesarCompra()
    {
        $db = \Config\Database::connect();
        $session = session();

        try {

            // 1. Validar sesión
            $idUsuario = (int) $session->get('User_ID');
            $tipoUsuario = (int) $session->get('Tipo_Usuario');
            $token = (string) $session->get('Token');

            if (!$idUsuario || !$token || !in_array($tipoUsuario, [1, 2], true)) {
                return $this->response->setStatusCode(401)->setJSON([
                    'Code' => 400,
                    'Msg' => 'Tu sesión no es válida. Inicia sesión nuevamente.'
                ]);
            }

            // 2. Recibir productos
            $productosCarrito = $this->request->getPost('productos');

            if (is_string($productosCarrito)) {
                $productosCarrito = json_decode($productosCarrito, true);
            }

            if (!is_array($productosCarrito) || empty($productosCarrito)) {
                throw new \RuntimeException('El carrito está vacío o no es válido.');
            }

            if ($this->request->getPost('autorizacion_compra') !== '1') {
                throw new \RuntimeException('Debes autorizar tu compra.');
            }

            // 3. Datos de envío y pago: se toman de la SESIÓN (paso 2 / carrito),
            //    no del navegador, para que lo guardado sea lo que el cliente eligió.
            $idTipoEnvio = (int) $session->get('Checkout_Id_Tipo_Envio');
            $idTipoPago = (int) $session->get('Checkout_Id_Tipo_Pago');

            $idDireccion = (int) $session->get('Checkout_Id_Direccion');
            $idFacturacion = (int) $session->get('Checkout_Id_Facturacion');
            $requiereFactura = (int) $session->get('Checkout_Requiere_Factura');

            $notas = trim((string) $this->request->getPost('notas_adicionales'));

            if (!in_array($idTipoEnvio, [1, 2], true)) {
                throw new \RuntimeException('Selecciona tu tipo de envío en el carrito.');
            }

            if (!in_array($idTipoPago, [1, 2], true)) {
                throw new \RuntimeException('Selecciona tu método de pago en el carrito.');
            }

            if ($idTipoEnvio === 1 && $idDireccion < 1) {
                throw new \RuntimeException('Selecciona una dirección de entrega.');
            }

            if ($requiereFactura === 1 && $idFacturacion < 1) {
                throw new \RuntimeException('Selecciona tus datos de facturación.');
            }

            if ($idTipoEnvio === 2) {
                $idDireccion = 0;
            }

            if ($requiereFactura !== 1) {
                $idFacturacion = 0;
            }

            // 4. Separar placas normales (se cobran) y especiales (precio por cotizar).
            $productosNormales = [];
            $productosEspeciales = [];

            foreach ($productosCarrito as $item) {
                $imagen = trim((string) ($item['imagen_personalizada'] ?? ''));

                if ($imagen === '') {
                    $productosNormales[] = $item;
                    continue;
                }

                if (
                    !preg_match(\App\Controllers\Placas::ESPECIAL_PATRON, $imagen) ||
                    !is_file(ROOTPATH . 'uploads/especiales/' . $imagen)
                ) {
                    throw new \RuntimeException('No se encontró la imagen de una placa especial. Elimínala del carrito y vuelve a crearla.');
                }

                $item['imagen_personalizada'] = $imagen;
                $productosEspeciales[] = $item;
            }

            $hayNormales = !empty($productosNormales);
            $hayEspeciales = !empty($productosEspeciales);

            // Carrito solo con especiales: no hay cobro en línea, siempre depósito.
            if (!$hayNormales) {
                $idTipoPago = 2;
            }

            // 5-7. Precios reales desde MySQL (misma regla que /carrito/cotizar)
            $detalle = [];
            $subtotal = $iva = $envio = $total = 0.0;

            if ($hayNormales) {
                $cotizacion = $this->catalogosModel->cotizarCarrito(
                    $productosNormales,
                    $tipoUsuario,
                    $idTipoEnvio
                );

                $detalle = $cotizacion['detalle'];
                $subtotal = $cotizacion['subtotal'];
                $iva = $cotizacion['iva'];
                $envio = $cotizacion['envio'];
                $total = $cotizacion['total'];
            }

            $detalleEspecial = $hayEspeciales ? $this->detalleEspeciales($productosEspeciales) : [];

            // 8. Obtener el token y preparar registro
            $idEstatusPago = 1;   // Sin pagar
            $idEstatusPedido = 1; // Pendiente
            $idUso = 0;

            // PayPal (API REST): las claves deben existir antes de registrar la orden.
            $paypalRest = new \App\Libraries\PaypalRest();

            if ($idTipoPago === 1 && !$paypalRest->configurado()) {
                throw new \RuntimeException('El pago con PayPal no está disponible por el momento.');
            }

            // 9. Iniciar transacción
            $db->transBegin();

            $idOrden = 0;
            $idOrdenEspecial = 0;

            if ($hayNormales) {
                $idOrden = $this->registrarOrden(
                    $token, $idTipoPago, $idEstatusPago, $idTipoEnvio, $idEstatusPedido,
                    $subtotal, $iva, $envio, $total,
                    $idDireccion, $idFacturacion, $notas, $idUso
                );
                $this->registrarRenglones($token, $idOrden, $detalle);
            }

            // Orden de placas especiales: depósito, importes en 0 (por cotizar).
            if ($hayEspeciales) {
                $idOrdenEspecial = $this->registrarOrden(
                    $token, 2, $idEstatusPago, $idTipoEnvio, $idEstatusPedido,
                    0, 0, 0, 0,
                    $idDireccion, $idFacturacion, $notas, $idUso
                );
                $this->registrarRenglones($token, $idOrdenEspecial, $detalleEspecial);
            }

            // 11. Verificar y confirmar transacción
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Error al guardar la orden y sus productos.');
            }

            $db->transCommit();

            $idOrdenPrincipal = $idOrden ?: $idOrdenEspecial;

            // Constancia de situación fiscal (si se adjuntó en el paso 2).
            if ($requiereFactura === 1) {
                try {
                    $this->guardarConstanciaOrden($idOrdenPrincipal);

                    // Orden mixta: la orden especial usa la misma constancia.
                    if ($idOrden && $idOrdenEspecial) {
                        $constancia = $db->table('plap_t_orden')
                            ->select('constancia, fecha_constancia')
                            ->where('id_orden', $idOrden)
                            ->get()
                            ->getRowArray();

                        if (!empty($constancia['constancia'])) {
                            $db->table('plap_t_orden')
                                ->where('id_orden', $idOrdenEspecial)
                                ->update($constancia);
                        }
                    }
                } catch (\Throwable $e) {
                    log_message('error', 'Error guardando constancia de la orden ' . $idOrdenPrincipal . ': ' . $e->getMessage());
                }
            }


            // ==========================================
            // CREAR LA ORDEN EN PAYPAL (API REST)
            // ==========================================

            $paypal = null;

            if ($hayNormales && $idTipoPago === 1) {
                try {
                    $paypal = $this->crearOrdenPaypal($paypalRest, $idOrden, $detalle, $envio, $total);
                } catch (\Throwable $e) {
                    log_message('error', 'PayPal: orden ' . $idOrden . ': ' . $e->getMessage());

                    // La orden no podrá pagarse: se cancela para no dejarla pendiente.
                    $db->table('plap_t_orden')
                        ->where('id_orden', $idOrden)
                        ->where('id_estatus_pago', 1)
                        ->update(['id_estatus_pago' => 3, 'fecha_cancelado' => date('Y-m-d H:i:s')]);

                    $msg = 'No fue posible conectar con PayPal. Intenta de nuevo en unos minutos.';
                    if ($idOrdenEspecial) {
                        $msg .= ' Tu solicitud de placas especiales sí se registró (pedido #' . $idOrdenEspecial . ').';
                    }

                    throw new \RuntimeException($msg);
                }
            }

            // 12. Enviar correo de depósito DESPUÉS del commit
            if ($hayNormales && $idTipoPago === 2) {
                try {
                    $datosOrden = [
                        'id_user' => $idUsuario,
                        'id_tipo_pago' => $idTipoPago,
                        'id_tipo_envio' => $idTipoEnvio,
                        'id_estatus_pago' => $idEstatusPago,
                        'id_estatus_pedido' => $idEstatusPedido,
                        'subtotal' => $subtotal,
                        'iva' => $iva,
                        'envio' => $envio,
                        'total' => $total,
                        'id_direccion' => $idDireccion,
                        'id_facturacion' => $idFacturacion,
                        'id_uso' => $idUso,
                        'observaciones_usuario' => $notas
                    ];

                    $correo = $this->usuarioModel->envia_correo_orden(
                        $idUsuario,
                        $idOrden,
                        $idTipoPago,
                        $datosOrden
                    );

                    if ((int) ($correo['Status'] ?? 0) !== 1) {
                        log_message('error', 'No se envió el correo con datos bancarios de la orden ' . $idOrden);
                    }
                } catch (\Throwable $e) {
                    log_message('error', 'Error enviando correo de orden ' . $idOrden . ': ' . $e->getMessage());
                }
            }

            // Correo de solicitud de placas especiales (precio por cotizar).
            if ($idOrdenEspecial) {
                try {
                    if (!$this->usuarioModel->envia_correo_especiales($idUsuario, $idOrdenEspecial)) {
                        log_message('error', 'No se envió el correo de placas especiales de la orden ' . $idOrdenEspecial);
                    }
                } catch (\Throwable $e) {
                    log_message('error', 'Error enviando correo de especiales ' . $idOrdenEspecial . ': ' . $e->getMessage());
                }
            }

            // Sin PayPal pendiente, la compra terminó aquí: limpiar la selección del checkout.
            // (PayPal la limpia al regresar a carrito/success).
            if ($paypal === null) {
                $session->remove([
                    'Checkout_Id_Direccion',
                    'Checkout_Id_Facturacion',
                    'Checkout_Id_Tipo_Envio',
                    'Checkout_Id_Tipo_Pago',
                    'Checkout_Requiere_Factura'
                ]);
            }

            return $this->response->setJSON([
                'Code' => REQUEST_SUCCESS,
                'success' => true,
                'Msg' => 'La orden y sus productos se registraron correctamente.',
                'Id' => $idOrdenPrincipal,
                'orden_especial' => $idOrdenEspecial ?: null,
                'solo_especiales' => !$hayNormales,
                'total' => $total,
                'tipo_pago' => $idTipoPago,
                'tipo_envio' => $idTipoEnvio,
                'paypal' => $paypal
            ]);
        } catch (\Throwable $e) {

            if ($db->transStatus() !== false) {
                $db->transRollback();
            } else {
                $db->transRollback();
            }

            log_message('error', 'Error procesando compra: ' . $e->getMessage());

            return $this->response->setStatusCode(400)->setJSON([
                'Code' => 400,
                'success' => false,
                'Msg' => $e->getMessage()
            ]);
        }
    }
}
