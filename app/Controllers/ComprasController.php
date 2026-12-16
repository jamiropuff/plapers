<?php

namespace App\Controllers;

/**
 * Área de cliente: detalle de un pedido (/compras/productos/{id_orden}).
 * Muestra contacto, comprobante de pago, constancia fiscal, direcciones,
 * diseño de cada placa con su reseña y el desglose de productos.
 */
class ComprasController extends BaseController
{
    /** folio_orden(): órdenes ligadas (compra mixta). */
    protected $helpers = ['orden'];

    private const MAX_BYTES = 5 * 1024 * 1024; // 5 MB

    private const COMPROBANTE_EXT = ['jpg', 'jpeg', 'png', 'gif'];
    private const COMPROBANTE_MIME = ['image/jpeg', 'image/pjpeg', 'image/png', 'image/gif'];

    private const CONSTANCIA_EXT = ['pdf', 'jpg', 'jpeg', 'png'];
    private const CONSTANCIA_MIME = ['application/pdf', 'application/x-pdf', 'image/jpeg', 'image/pjpeg', 'image/png'];

    /** Orden del cliente en sesión, con catálogos, o null si no le pertenece. */
    private function ordenDelCliente(int $idOrden): ?array
    {
        $idUsuario = (int) session()->get('User_ID');

        if ($idOrden < 1 || $idUsuario < 1) {
            return null;
        }

        $db = \Config\Database::connect();
        $tablaOrden = $db->prefixTable('t_orden');

        return $db->table('t_orden a')
            ->select('a.*, b.estatus_pedido, c.estatus_pago, d.tipo_pago')
            // Compra mixta: orden de placas especiales ligada a esta orden.
            ->select("(SELECT MIN(x.id_orden) FROM {$tablaOrden} x WHERE x.id_orden_ligada = a.id_orden AND x.id_estatus_pago <> 3) AS orden_especial", false)
            ->join('cat_estatus_pedido b', 'a.id_estatus_pedido = b.id_estatus_pedido', 'left')
            ->join('cat_estatus_pago c', 'a.id_estatus_pago = c.id_estatus_pago', 'left')
            ->join('cat_tipo_pago d', 'a.id_tipo_pago = d.id_tipo_pago', 'left')
            ->where('a.id_orden', $idOrden)
            ->where('a.id_user', $idUsuario)
            ->get()
            ->getRowArray();
    }

    /** GET compras/productos/{id}: Ver pedido. */
    public function productos($idOrden = null)
    {
        return $this->mostrar((int) $idOrden, 'cliente/compra_productos', 'Pedido #');
    }

    /** GET compras/orden/{id}: Ficha de pago. */
    public function orden($idOrden = null)
    {
        return $this->mostrar((int) $idOrden, 'cliente/compra_orden', 'Ficha de pago #');
    }

    private function mostrar(int $idOrden, string $vista, string $titulo)
    {
        $datos = $this->datosPedido($idOrden);

        if ($datos === null) {
            return redirect()->to(base_url('mis-compras'))
                ->with('error', 'No se encontró el pedido o no pertenece a tu cuenta.');
        }

        $datos['Titulo'] = $titulo . $datos['orden']['id_orden'];
        $datos['Descripcion'] = 'Detalle de mi pedido';

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view($vista, $datos);
        echo view('templates/footer', $datos);
        echo view('templates/close');
    }

