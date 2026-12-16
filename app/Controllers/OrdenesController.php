<?php

namespace App\Controllers;

use App\Models\OrdenModel;
use App\Models\CatTipoPagoModel;
use App\Models\CatEstatusPagoModel;
use App\Models\CatTipoEnvioModel;
use App\Models\CatEstatusPedidoModel;
use App\Libraries\XlsxSimple;
use Config\PanelAccesos;

class OrdenesController extends BaseController
{
    /** folio_orden(): órdenes ligadas (compra mixta). */
    protected $helpers = ['orden'];

    /**
     * Placas especiales: true = el personal captura el envío a mano.
     * false = se respeta el envío calculado al comprar ($192 por cada 20 placas).
     */
    public const ENVIO_ESPECIAL_MANUAL = false;


    public function ordenes_activas()
    {
        $session = session();

        // 🔐 Validar sesión y rol
        if (!PanelAccesos::puede('ordenes')) {
            return redirect()->to('/login');
        }

        $Id_Rol = $session->Rol;

        // 📊 Datos
        $data_main = [
            'menu' => 'ordenes',
        ];

        // 🧭 Breadcrumb
        $data_breadcrumb = [
            'title' => 'Órdenes Activas',
            'icon' => '<i class="fa-solid fa-file-invoice"></i>'
        ];

        // 📎 Sesión
        $data_session = [
            "session" => $session
        ];

        $data_footer = [
            'menu' => 'ordenes'
        ];

        // 🖼️ Vistas
        echo view('admin/templates/header');
        echo view('admin/templates/nav-top', $data_session);
        echo view('admin/templates/nav-aside');
        echo view('admin/templates/breadcrumb', $data_breadcrumb);
        echo view('admin/ordenes/activas', $data_main);
        echo view('admin/templates/footer', $data_footer);
        echo view('admin/scripts/ordenes', $data_session);
        echo view('admin/templates/end', $data_footer);
    }

    public function ordenes_activasJSON()
    {
        $session = session();

        // 🔐 Validar sesión y rol
        if (!PanelAccesos::puede('ordenes')) {
            return redirect()->to('/login');
        }

        $Id_Rol = $session->Rol;

        // 📥 Filtros (POST)
        if ($this->request->getMethod() === 'post') {
            $Id_Tipo_Pago = (int)$this->request->getPost('id_tipo_pago_search');
            $Id_Estatus_Pago = (int)$this->request->getPost('id_estatus_pago_search');
            $Id_Tipo_Envio = (int)$this->request->getPost('id_tipo_envio_search');
            $Id_Estatus_Pedido = (int)$this->request->getPost('id_estatus_pedido_search');
        } else {
            $Id_Tipo_Pago = 0;
            $Id_Estatus_Pago = 0;
            $Id_Tipo_Envio = 0;
            $Id_Estatus_Pedido = 0;
        }

        // 📦 Modelos de catálogos
        $tipoPagoModel = new CatTipoPagoModel();
        $estatusPagoModel = new CatEstatusPagoModel();
        $tipoEnvioModel = new CatTipoEnvioModel();
        $estatusPedidoModel = new CatEstatusPedidoModel();

        // 📦 Modelo principal
        $ordenModel = new OrdenModel();

        // 📊 Datos
        $response = [
            'menu' => 'ordenes_activas',
            'data' => $ordenModel->obtieneDatosOrden(
                $Id_Rol,
                $Id_Tipo_Pago,
                $Id_Tipo_Envio,
                $Id_Estatus_Pago,
                $Id_Estatus_Pedido
            ),
            'tipoPago' => $tipoPagoModel->lista(),
            'estatusPago' => $estatusPagoModel->lista(),
            'tipoEnvio' => $tipoEnvioModel->lista(),
            'estatusPedido' => $estatusPedidoModel->lista()
        ];

        return $this->response->setJSON($response);
    }

