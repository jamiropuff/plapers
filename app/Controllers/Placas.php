<?php

namespace App\Controllers;

use App\Models\ProductoModel;
use App\Models\CategoriaModel;

class Placas extends BaseController
{

    public function americana()
    {

        $productoModel = new ProductoModel();
        $categoriaModel = new CategoriaModel();

        $data = array(
            'Titulo' => "Placa Americana",
            'Descripcion' => "Placas en formato Americano (15 x 30 cms.) con diferentes materiales, acabados, diseños y con elección a que la personalices.",
            'Placas' => $productoModel->lista(1, 2),
            'Subcategorias' => $categoriaModel->lista_subcategorias(1, 2)
        );

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view('store/default', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    public function europea()
    {

        $productoModel = new ProductoModel();
        $categoriaModel = new CategoriaModel();

        $data = array(
            'Titulo' => "Placa Europea",
            'Descripcion' => "Placas en formato Europeo (11 X 52 CMS.) con diferentes acabados, diseños y con elección a que la personalices.",
            'Placas' => $productoModel->lista(1, 4),
            'Subcategorias' => $categoriaModel->lista_subcategorias(1, 4)
        );

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view('store/default', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    public function euromini()
    {
        $productoModel = new ProductoModel();
        $categoriaModel = new CategoriaModel();

        $data = array(
            'Titulo' => "Placa Euromini",
            'Descripcion' => "Placas en formato Euromini (7 x 46 cms.) con diferentes materiales, acabados, diseños y con elección a que la personalices.",
            'Placas' => $productoModel->lista(1, 3),
            'Subcategorias' => $categoriaModel->lista_subcategorias(1, 3)
        );

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view('store/default', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    public function bicicleta()
    {

        $productoModel = new ProductoModel();
        $categoriaModel = new CategoriaModel();

        $data = array(
            'Titulo' => "Placa Bicicleta",
            'Descripcion' => "Placas en formato Bicicleta (8 X 14 CMS.) con diferentes acabados, diseños y con elección a que la personalices.",
            'Placas' => $productoModel->lista(1, 1),
            'Subcategorias' => $categoriaModel->lista_subcategorias(1, 1)
        );

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view('store/default', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    public function detalle()
    {
        $productoModel = new ProductoModel();

        $Id_Placa = service('uri')->getSegment(3);

        $data = array(
            'Titulo' => "Detalle de producto",
            'Placa'  => $productoModel->busca($Id_Placa)
        );

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view('store/detail', $data);
        echo view('templates/footer');
        // echo view('scripts/scripts');
        echo view('templates/close');
    }

    /** Producto modelo de las placas especiales (americana blanca). */
    public const ID_PRODUCTO_ESPECIAL = 3;
    private const ESPECIAL_MAX_BYTES = 10 * 1024 * 1024;
    private const ESPECIAL_MIMES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    public const ESPECIAL_PATRON = '/^[a-f0-9]{32}\.(png|jpg|webp)$/';

    /** GET placas/especial: detalle con editor de imagen. */
    public function especial()
    {
        $productoModel = new ProductoModel();

        $data = [
            'Titulo'   => 'Placa especial',
            'Placa'    => $productoModel->busca(self::ID_PRODUCTO_ESPECIAL),
            'Especial' => true,
        ];

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view('store/detail', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    /** POST placas/especial/imagen: recibe el recorte final (Blob) del editor. */
    public function subirImagenEspecial()
    {
        $archivo = $this->request->getFile('imagen');

        if (!$archivo || !$archivo->isValid()) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'msg' => 'No se recibió la imagen.']);
        }

        if ($archivo->getSize() > self::ESPECIAL_MAX_BYTES) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'msg' => 'La imagen no debe pasar de 10 MB.']);
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($archivo->getTempName());
        if (!isset(self::ESPECIAL_MIMES[$mime]) || @getimagesize($archivo->getTempName()) === false) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'msg' => 'Formato de imagen no permitido.']);
        }

        $directorio = self::directorioEspeciales();
        $nombre = bin2hex(random_bytes(16)) . '.' . self::ESPECIAL_MIMES[$mime];

        if (!$archivo->move($directorio, $nombre)) {
            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'msg' => 'No se pudo guardar la imagen.']);
        }

        return $this->response->setJSON([
            'ok'     => true,
            'nombre' => $nombre,
            'url'    => base_url('placas/especial/imagen/' . $nombre),
        ]);
    }

    /** GET placas/especial/imagen/{nombre}: el nombre es aleatorio (no adivinable). */
    public function imagenEspecial($nombre = null)
    {
        $nombre = (string) $nombre;
        $ruta = self::directorioEspeciales() . $nombre;

        if (!preg_match(self::ESPECIAL_PATRON, $nombre) || !is_file($ruta)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setHeader('Content-Type', mime_content_type($ruta) ?: 'image/png')
            ->setHeader('Cache-Control', 'private, max-age=86400')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($ruta));
    }

    /** uploads/especiales/ (fuera de public/, sin ejecución de scripts). */
    public static function directorioEspeciales(): string
    {
        $directorio = ROOTPATH . 'uploads/especiales/';

        if (!is_dir($directorio)) {
            mkdir($directorio, 0755, true);
        }

        if (!is_file($directorio . '.htaccess')) {
            file_put_contents($directorio . '.htaccess', "Require all denied\n<IfModule mod_php.c>\n    php_flag engine off\n</IfModule>\n");
        }

        return $directorio;
    }

    public function detalleJSON()
    {
        $productoModel = new ProductoModel();

        $Id_Placa = service('uri')->getSegment(3);

        if ($Id_Placa === 0) {
            $response["Code"] = INVALID_REQUEST;
            $response["Msg"] = "Se requiere id de producto";
        } else {
            $response["Code"] = REQUEST_SUCCESS;
            $response["Producto"] = $productoModel->busca($Id_Placa);
        }

        $response = array(
            'Titulo' => "Detalle de producto",
            'Producto'  => $productoModel->busca($Id_Placa)
        );

        return $this->response->setJSON($response);
    }

    /** GET accesorios: listado de accesorios (categorías 5, 6 y 7). */
    public function accesorios()
    {
        $data = [
            'Titulo'      => 'Accesorios',
            'Descripcion' => 'Accesorios para tus placas.',
            'Accesorios'  => (new ProductoModel())->listaAccesorios(),
        ];

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view('store/accesorios', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    /** GET accesorios/detalle/{id}: detalle del accesorio con "Agregar al carrito". */
    public function detalleAccesorio($idProducto = null)
    {
        $accesorio = (new ProductoModel())->buscaAccesorio((int) $idProducto);

        if (!$accesorio) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('No se encontró el accesorio.');
        }

        // Foto de ejemplo (EJ_<foto>), si existe.
        $ejemplo = 'EJ_' . $accesorio['foto'];
        $accesorio['ejemplo'] = is_file(FCPATH . 'fotos/' . $accesorio['id_subcategoria'] . '/' . $ejemplo) ? $ejemplo : null;

        $data = [
            'Titulo'    => $accesorio['nom_producto'],
            'Accesorio' => $accesorio,
        ];

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view('store/accesorio_detalle', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }
}