    /** Orden, contacto, direcciones y productos del pedido del cliente en sesión. */
    private function datosPedido(int $idOrden): ?array
    {
        $orden = $this->ordenDelCliente($idOrden);

        if (!$orden) {
            return null;
        }

        $db = \Config\Database::connect();
        $idUsuario = (int) $orden['id_user'];

        $contacto = $db->table('t_usuarios u')
            ->select('u.correo_electronico, i.nombres, i.paterno, i.materno')
            ->join('t_info_usuarios i', 'i.id_user = u.id_user', 'left')
            ->where('u.id_user', $idUsuario)
            ->get()
            ->getRowArray() ?? [];

        $direccion = null;
        if ((int) $orden['id_tipo_envio'] === 1 && (int) $orden['id_direccion'] > 0) {
            $direccion = $db->table('cat_direcciones a')
                ->select('a.*, b.nombre_estado')
                ->join('cat_estados b', 'a.estado = b.id_estado', 'left')
                ->where('a.id_direccion', (int) $orden['id_direccion'])
                ->where('a.id_user', $idUsuario)
                ->get()
                ->getRowArray();
        }

        $facturacion = null;
        if ((int) $orden['id_facturacion'] > 0) {
            $facturacion = $db->table('cat_datos_facturacion a')
                ->select('a.*, b.nombre_estado, c.nombre_uso')
                ->join('cat_estados b', 'a.estado = b.id_estado', 'left')
                ->join('cat_uso_cfdi c', 'a.uso = c.id_uso', 'left')
                ->where('a.id_facturacion', (int) $orden['id_facturacion'])
                ->where('a.id_user', $idUsuario)
                ->get()
                ->getRowArray();
        }

        $productos = $db->table('t_orden_producto a')
            ->select('a.*, b.id_categoria, b.id_subcategoria, c.color, c.hex')
            ->join('cat_productos b', 'a.id_producto = b.id_producto', 'left')
            ->join('cat_colores c', 'a.id_color = c.id_color', 'left')
            ->where('a.id_orden', (int) $orden['id_orden'])
            ->orderBy('a.id_orden_producto', 'ASC')
            ->get()
            ->getResultArray();

        // Placas especiales: URL de la imagen del cliente (null si no es especial).
        $especiales = 0;
        $pendientes = 0;
        foreach ($productos as &$producto) {
            $imagen = (string) ($producto['imagen_personalizada'] ?? '');
            $producto['imagen_url'] = preg_match(Placas::ESPECIAL_PATRON, $imagen)
                ? base_url('placas/especial/imagen/' . $imagen)
                : null;

            if ($producto['imagen_url'] !== null) {
                $especiales++;
                if ((float) $producto['precio_unitario'] <= 0) {
                    $pendientes++;
                }
            }
        }
        unset($producto);

        $porCotizar = $pendientes > 0;

        return [
            'orden'       => $orden,
            'porCotizar'  => $porCotizar,
            // Orden especial ya cotizada y sin pagar: puede pagarse en línea.
            'listaParaPagar' => $especiales > 0 && !$porCotizar
                && (float) $orden['total'] > 0 && (int) $orden['id_estatus_pago'] === 1,
            'contacto'    => $contacto,
            'direccion'   => $direccion,
            'facturacion' => $facturacion,
            'productos'   => $productos,
        ];
    }

    /**
     * GET compras/pagar/{id}: paga en línea (PayPal) una orden de placas
     * especiales ya cotizada. Al cancelar regresa al pedido sin cancelarlo.
     */
    public function pagar($idOrden = null)
    {
        $datos = $this->datosPedido((int) $idOrden);

        if ($datos === null) {
            return redirect()->to(base_url('mis-compras'))
                ->with('error', 'No se encontró el pedido o no pertenece a tu cuenta.');
        }

        $orden = $datos['orden'];
        $idOrden = (int) $orden['id_orden'];

        if (!$datos['listaParaPagar']) {
            return $this->volver($idOrden, 'Este pedido no tiene un pago pendiente en línea.');
        }

        $paypal = new \App\Libraries\PaypalRest();
        if (!$paypal->configurado()) {
            return $this->volver($idOrden, 'El pago con PayPal no está disponible por el momento. Puedes pagar por depósito y subir tu comprobante.');
        }

        $items = array_map(static fn ($producto) => [
            'nombre'   => (string) ($producto['nom_producto'] ?? 'Placa especial'),
            'sku'      => (string) ($producto['id_producto'] ?? ''),
            'cantidad' => (int) $producto['cantidad'],
            'precio'   => (float) $producto['precio_unitario'],
        ], $datos['productos']);

        try {
            $resultado = $paypal->crearOrdenPedido(
                $idOrden,
                $items,
                (float) $orden['envio'],
                (float) $orden['total'],
                'carrito/success?id_orden=' . $idOrden,
                'compras/productos/' . $idOrden . '?pago=cancelado'
            );
        } catch (\Throwable $e) {
            log_message('error', 'PayPal (pago posterior) orden ' . $idOrden . ': ' . $e->getMessage());
            return $this->volver($idOrden, 'No pudimos conectar con PayPal, intenta de nuevo en unos minutos.');
        }

        return redirect()->to($resultado['approve_url']);
    }

    /** POST compras/productos/{id}/comprobante: imagen del depósito. */
    public function subirComprobante($idOrden = null)
    {
        $orden = $this->ordenDelCliente((int) $idOrden);
        if (!$orden) {
            return redirect()->to(base_url('mis-compras'));
        }

        $error = $this->guardarArchivo(
            'archivo',
            self::COMPROBANTE_EXT,
            self::COMPROBANTE_MIME,
            'comprobantes',
            (int) $orden['id_orden'],
            'comprobante',
            null
        );

        return $this->volver((int) $orden['id_orden'], $error, 'Tu comprobante de pago se cargó correctamente.');
    }

    /** POST compras/productos/{id}/constancia: constancia de situación fiscal. */
    public function subirConstancia($idOrden = null)
    {
        $orden = $this->ordenDelCliente((int) $idOrden);
        if (!$orden) {
            return redirect()->to(base_url('mis-compras'));
        }

        $error = $this->guardarArchivo(
            'archivo',
            self::CONSTANCIA_EXT,
            self::CONSTANCIA_MIME,
            'constancias',
            (int) $orden['id_orden'],
            'constancia',
            'fecha_constancia'
        );

        return $this->volver((int) $orden['id_orden'], $error, 'Tu constancia de situación fiscal se cargó correctamente.');
    }