    public function orden($idOrden = null)
    {

        $session = session();
        $data["Titulo"] = "Ficha";


        // Obtener ID desde la URL si no viene como parámetro
        if ($idOrden === null) {
            $idOrden = $this->request->getUri()->getSegment(4);
        }

        if (empty($idOrden)) {
            $data["Msg"]  = "No se encontraron los productos";
            $data["Code"] = INVALID_REQUEST;
        } else {

            $ordenModel = new OrdenModel();

            // Productos de la orden
            $data["Data"] = $ordenModel->obtieneDatosOrdenProducto($idOrden);

            // Tipo de envío
            $data["TipoEnvio"] = $ordenModel->listaEnvio();
        }

        $Id_Rol = $session->Rol;

        // Breadcrumb
        $data_breadcrumb = [
            'title' => 'Órdenes Activas',
            'icon' => '<i class="fa-solid fa-file-invoice"></i>'
        ];

        // Sesión
        $data_session = [
            "session" => $session
        ];

        $data_footer = [
            'menu' => 'ordenes'
        ];

        // echo "<pre>", var_dump($data), "</pre>";

        // Vistas
        echo view('admin/templates/header');
        echo view('admin/templates/nav-top', $data_session);
        echo view('admin/templates/nav-aside');
        echo view('admin/templates/breadcrumb', $data_breadcrumb);
        echo view('admin/ordenes/orden', $data);
        echo view('admin/templates/footer', $data_footer);
        // echo view('admin/scripts/ordenes', $data_session);
        echo view('admin/templates/end', $data_footer);
    }

    public function productos()
    {
        $session = session();
        $data["Titulo"] = "Productos";

        $method = $this->request->getMethod(true); // TRUE = uppercase

        if ($method === "GET") {

            $Id_Orden = $this->request->uri->getSegment(4);

            if (empty($Id_Orden)) {

                $data["Msg"]  = "No se encontraron los productos";
                $data["Code"] = INVALID_REQUEST;
            } else {

                $ordenModel = model('App\Models\OrdenModel');

                $data["Productos"] = $ordenModel->obtieneDatosOrdenProducto($Id_Orden);
                $data["TipoEnvio"] = $ordenModel->listaEnvio();
                $data["Cotizacion"] = $ordenModel->estadoCotizacion((int) $Id_Orden);
                $data["EnvioManual"] = self::ENVIO_ESPECIAL_MANUAL;
                $data["PuedeCotizar"] = PanelAccesos::puede('cotizar');
                $data["VerDatosCliente"] = PanelAccesos::puede('datos_cliente');
                $data["VerImportes"] = PanelAccesos::puede('ver_importes');
            }
        } else {

            $data["Code"] = METHOD_NOT_ALLOWED;
            $data["Msg"]  = MSG_METHOD_NOT_ALLOWED;
        }

        $Id_Rol = $session->Rol;

        // Breadcrumb
        $data_breadcrumb = [
            'title' => 'Productos',
            'icon' => '<i class="fa-solid fa-box"></i>'
        ];

        // Sesión
        $data_session = [
            "session" => $session
        ];

        $data_footer = [
            'menu' => 'productos'
        ];

        // echo "<pre>", var_dump($data), "</pre>";

        // Vistas
        echo view('admin/templates/header');
        echo view('admin/templates/nav-top', $data_session);
        echo view('admin/templates/nav-aside');
        echo view('admin/templates/breadcrumb', $data_breadcrumb);
        echo view('admin/ordenes/producto', $data);
        echo view('admin/templates/footer', $data_footer);
        echo view('admin/scripts/ordenes_productos', $data);
        echo view('admin/templates/end', $data_footer);
    }

    /* =====================================================
       PLACAS ESPECIALES: costo y correo con el total a pagar
    ===================================================== */

    private function puedeCotizar(): bool
    {
        return PanelAccesos::puede('cotizar');
    }

    private function jsonError(string $msg, int $status = 400)
    {
        return $this->response->setStatusCode($status)->setJSON(['ok' => false, 'msg' => $msg]);
    }

    /** POST panel/ordenes/especial/precio: guarda el precio unitario (IVA incluido) de una placa especial. */
    public function guardarPrecioEspecial()
    {
        if (!$this->puedeCotizar()) {
            return $this->jsonError('No tienes permiso para cotizar placas.', 403);
        }

        $idOrden = (int) $this->request->getPost('id_orden');
        $idOrdenProducto = (int) $this->request->getPost('id_orden_producto');
        $precio = round((float) $this->request->getPost('precio'), 2);

        if ($precio <= 0) {
            return $this->jsonError('Captura un precio mayor a 0.');
        }

        $db = \Config\Database::connect();

        $orden = $db->table('plap_t_orden')
            ->select('id_orden, id_estatus_pago, fecha_cotizacion')
            ->where('id_orden', $idOrden)
            ->get()
            ->getRowArray();

        if (!$orden) {
            return $this->jsonError('No se encontró la orden.', 404);
        }

        if ((int) $orden['id_estatus_pago'] !== 1) {
            return $this->jsonError('La orden ya está pagada o cancelada; no se puede cambiar el precio.');
        }

        $renglon = $db->table('plap_t_orden_producto')
            ->select('id_orden_producto, cantidad, precio_unitario, imagen_personalizada')
            ->where('id_orden_producto', $idOrdenProducto)
            ->where('id_orden', $idOrden)
            ->get()
            ->getRowArray();

        if (!$renglon || trim((string) $renglon['imagen_personalizada']) === '') {
            return $this->jsonError('La placa no es especial o no pertenece a la orden.');
        }

        $ordenModel = new OrdenModel();
        $antes = $ordenModel->estadoCotizacion($idOrden);

        $importe = round($precio * (int) $renglon['cantidad'], 2);

        $db->transStart();

        $db->table('plap_t_orden_producto')
            ->where('id_orden_producto', $idOrdenProducto)
            ->update(['precio_unitario' => $precio, 'total' => $importe]);

        $envioManual = null;
        if (self::ENVIO_ESPECIAL_MANUAL && $this->request->getPost('envio') !== null) {
            $envioManual = (float) $this->request->getPost('envio');
        }

        $totales = $ordenModel->recalculaTotales($idOrden, $envioManual);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('No se pudo guardar el precio, intenta de nuevo.', 500);
        }