    /** POST compras/productos/{id}/resena: calificación y comentario de una placa. */
    public function guardarResena($idOrden = null)
    {
        $orden = $this->ordenDelCliente((int) $idOrden);
        if (!$orden) {
            return redirect()->to(base_url('mis-compras'));
        }

        $idOrdenProducto = (int) $this->request->getPost('id_orden_producto');
        $rating = (int) $this->request->getPost('rating');
        $descripcion = mb_substr(trim((string) $this->request->getPost('resena')), 0, 255);

        $db = \Config\Database::connect();

        $producto = $db->table('t_orden_producto')
            ->where('id_orden_producto', $idOrdenProducto)
            ->where('id_orden', (int) $orden['id_orden'])
            ->get()
            ->getRowArray();

        if (!$producto) {
            return $this->volver((int) $orden['id_orden'], 'No se encontró la placa a calificar.');
        }

        if ($rating < 1 || $rating > 5) {
            return $this->volver((int) $orden['id_orden'], 'Selecciona de 1 a 5 estrellas para tu reseña.');
        }

        $db->table('t_orden_producto')
            ->where('id_orden_producto', $idOrdenProducto)
            ->update(['rating' => $rating, 'descripcion' => $descripcion]);

        $db->table('t_resenas')->insert([
            'id_user'     => (int) $orden['id_user'],
            'id_producto' => (int) $producto['id_producto'],
            'descripcion' => $descripcion,
            'rating'      => $rating,
            'fecha_add'   => date('Y-m-d'),
        ]);

        return $this->volver((int) $orden['id_orden'], null, '¡Gracias por tu reseña!');
    }

    /** GET compras/archivo/{id}/{comprobante|constancia}: solo el dueño del pedido. */
    public function archivo($idOrden = null, $tipo = null)
    {
        $orden = $this->ordenDelCliente((int) $idOrden);
        $carpetas = ['comprobante' => 'comprobantes', 'constancia' => 'constancias'];

        if (!$orden || !isset($carpetas[$tipo]) || empty($orden[$tipo])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $ruta = ROOTPATH . 'uploads/' . $carpetas[$tipo] . '/' . basename((string) $orden[$tipo]);
        if (!is_file($ruta)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $mime = mime_content_type($ruta) ?: 'application/octet-stream';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($ruta) . '"')
            ->setHeader('Cache-Control', 'private, max-age=0')
            ->setBody(file_get_contents($ruta));
    }

    /**
     * Valida y guarda el archivo como uploads/{carpeta}/c{id_orden}_{YmdHis}.ext
     * y lo registra en plap_t_orden. Regresa el mensaje de error o null.
     */
    private function guardarArchivo(string $campo, array $extensiones, array $mimes, string $carpeta, int $idOrden, string $columna, ?string $columnaFecha): ?string
    {
        $archivo = $this->request->getFile($campo);

        if (!$archivo || $archivo->getError() === UPLOAD_ERR_NO_FILE) {
            return 'Selecciona un archivo.';
        }

        if (!$archivo->isValid()) {
            return 'No se pudo recibir el archivo: ' . $archivo->getErrorString();
        }

        $extension = strtolower($archivo->getClientExtension());
        if (!in_array($extension, $extensiones, true) || !in_array($archivo->getMimeType(), $mimes, true)) {
            return 'Tipo de archivo no permitido. Solo se aceptan: ' . implode(', ', $extensiones) . '.';
        }

        if ($archivo->getSize() > self::MAX_BYTES) {
            return 'El archivo no debe pasar de 5 MB.';
        }

        $directorio = ROOTPATH . 'uploads/' . $carpeta . '/';
        if (!is_dir($directorio)) {
            mkdir($directorio, 0755, true);
        }

        $nombre = 'c' . $idOrden . '_' . date('YmdHis') . '.' . $extension;

        if (!$archivo->move($directorio, $nombre)) {
            return 'Error al guardar el archivo, intenta de nuevo o contacta a servicio al cliente.';
        }

        $datos = [$columna => $nombre];
        if ($columnaFecha !== null) {
            $datos[$columnaFecha] = date('Y-m-d H:i:s');
        }

        \Config\Database::connect()->table('t_orden')
            ->where('id_orden', $idOrden)
            ->update($datos);

        return null;
    }

    private function volver(int $idOrden, ?string $error, string $exito = '')
    {
        $redirect = redirect()->to(base_url('compras/productos/' . $idOrden));

        return $error !== null
            ? $redirect->with('error', $error)
            : $redirect->with('success', $exito);
    }
}