        // El modal se abre solo cuando este guardado completó la cotización
        // y el correo aún no se ha enviado; el botón permite reenviarlo.
        $completo = $totales['pendientes'] === 0;
        $abrirCorreo = $completo && $antes['pendientes'] > 0 && empty($orden['fecha_cotizacion']);

        return $this->response->setJSON([
            'ok'         => true,
            'importe'    => $importe,
            'totales'    => $totales,
            'completo'   => $completo,
            'abrir_correo' => $abrirCorreo,
            'correo'     => $abrirCorreo ? model('App\Models\UsuarioModel')->borrador_correo_cotizacion($idOrden) : null,
        ]);
    }

    /** GET panel/ordenes/especial/correo/{id}: borrador del correo (para reenviar). */
    public function borradorCorreoCotizacion($idOrden = null)
    {
        if (!$this->puedeCotizar()) {
            return $this->jsonError('No tienes permiso.', 403);
        }

        $idOrden = (int) $idOrden;
        $estado = (new OrdenModel())->estadoCotizacion($idOrden);

        if ($estado['especiales'] === 0 || $estado['pendientes'] > 0) {
            return $this->jsonError('Primero asigna el costo de todas las placas especiales.');
        }

        return $this->response->setJSON([
            'ok'     => true,
            'correo' => model('App\Models\UsuarioModel')->borrador_correo_cotizacion($idOrden),
        ]);
    }

    /** POST panel/ordenes/especial/correo: envía (o reenvía) el correo con el total a pagar. */
    public function enviarCorreoCotizacion()
    {
        if (!$this->puedeCotizar()) {
            return $this->jsonError('No tienes permiso.', 403);
        }

        $idOrden = (int) $this->request->getPost('id_orden');
        $asunto = trim((string) $this->request->getPost('asunto'));
        $mensaje = trim((string) $this->request->getPost('mensaje'));

        if ($asunto === '' || $mensaje === '') {
            return $this->jsonError('El asunto y el mensaje son obligatorios.');
        }

        $estado = (new OrdenModel())->estadoCotizacion($idOrden);
        if ($estado['especiales'] === 0 || $estado['pendientes'] > 0) {
            return $this->jsonError('Primero asigna el costo de todas las placas especiales.');
        }

        $resultado = model('App\Models\UsuarioModel')->envia_correo_cotizacion(
            $idOrden,
            mb_substr($asunto, 0, 200),
            mb_substr($mensaje, 0, 5000)
        );

        if ((int) $resultado['Status'] !== 1) {
            return $this->jsonError($resultado['Msg'], 500);
        }

        $fecha = date('Y-m-d H:i:s');
        \Config\Database::connect()->table('plap_t_orden')
            ->where('id_orden', $idOrden)
            ->update(['fecha_cotizacion' => $fecha]);

        return $this->response->setJSON(['ok' => true, 'msg' => $resultado['Msg'], 'fecha' => $fecha]);
    }

    /* =====================================================
       CAMBIO DE ESTATUS DESDE ÓRDENES ACTIVAS
    ===================================================== */

    /** Estatus de pedido "Fabricado": solo los marca Producción (rol 5). */
    private const ESTATUS_FABRICADO = [3, 7];

    /** Estatus de pedido "Finalizado": la orden sale de Activas. */
    private const ESTATUS_FINALIZADO = [8, 9];

    /** Estatus de pedido "En producción": piden fecha de entrega. */
    private const ESTATUS_PRODUCCION = [2, 6];

    /** GET panel/ordenes/estatus/correo?tipo=pago|pedido&id_orden=&id_estatus= : borrador del correo. */
    public function borradorCorreoEstatus()
    {
        if (!PanelAccesos::puede('ordenes')) {
            return $this->jsonError('No tienes permiso.', 403);
        }

        $tipo = $this->request->getGet('tipo') === 'pago' ? 'pago' : 'pedido';
        $idOrden = (int) $this->request->getGet('id_orden');
        $idEstatus = (int) $this->request->getGet('id_estatus');

        $correo = model('App\Models\UsuarioModel')->borrador_correo_estatus($idOrden, $tipo, $idEstatus);

        return $this->response->setJSON(['ok' => true, 'correo' => $correo]);
    }

    /** Envía el correo de estatus si el personal lo pidió. Regresa el mensaje para el panel. */
    private function correoEstatusSolicitado(int $idOrden): ?array
    {
        if ($this->request->getPost('enviar_correo') !== '1') {
            return null;
        }

        $asunto = trim((string) $this->request->getPost('asunto'));
        $mensaje = trim((string) $this->request->getPost('mensaje'));

        if ($asunto === '' || $mensaje === '') {
            return ['Status' => 0, 'Msg' => 'No se envió el correo: falta el asunto o el mensaje.'];
        }

        return model('App\Models\UsuarioModel')->envia_correo_estatus(
            $idOrden,
            mb_substr($asunto, 0, 200),
            mb_substr($mensaje, 0, 5000)
        );
    }

    /** POST panel/ordenes/estatus/pago */
    public function cambiarEstatusPago()
    {
        $session = session();
        if (!PanelAccesos::puede('cambiar_pago')) {
            return $this->jsonError('No tienes permiso para cambiar el estatus de pago.', 403);
        }

        $idOrden = (int) $this->request->getPost('id_orden');
        $idEstatusPago = (int) $this->request->getPost('id_estatus_pago');

        $ordenModel = new OrdenModel();
        $orden = $ordenModel->estadoOrden($idOrden);
        $estatus = $ordenModel->catEstatusPago($idEstatusPago);

        if (!$orden) {
            return $this->jsonError('No se encontró la orden.', 404);
        }
        if (!$estatus) {
            return $this->jsonError('Selecciona un estatus de pago válido.');
        }
        if ((int) $orden['id_estatus_pago'] === $idEstatusPago) {
            return $this->jsonError('La orden ya tiene el estatus "' . $estatus['estatus_pago'] . '".');
        }
        if ($idEstatusPago === 2) {
            $cotizacion = $ordenModel->estadoCotizacion($idOrden);
            if ($cotizacion['pendientes'] > 0 || (float) $orden['total'] <= 0) {
                return $this->jsonError('La orden tiene placas especiales sin costo; asígnalo antes de marcarla como pagada.');
            }
        }

        if (!$ordenModel->cambiaEstatusPago($idOrden, $idEstatusPago, (int) $session->get('User_ID'))) {
            return $this->jsonError('No se pudo actualizar la orden, intenta de nuevo.', 500);
        }

        $correo = $idEstatusPago === 2 ? $this->correoEstatusSolicitado($idOrden) : null;

        return $this->response->setJSON([
            'ok'              => true,
            'msg'             => 'Estatus de pago actualizado a "' . $estatus['estatus_pago'] . '".',
            'correo'          => $correo,
            'id_estatus_pago' => $idEstatusPago,
            'estatus_pago'    => $estatus['estatus_pago'],
            'sale_de_activas' => $idEstatusPago === 3,
        ]);
    }

    /** POST panel/ordenes/estatus/pedido */
    public function cambiarEstatusPedido()
    {
        $session = session();
        $rol = (int) $session->get('Rol');
        if (!PanelAccesos::puede('ordenes', $rol)) {
            return $this->jsonError('No tienes permiso para cambiar el estatus del pedido.', 403);
        }

        $idOrden = (int) $this->request->getPost('id_orden');
        $idEstatusPedido = (int) $this->request->getPost('id_estatus_pedido');

        $ordenModel = new OrdenModel();
        $orden = $ordenModel->estadoOrden($idOrden);
        $estatus = $ordenModel->catEstatusPedido($idEstatusPedido);

        if (!$orden) {
            return $this->jsonError('No se encontró la orden.', 404);
        }
        $tipoEnvio = (int) $orden['id_tipo_envio'] > 0 ? (int) $orden['id_tipo_envio'] : 1;
        if (!$estatus || (int) $estatus['id_tipo_envio'] !== $tipoEnvio) {
            return $this->jsonError('Selecciona un estatus de pedido válido para el tipo de envío de la orden.');
        }

        $esFabricado = in_array($idEstatusPedido, self::ESTATUS_FABRICADO, true);
        if ($rol === 5 && !$esFabricado) {
            return $this->jsonError('Producción solo puede marcar el pedido como Fabricado.', 403);
        }
        if ($rol !== 5 && $esFabricado) {
            return $this->jsonError('Solo Producción puede marcar el pedido como Fabricado.', 403);
        }
        $pagoActual = (int) $orden['id_estatus_pago'];
        // Órdenes canceladas o finalizadas: solo el Administrador (como en plapers_prod).
        $enHistorial = $pagoActual === 3 || in_array((int) $orden['id_estatus_pedido'], self::ESTATUS_FINALIZADO, true);
        if ($enHistorial && !PanelAccesos::puede('cambiar_pedido_historial', $rol)) {
            return $this->jsonError('No tienes permiso para modificar pedidos finalizados o cancelados.', 403);
        }

        // "Pendiente" se permite sin pago; al reactivar una cancelada, el pago vuelve a Sin pagar.
        $esPendiente = $idEstatusPedido === 1 || $idEstatusPedido === 5;
        if (!$esPendiente && $pagoActual !== 2) {
            return $this->jsonError('La orden debe estar PAGADA para modificar el estatus del pedido.');
        }
        $nuevoPago = $esPendiente && $pagoActual === 3 ? 1 : null;

        if ((int) $orden['id_estatus_pedido'] === $idEstatusPedido && $nuevoPago === null) {
            return $this->jsonError('El pedido ya tiene el estatus "' . $estatus['estatus_pedido'] . '".');
        }

        $fechaEntrega = null;
        if (in_array($idEstatusPedido, self::ESTATUS_PRODUCCION, true)) {
            $fechaEntrega = (string) $this->request->getPost('fecha_entrega');
            $fecha = \DateTime::createFromFormat('!Y-m-d', $fechaEntrega);
            if (!$fecha || $fecha->format('Y-m-d') !== $fechaEntrega) {
                return $this->jsonError('Captura la fecha de entrega de producción.');
            }
            if ($fechaEntrega <= date('Y-m-d')) {
                return $this->jsonError('La fecha de entrega debe ser posterior a hoy.');
            }
        }

        $texto = trim((string) $this->request->getPost('mensaje'));

        if (!$ordenModel->cambiaEstatusPedido($idOrden, $idEstatusPedido, (int) $session->get('User_ID'), $fechaEntrega, $texto !== '' ? $texto : null, $nuevoPago)) {
            return $this->jsonError('No se pudo actualizar el pedido, intenta de nuevo.', 500);
        }

        $conCorreo = !$esFabricado && $idEstatusPedido !== 1 && $idEstatusPedido !== 5;
        $correo = $conCorreo ? $this->correoEstatusSolicitado($idOrden) : null;

        // Producción solo ve pedidos "En producción"; los demás salen al finalizar.
        $saleDeActivas = $rol === 5
            ? !in_array($idEstatusPedido, self::ESTATUS_PRODUCCION, true)
            : in_array($idEstatusPedido, self::ESTATUS_FINALIZADO, true);

        return $this->response->setJSON([
            'ok'                => true,
            'msg'               => 'Estatus del pedido actualizado a "' . $estatus['estatus_pedido'] . '".',
            'correo'            => $correo,
            'id_estatus_pedido' => $idEstatusPedido,
            'estatus_pedido'    => $estatus['estatus_pedido'],
            'id_estatus_pago'   => $nuevoPago ?? $pagoActual,
            'fecha_produccion'  => in_array($idEstatusPedido, self::ESTATUS_PRODUCCION, true) ? date('Y-m-d') : null,
            'sale_de_activas'   => $saleDeActivas,
        ]);
    }

    /** GET panel/ordenes/excel/{id}: descarga los productos de la orden en Excel. */
    public function excel($idOrden = null)
    {
        if (!PanelAccesos::puede('ordenes')) {
            return redirect()->to('/login');
        }

        $idOrden = (int) $idOrden;
        $orden = (new OrdenModel())->datosExcel($idOrden);

        if (!$orden) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('No se encontró la orden.');
        }

        $cliente = trim($orden['nombres'] . ' ' . $orden['paterno'] . ' ' . $orden['materno']);
        $verImportes = PanelAccesos::puede('ver_importes');

        $xlsx = new XlsxSimple('Orden ' . $idOrden);
        $xlsx->anchos([26, 40, 40, 11, 17, 15, 17]);
        $xlsx->fila([['PLAPERS · Orden #' . $idOrden, 'titulo']]);
        $xlsx->fila([['Cliente:', 'negrita'], $cliente]);
        $xlsx->fila([['Fecha del pedido:', 'negrita'], (string) $orden['fecha_pedido']]);
        if ($verImportes) {
            $xlsx->fila([['Tipo de pago:', 'negrita'], (string) $orden['tipo_pago']]);
        }
        $xlsx->fila([['Envío a domicilio:', 'negrita'], (int) $orden['id_tipo_envio'] === 1 ? 'SI' : 'NO']);
        if ($verImportes) {
            $xlsx->fila([['Estatus de pago:', 'negrita'], (string) $orden['estatus_pago']]);
        }
        $xlsx->fila([['Estatus del pedido:', 'negrita'], (string) $orden['estatus_pedido']]);
        $xlsx->fila();

        $encabezados = [
            ['CATEGORÍA', 'encabezado'], ['PRODUCTO', 'encabezado'], ['TEXTO', 'encabezado'], ['CANTIDAD', 'encabezado'],
        ];
        if ($verImportes) {
            array_push($encabezados, ['PRECIO', 'encabezado'], ['IVA', 'encabezado'], ['TOTAL', 'encabezado']);
        }
        $xlsx->fila($encabezados);

        $porCotizar = false;
        foreach ($orden['productos'] as $producto) {
            $cantidad = (int) $producto['cantidad'];
            $precio = round((float) $producto['precio_unitario'], 2);
            $total = round($cantidad * $precio, 2);
            $especial = trim((string) $producto['imagen_personalizada']) !== '';
            $sinCosto = $especial && $precio <= 0;
            $porCotizar = $porCotizar || $sinCosto;

            $texto = implode(' / ', array_filter(array_map('trim', [
                (string) $producto['texto_linea1'],
                (string) $producto['texto_linea2'],
                (string) $producto['texto_linea3'],
            ]), 'strlen'));
            if ($especial) {
                $texto = 'Diseño especial (imagen del cliente)';
            }

            $fila = [
                (string) $producto['nom_categoria'],
                (string) $producto['nom_producto'],
                $texto,
                $cantidad,
            ];
            if ($verImportes) {
                array_push(
                    $fila,
                    $sinCosto ? 'Por cotizar' : [$precio, 'moneda'],
                    $sinCosto ? 'Por cotizar' : [round(($total / 1.16) * 0.16, 2), 'moneda'],
                    $sinCosto ? 'Por cotizar' : [$total, 'moneda']
                );
            }
            $xlsx->fila($fila);
        }

        if (!$verImportes) {
            return $this->descargaXlsx($xlsx, $idOrden);
        }

        $xlsx->fila();
        $resumen = [
            'Subtotal'       => (float) $orden['subtotal'],
            'IVA'            => (float) $orden['iva'],
            'Envío'          => (float) $orden['envio'],
            'Total a pagar'  => (float) $orden['total'],
        ];
        foreach ($resumen as $etiqueta => $valor) {
            $esTotal = $etiqueta === 'Total a pagar';
            $celda = $esTotal && $porCotizar
                ? ['Por cotizar', 'negrita']
                : [round($valor, 2), $esTotal ? 'moneda_negrita' : 'moneda'];
            $xlsx->fila(['', '', '', '', '', [$etiqueta, 'negrita'], $celda]);
        }

        return $this->descargaXlsx($xlsx, $idOrden);
    }

    private function descargaXlsx(XlsxSimple $xlsx, int $idOrden)
    {
        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="orden_' . $idOrden . '.xlsx"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($xlsx->generar());
    }

    public function ordenes_finalizadas()
    {
        $session = session();

        // 🔐 Validar sesión y rol
        if (!PanelAccesos::puede('ordenes')) {
            return redirect()->to('/login');
        }

        $data_main = [
            'menu' => 'ordenes_finalizadas',
        ];

        $data_breadcrumb = [
            'title' => 'Ordenes Finalizadas',
            'icon' => '<i class="fa-solid fa-file-import"></i>'
        ];

        $data_session = [
            "session" => $session
        ];

        $data_footer = [
            'menu' => 'ordenes_finalizadas',
        ];

        echo view('admin/templates/header');
        echo view('admin/templates/nav-top', $data_session);
        echo view('admin/templates/nav-aside');
        echo view('admin/templates/breadcrumb', $data_breadcrumb);
        echo view('admin/ordenes/finalizadas', $data_main);
        echo view('admin/templates/footer', $data_footer);
        echo view('admin/scripts/ordenes', $data_session);
        echo view('admin/templates/end', $data_footer);
    }
    public function ordenes_finalizadasJSON()
    {
        $session = session();
        if (!PanelAccesos::puede('ordenes')) {
            return $this->response->setJSON(['Code' => REQUEST_FAILED, 'Msg' => 'No autorizado']);
        }

        $Id_Rol = $session->Rol;

        $RangoFechaInicio = $this->request->getPost('rango_fecha_inicio');
        $RangoFechaFin = $this->request->getPost('rango_fecha_fin');

        $ordenModel = new OrdenModel();
        $response = [
            'Code' => REQUEST_SUCCESS,
            'data' => $ordenModel->obtieneOrdenesFinalizadas($Id_Rol, $RangoFechaInicio, $RangoFechaFin)
        ];
        return $this->response->setJSON($response);
    }

    public function ordenes_canceladas($Id_Rol = 0)
    {
        $session = session();


        $data_breadcrumb = array(
            'title' => 'Ordenes Canceladas',
            'icon' => '<i class="fa-solid fa-file-excel"></i>'
        );

        $data_main = array(
            'menu' => 'ordenes_canceladas'
        );

        $data_session = array(
            'session' => $session
        );

        $data_footer = array(
            'menu' => 'ordenes_canceladas',
        );

        echo view('admin/templates/header');
        echo view('admin/templates/nav-top', $data_session);
        echo view('admin/templates/nav-aside');
        echo view('admin/templates/breadcrumb', $data_breadcrumb);
        echo view('admin/ordenes/canceladas', $data_main);
        echo view('admin/templates/footer', $data_footer);
        echo view('admin/scripts/ordenes', $data_session);
        echo view('admin/templates/end', $data_footer);
    }

    public function ordenes_canceladasJSON()
    {
        $session = session();
        if (!PanelAccesos::puede('canceladas')) {
            return $this->response->setJSON(['Code' => REQUEST_FAILED, 'Msg' => 'No autorizado']);
        }
        $RangoFechaInicio = $this->request->getPost('fecha_inicio');
        $RangoFechaFin = $this->request->getPost('fecha_fin');

        $Id_Rol = $session->Rol;
        $ordenModel = new OrdenModel();
        $response = [
            'Code' => REQUEST_SUCCESS,
            'data' => $ordenModel->obtieneOrdenesCanceladas($Id_Rol, $RangoFechaInicio, $RangoFechaFin)
        ];
        return $this->response->setJSON($response);
    }


    /***********************************************************/

    public function lista_envio($id_tipo_envio = 0)
    {

        $db = \Config\Database::connect();

        $builder = $db->table('plap_cat_estatus_pedido');
        $builder->select('estatus_pedido, id_estatus_pedido, id_tipo_envio, activo');

        if ($id_tipo_envio > 0) {
            $builder->where("id_tipo_envio", $id_tipo_envio);
        } else {
            $builder->where("id_tipo_envio", "1");
        }

        $builder->orderBy("activo", "desc");
        $builder->orderBy("id_estatus_pedido", "asc");
        $query = $builder->get();

        $estatus_pedido = [];
        foreach ($query->getResult() as $row) {
            $estatus_pedido[] = (object)["id_estatus_pedido" => $row->id_estatus_pedido, "id_tipo_envio" => $row->id_tipo_envio, "estatus_pedido" => $row->estatus_pedido, "activo" => $row->activo];
        }
        return $estatus_pedido;
    }

    // Obtiene los datos de facturación del cliente
    public function obtiene_cliente_direccion_facturacion($Id_Direccion_Facturacion)
    {

        $db = \Config\Database::connect();

        $builder = $db->table('cat_datos_facturacion');
        $builder->select('id_facturacion, razon_social, rfc, curp, calle, numero, interior, colonia, municipio, estado, codigo_postal, pais, nombres, paterno, materno, uso, tipo_persona, id_user, documento_situacion_fiscal ');
        $builder->where("id_facturacion", $Id_Direccion_Facturacion);
        $builder->orderBy("id_facturacion", "ASC");

        $query = $builder->get(); // Ejecutar la consulta y obtener los resultados
        $direccion_facturacion = [];
        $Response["Code"] = REQUEST_SUCCESS;
        $Msg = "Direccion Facturacion";
        foreach ($query->getResult() as $row) {
            // Estado
            $Id_Estado = $row->estado;
            $arr_estado = $this->estado($Id_Estado);
            $estado = $arr_estado[0]['Nombre_Estado'] ?? null;
            // Pais
            $Id_Pais = $row->pais;
            $arr_pais = $this->pais($Id_Pais);
            $pais = $arr_pais[0]['Nombre_Pais'] ?? null;
            // USO CFDI
            $Id_Uso = $row->uso;
            $arr_uso = $this->uso_cfdi($Id_Uso);
            $uso_cfdi = $arr_uso[0]['nombre_uso'] ?? null;

            $direccion_facturacion[] = (object)[
                "Id_Facturacion" => $row->id_facturacion,
                "Razon_Social" => $row->razon_social,
                "Rfc" => $row->rfc,
                "Curp" => $row->curp,
                "Calle" => $row->calle,
                "Numero" => $row->numero,
                "Interior" => $row->interior,
                "Colonia" => $row->colonia,
                "Municipio" => $row->municipio,
                "Id_Estado" => $row->estado,
                "Estado" => $estado,
                "Codigo_Postal" => $row->codigo_postal,
                "Id_Pais" => $row->pais,
                "Pais" => $pais,
                "Nombres" => $row->nombres,
                "Paterno" => $row->paterno,
                "Materno" => $row->materno,
                "Uso" => $uso_cfdi,
                "Tipo_Persona" => $row->tipo_persona,
                "Id_user" => $row->id_user,
                "Documento_Situacion_Fiscal" => $row->documento_situacion_fiscal
            ];
        }
        $Response = $direccion_facturacion;

        return $Response;
    }

    // Obtiene los estados
    public function estado($Id_Estado = 0)
    {

        $db = \Config\Database::connect();

        $builder = $db->table('cat_estados');
        $builder->select('id_estado, nombre_estado');
        $builder->where('id_estado', $Id_Estado);
        $builder->orderBy("nombre_estado", "ASC");
        $query = $builder->get();
        $estado = [];
        foreach ($query->getResult() as $row) {
            $estado[] = (object)[
                "Id_Estado" => $row->id_estado,
                "Nombre_Estado" => $row->nombre_estado
            ];
        }
        return $estado;
    }

    // Obtiene los países
    public function pais($Id_Pais = 0)
    {

        $db = \Config\Database::connect();
        $builder = $db->table('cat_paises');
        $builder->select('id_pais, nombre_pais');
        $builder->where('id_pais', $Id_Pais);
        $builder->orderBy("nombre_pais", "ASC");
        $query = $builder->get();
        $pais = [];
        foreach ($query->getResult() as $row) {
            $pais[] = (object)[
                "Id_Pais" => $row->id_pais,
                "Nombre_Pais" => $row->nombre_pais
            ];
        }
        return $pais;
    }

    // Obtiene el uso del CFDI
    public function uso_cfdi($Id_Uso = 0)
    {
        $db = \Config\Database::connect();

        $builder = $db->table('cat_uso_cfdi');
        $builder->select('id_uso, nombre_uso');
        $builder->where('id_uso', $Id_Uso);
        $builder->orderBy("id_uso", "ASC");
        $query = $builder->get();
        $uso = [];
        foreach ($query->getResult() as $row) {
            $uso[] = (object)[
                "id_uso" => $row->id_uso,
                "nombre_uso" => $row->nombre_uso
            ];
        }
        return $uso;
    }

    // Obtiene el listado del estatus de pago
    public function listado_pago()
    {
        $db = \Config\Database::connect();

        $builder = $db->table('cat_estatus_pago');
        $builder->select('id_estatus_pago, estatus_pago');
        $builder->orderBy("id_estatus_pago", "ASC");
        $query = $builder->get();
        $estatus_pago = [];
        foreach ($query->getResult() as $row) {
            $estatus_pago[] = (object)[
                "id_estatus_pago" => $row->id_estatus_pago,
                "estatus_pago" => $row->estatus_pago
            ];
        }
        return $estatus_pago;
    }

    public function search()
    {
        //echo "searching...";

        // $fecha_inicio = $this->request->getPost('fecha_inicio');
        // $fecha_fin = $this->request->getPost('fecha_fin');

        // $prospectoModel = new ProspectoModel();


        // $prospectos = $prospectoModel->select('id, nombres, apellidos, email, telefono, plantel, interes, medio_entero, mensaje, fecha_upd')
        // ->where('fecha_upd >=', $fecha_inicio)
        // ->where('fecha_upd <=', $fecha_fin)
        // ->findAll();


        // if ( !$prospectos ) {
        //     //return redirect()->back()->with('mensaje', 'Usuario y/o contraseña incorrectos.');
        //     $response = array(
        //         'status' => 0,
        //         'message' => 'No se encontraron registros en ese periodo'
        //     );
        // }else{

        //     $response = array(
        //         'status' => 1,
        //         'message' => 'Success',
        //         'prospectos' => $prospectos
        //     );
        // }

        // return json_encode($response);
    }
}
