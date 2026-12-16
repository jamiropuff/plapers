<?php

namespace App\Controllers;

use App\Models\UsuarioModel;

class UserController extends BaseController
{

    protected $userModel;

    public function __construct()
    {
        $this->userModel = new UsuarioModel();
    }

    public function login()
    {

        $db = \Config\Database::connect();
        $usuarioModel = new UsuarioModel();

        $user = $this->request->getPost('user');
        $pass = $this->request->getPost('pass');

        if (! is_string($user) || trim($user) === '' || ! is_string($pass) || $pass === '') {
            return $this->response->setJSON([
                'status'  => 0,
                'message' => 'Usuario y/o contraseña incorrectos',
                'Code'    => 400,
            ]);
        }

        $active = 1;

        $builder = $db->table('t_usuarios AS tu');
        $builder->select('
            tu.id_user, username, tu.id_rol, nom_rol, password, 
            nombres, paterno, materno, correo_electronico, id_tipo_usuario
        ');

        $builder->join('cat_roles AS cr', 'tu.id_rol = cr.id_rol');
        $builder->join('t_info_usuarios AS tiu', 'tiu.id_user = tu.id_user');

        $builder->where('tu.username', $user);
        $builder->where('tu.active', $active);
        $builder->whereIn('tu.id_rol', [1, 3, 4, 5]);
        $usuario = $builder->get()->getFirstRow(); // Ejecutar la consulta y obtener el primer registro

        if (!$usuario) {
            return $this->response->setJSON([
                'status'  => 0,
                'message' => 'Usuario y/o contraseña incorrectos',
                'Code'    => 400,
            ]);
        }

        if ($usuarioModel->verifyPass($pass, $usuario->password)) {

            $token = "plap" . date("YmdHis") . "-u" . $usuario->id_user  . "-" . bin2hex(random_bytes(8));

            $arr_session = array(
                'User_ID' => $usuario->id_user,
                'Token' => $token,
                'User' => $usuario->username,
                'Nombres' => $usuario->nombres,
                'Paterno' => $usuario->paterno,
                'Rol' => $usuario->id_rol,
                'Nom_Rol' => $usuario->nom_rol,
            );

            $user_action = $usuarioModel->update(
                $usuario->id_user,
                [
                    'remember_token' => $token
                ]
            );

            $session = session();
            $session->set($arr_session);

            setcookie("Username", $usuario->username, time() + (86400 * 30), "/"); // 86400 = 1 day
            setcookie("Nombres", $usuario->nombres, time() + (86400 * 30), "/"); // 86400 = 1 day
            setcookie("Paterno", $usuario->paterno, time() + (86400 * 30), "/"); // 86400 = 1 day
            setcookie("Email", $usuario->correo_electronico, time() + (86400 * 30), "/"); // 86400 = 1 day
            setcookie("Materno", $usuario->materno, time() + (86400 * 30), "/"); // 86400 = 1 day
            setcookie("UserID", $usuario->id_user, time() + (86400 * 30), "/"); // 86400 = 1 day
            setcookie("Tipo_Usuario", $usuario->id_tipo_usuario, time() + (86400 * 30), "/"); // 86400 = 1 day

            $response = array(
                'status' => 1,
                'message' => 'Success',
                'Code' => 200
            );
        } else {
            $response = array(
                'status' => 0,
                'message' => 'Usuario o contraseña incorrectos',
                'Code' => 400

            );
        }

        return $this->response->setJSON($response);
    }

    public function logout()
    {

        $session = session();
        $session->destroy();

        //return redirect()->to(route_to('panel'));
        return redirect()->to(ADMIN_HOME . 'panel');
    }

    public function randomPass($longitud)
    {
        $cadena = "[^a-zA-Z0-9!@#\$%\^&\*\?_~\/]";
        return substr(preg_replace($cadena, "", md5(rand())) .  preg_replace($cadena, "", md5(rand())) .  preg_replace($cadena, "", md5(rand())),  0, $longitud);
    }

    public function password()
    {
        $session = session();

        $data_breadcrumb = array(
            'title' => 'Cambiar Contraseña',
            'icon' => '<i class="fas fa-key"></i>'
        );

        $data_footer = array(
            'menu' => 'password',
        );

        echo view('admin/templates/header');
        echo view('admin/templates/nav-top', ['session' => $session]);
        echo view('admin/templates/nav-aside');
        echo view('admin/templates/breadcrumb', $data_breadcrumb);
        echo view('admin/users/password');
        echo view('admin/templates/footer', $data_footer);
        echo view('admin/templates/end', $data_footer);
    }

    /** POST panel/password/upd: cambia la contraseña del usuario en sesión. */
    public function upd_pass()
    {
        $usuarioModel = new UsuarioModel();

        $userId = (int) session()->get('User_ID');
        $clave = (string) $this->request->getPost('clave');
        $confirmacion = (string) $this->request->getPost('confirmacion');

        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON([
                'status' => 0,
                'message' => 'error',
                'message_text' => 'Tu sesión expiró, vuelve a iniciar sesión.'
            ]);
        }

        if (mb_strlen($clave) < 6) {
            return $this->response->setJSON([
                'status' => 0,
                'message' => 'error',
                'message_text' => 'La contraseña debe tener al menos 6 caracteres.'
            ]);
        }

        if ($clave !== $confirmacion) {
            return $this->response->setJSON([
                'status' => 0,
                'message' => 'error',
                'message_text' => 'Las contraseñas no coinciden.'
            ]);
        }

        $usuario_action = $usuarioModel->update($userId, [
            'password' => $usuarioModel->passHash($clave)
        ]);

        if (!$usuario_action) {
            $response = array(
                'status' => 0,
                'message' => 'error',
                'message_text' => 'Ocurrio un error al intentar modificar la información'
            );
        } else {
            $response = array(
                'status' => 1,
                'message' => 'success',
                'message_text' => 'Contraseña actualizada con éxito.'
            );
        }

        return $this->response->setJSON($response);
    }

    public function crear_usuario()
    {
        $usuarioModel = new UsuarioModel();

        /*
        $usuarioModel->insert(
            [
                'usuario' => 'admin',
                'email' => 'admin@impo.org.mx',
                'pass' => $usuarioModel->passHash('Master123#')
            ]

        );
        */
        /*
        $usuarioModel->insert(
            [
                'usuario' => 'regular',
                'email' => 'regular@impo.org.mx',
                'pass' => $usuarioModel->passHash('123')
            ]

        );
        */
    }

    public function test_pass()
    {
        $usuarioModel = new UsuarioModel();

        $verify = $usuarioModel->verifyPass('Master123#', '$2y$10$RdNUU/v5QOsp.u5W2R.eieJ8RFHnVhDlYlqZzOc.LmLr1jNaWqOf.');
        //var_dump($verify);

    }

    public function ver_usuarios()
    {
        $session = session();
        $data_main = [];

        if ($session->has('Rol') && in_array($session->get('Rol'), [1])) {

            $Id_Rol = $session->get('Rol');

            if (empty($Id_Rol)) {
                $data_main["Msg"]  = "No se encontró el rol del usuario";
                $data_main["Code"] = INVALID_REQUEST;
            } else {
                $usuarioModel = new UsuarioModel();
                $usuarios = $usuarioModel->lista_usuarios();
                // var_dump($usuarios);
            }
        } else {
            $data_main["Code"] = REQUEST_FAILED;
            $data_main["Msg"]  = "No se encontró el Rol del usuario";
        }

        $data_breadcrumb = array(
            'title' => 'Usuarios',
            'icon' => '<i class="fa-solid fa-file-invoice-dollar"></i>'
        );

        $data_main = array(
            'menu' => 'usuarios',
            'Titulo' => 'Usuarios',
            'Usuarios' => $usuarios,
        );

        // echo "<pre>", var_dump($data_main), "</pre>";

        $data_session = array(
            "session" => $session
        );

        $data_footer = array(
            'menu' => 'usuarios',
        );

        echo view('admin/templates/header');
        echo view('admin/templates/nav-top', $data_session);
        echo view('admin/templates/nav-aside');
        echo view('admin/templates/breadcrumb', $data_breadcrumb);
        echo view('admin/users/usuarios', $data_main);
        echo view('admin/templates/footer', $data_footer);
        echo view('admin/templates/end', $data_footer);
    }

    /** GET panel/usuarios/editar/{id}: formulario para editar un usuario (solo Admin, por ruta). */
    public function editar_usuario($idUsuario = null)
    {
        $idUsuario = (int) $idUsuario;
        $usuario = $this->userModel->datos_edicion_usuario($idUsuario);

        if (!$usuario) {
            return redirect()->to(base_url('panel/usuarios/user'))
                ->with('error', 'No se encontró el usuario #' . $idUsuario . '.');
        }

        // Si se regresa por un error de validación, se muestra lo capturado.
        $capturado = session()->getFlashdata('capturado');
        if (is_array($capturado)) {
            $usuario = array_merge($usuario, $capturado);
        }

        $session = session();
        $catalogos = $this->userModel->catalogos_edicion_usuario();

        $data_main = [
            'menu'      => 'usuarios',
            'usuario'   => $usuario,
            'roles'     => $catalogos['roles'],
            'tipos'     => $catalogos['tipos'],
            'esPropio'  => $idUsuario === (int) $session->get('User_ID'),
            'volverUrl' => base_url('panel/usuarios/' . ((int) $usuario['id_rol'] === 2 ? 'user' : 'staff')),
        ];

        $data_footer = ['menu' => 'usuarios'];

        echo view('admin/templates/header');
        echo view('admin/templates/nav-top', ['session' => $session]);
        echo view('admin/templates/nav-aside');
        echo view('admin/templates/breadcrumb', [
            'title' => 'Editar usuario',
            'icon'  => '<i class="fa-solid fa-user-pen"></i>',
        ]);
        echo view('admin/users/editar', $data_main);
        echo view('admin/templates/footer', $data_footer);
        echo view('admin/templates/end', $data_footer);
    }

    /** POST panel/usuarios/editar/{id}: guarda los cambios del usuario. */
    public function guardar_usuario($idUsuario = null)
    {
        $idUsuario = (int) $idUsuario;
        $actual = $this->userModel->datos_edicion_usuario($idUsuario);
        $urlEditar = base_url('panel/usuarios/editar/' . $idUsuario);

        if (!$actual) {
            return redirect()->to(base_url('panel/usuarios/user'))
                ->with('error', 'No se encontró el usuario #' . $idUsuario . '.');
        }

        $post = fn (string $campo) => trim((string) $this->request->getPost($campo));

        $datos = [
            'id_user'         => $idUsuario,
            'user'            => $post('username'),
            'email'           => mb_strtolower($post('correo_electronico')),
            'nombres'         => $post('nombres'),
            'paterno'         => $post('paterno'),
            'materno'         => $post('materno'),
            'id_rol'          => (int) $this->request->getPost('id_rol'),
            'id_tipo_usuario' => (int) $this->request->getPost('id_tipo_usuario'),
            'active'          => $this->request->getPost('active') === '1' ? 1 : 0,
            'password'        => (string) $this->request->getPost('password'),
            'id_user_upd'     => (int) session()->get('User_ID'),
        ];
        $confirmacion = (string) $this->request->getPost('password_confirm');

        // Tu propia cuenta: no puedes desactivarte ni quitarte el rol de Administrador.
        if ($idUsuario === (int) session()->get('User_ID')) {
            $datos['active'] = 1;
            $datos['id_rol'] = (int) $actual['id_rol'];
        }

        $catalogos = $this->userModel->catalogos_edicion_usuario();
        $errores = [];

        if ($datos['nombres'] === '') {
            $errores[] = 'El nombre es obligatorio.';
        }
        if (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Escribe un correo electrónico válido.';
        } elseif ($this->userModel->dato_en_uso('correo_electronico', $datos['email'], $idUsuario)) {
            $errores[] = 'Ese correo electrónico ya lo usa otro usuario.';
        }
        if ($datos['user'] !== '' && $this->userModel->dato_en_uso('username', $datos['user'], $idUsuario)) {
            $errores[] = 'Ese nombre de usuario ya lo usa otro usuario.';
        }
        if (!in_array($datos['id_rol'], array_map('intval', array_column($catalogos['roles'], 'id_rol')), true)) {
            $errores[] = 'Selecciona un rol válido.';
        }
        if (!in_array($datos['id_tipo_usuario'], array_map('intval', array_column($catalogos['tipos'], 'id_tipo_usuario')), true)) {
            $errores[] = 'Selecciona un tipo de usuario válido.';
        }
        if ($datos['password'] !== '') {
            if (mb_strlen($datos['password']) < 8) {
                $errores[] = 'La nueva contraseña debe tener al menos 8 caracteres.';
            } elseif ($datos['password'] !== $confirmacion) {
                $errores[] = 'La confirmación no coincide con la nueva contraseña.';
            }
        }

        if ($errores) {
            return redirect()->to($urlEditar)
                ->with('errores', $errores)
                ->with('capturado', [
                    'username'           => $datos['user'],
                    'correo_electronico' => $datos['email'],
                    'nombres'            => $datos['nombres'],
                    'paterno'            => $datos['paterno'],
                    'materno'            => $datos['materno'],
                    'id_rol'             => $datos['id_rol'],
                    'id_tipo_usuario'    => $datos['id_tipo_usuario'],
                    'active'             => $datos['active'],
                ]);
        }

        $respuesta = $this->userModel->edita_usuario($datos);

        if ((int) ($respuesta['Code'] ?? 0) !== REQUEST_SUCCESS) {
            return redirect()->to($urlEditar)->with('errores', ['No se pudieron guardar los cambios, intenta de nuevo.']);
        }

        return redirect()->to($urlEditar)->with('success', 'Los datos del usuario se guardaron correctamente.');
    }

    public function usuariosJSON()
    {
        $session = session();
        $data_main = [];

        if ($session->has('Rol') && in_array($session->get('Rol'), [1])) {

            $Id_Rol = $session->get('Rol');
            $tipo = $this->request->getJSON()->tipo ?? null;

            if (empty($Id_Rol)) {
                $response["Msg"]  = "No se encontró el rol del usuario";
                $response["Code"] = INVALID_REQUEST;
            } else {

                if (empty($tipo)) {
                    return $this->response->setJSON([
                        "Code" => INVALID_REQUEST,
                        "Msg"  => "No se recibió el tipo de consulta"
                    ]);
                }
                $usuarioModel = new UsuarioModel();
                $response = $usuarioModel->lista_usuarios($tipo);
                // var_dump($response);
            }
        } else {
            $response["Code"] = REQUEST_FAILED;
            $response["Msg"]  = "No se encontró el Rol del usuario";
        }

        return $this->response->setJSON($response);
    }

    /* =========================
     * DATOS FACTURACIÓN
     * ========================= */
    public function datos_facturacion()
    {
        if ($this->request->getMethod() !== 'post') {
            return $this->response->setJSON([
                'Code' => METHOD_NOT_ALLOWED,
                'Msg'  => MSG_METHOD_NOT_ALLOWED
            ]);
        }

        $token = $this->request->getPost('Token');

        if (empty($token)) {
            return $this->response->setJSON([
                'Code' => INVALID_REQUEST,
                'Msg'  => 'No se encontró token'
            ]);
        }

        return $this->response->setJSON(
            $this->userModel->obtiene_datos_facturacion($token)
        );
    }

    /* =========================
     * DATOS DIRECCIÓN
     * ========================= */
    public function datos_direccion()
    {
        if ($this->request->getMethod() !== 'post') {
            return $this->response->setJSON([
                'Code' => METHOD_NOT_ALLOWED,
                'Msg'  => MSG_METHOD_NOT_ALLOWED
            ]);
        }

        $token = $this->request->getPost('Token');

        if (empty($token)) {
            return $this->response->setJSON([
                'Code' => INVALID_REQUEST,
                'Msg'  => 'No se encontró token'
            ]);
        }

        return $this->response->setJSON(
            $this->userModel->obtiene_datos_direcciones($token)
        );
    }

    /* =========================
     * REGISTRA DIRECCIÓN
     * ========================= */
    public function registra_direccion()
    {
        if ($this->request->getMethod() !== 'post') {
            return $this->response->setJSON([
                'Code' => METHOD_NOT_ALLOWED,
                'Msg'  => MSG_METHOD_NOT_ALLOWED
            ]);
        }

        $data = $this->request->getPost();

        if (empty($data['Token'])) {
            return $this->response->setJSON([
                'Code' => INVALID_REQUEST,
                'Msg'  => 'No se encontró token'
            ]);
        }

        $required = ['Recibe', 'Calle', 'Numero', 'Colonia', 'Municipio', 'Estado', 'Codigo_Postal', 'Pais', 'Telefono'];

        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->response->setJSON([
                    'Code' => INVALID_REQUEST,
                    'Msg'  => 'Se requieren todos los campos'
                ]);
            }
        }

        return $this->response->setJSON(
            $this->userModel->registra_direccion(
                $data['Token'],
                $data['Recibe'],
                $data['Calle'],
                $data['Numero'],
                $data['Interior'] ?? '',
                $data['Colonia'],
                $data['Municipio'],
                $data['Estado'] ?? '',
                $data['Codigo_Postal'],
                $data['Referencia'] ?? '',
                $data['Notas'] ?? '',
                $data['Pais'],
                $data['Telefono']
            )
        );
    }

    /* =========================
     * REGISTRA FACTURACIÓN
     * ========================= */
    public function registra_facturacion()
    {
        if ($this->request->getMethod() !== 'post') {
            return $this->response->setJSON([
                'Code' => METHOD_NOT_ALLOWED,
                'Msg'  => MSG_METHOD_NOT_ALLOWED
            ]);
        }

        $data = $this->request->getPost();
        $file = $this->request->getFile('Documento_situacion_fiscal');

        if (!$file || !$file->isValid()) {
            return $this->response->setJSON([
                'Code' => INVALID_REQUEST,
                'Msg'  => 'Documento fiscal requerido'
            ]);
        }

        $fileName = 'constancia_' . $data['RFC'] . '_' . date('YmdHis') . '.' . $file->getExtension();
        $file->move(WRITEPATH . 'uploads/documentos', $fileName);

        return $this->response->setJSON(
            $this->userModel->registra_facturacion(
                $data['Token'],
                $data['Razon_Social'] ?? '',
                $data['RFC'],
                $data['CURP'] ?? '',
                $data['Nombres'] ?? '',
                $data['Paterno'] ?? '',
                $data['Materno'] ?? '',
                $data['Calle'],
                $data['Numero'],
                $data['Interior'] ?? '',
                $data['Colonia'],
                $data['Municipio'],
                $data['Estado'] ?? '',
                $data['Codigo_Postal'],
                $data['Pais'],
                $data['Uso'],
                $data['Tipo_Persona'],
                $fileName
            )
        );
    }


    /******************************************************************************/
    // Frontend
    /******************************************************************************/

    public function login_cliente()
    {
        $db = \Config\Database::connect();
        $usuarioModel = new UsuarioModel();

        $user = trim((string) $this->request->getPost('user'));
        $pass = (string) $this->request->getPost('pass');
        $active = 1;


        if ($user === '' || $pass === '') {
            $response = array(
                'status' => 0,
                'message' => 'Ingresa tu correo y contraseña.',
                'Code' => 400
            );
            return json_encode($response);
            
        }

        $builder = $db->table('t_usuarios AS tu');
        $builder->select('
            tu.id_user, username, tu.id_rol, nom_rol, password, 
            nombres, paterno, materno, correo_electronico, id_tipo_usuario
        ');

        $builder->join('cat_roles AS cr', 'tu.id_rol = cr.id_rol');
        $builder->join(
            't_info_usuarios AS tiu',
            'tiu.id_user = tu.id_user',
            'left'
        );

        $builder->where('username', $user); // verificamos si existe el usuario
        $builder->where('tu.active', $active);
        $builder->where('tu.id_rol', 2);

        // $sql = $builder->getCompiledSelect();
        // echo $sql;
        // exit;

        $usuario = $builder->get()->getFirstRow();

        if (!$usuario) {
            $response = array(
                'status' => 0,
                'message' => 'Usuario y/o contraseña incorrectos',
                'Code' => 400
            );
            return json_encode($response);
        } else {
            if ($usuarioModel->verifyPass($pass, $usuario->password)) {

                $token = "plap" . date("YmdHis") . "-u" . $usuario->id_user  . "-" . bin2hex(random_bytes(8));

                $arr_session = array(
                    'User_ID' => $usuario->id_user,
                    'Token' => $token,
                    'User' => $usuario->username,
                    'Nombres' => $usuario->nombres,
                    'Paterno' => $usuario->paterno,
                    'Materno' => $usuario->materno,
                    'Rol' => $usuario->id_rol,
                    'Nom_Rol' => $usuario->nom_rol,
                    'Tipo_Usuario' => $usuario->id_tipo_usuario
                );

                $user_action = $usuarioModel->update(
                    $usuario->id_user,
                    [
                        'remember_token' => $token
                    ]
                );

                $session = session();
                $session->regenerate(true);
                $session->set($arr_session);

                setcookie("Username", $usuario->username, time() + (86400 * 30), "/"); // 86400 = 1 day
                setcookie("Nombres", $usuario->nombres, time() + (86400 * 30), "/"); // 86400 = 1 day
                setcookie("Paterno", $usuario->paterno, time() + (86400 * 30), "/"); // 86400 = 1 day
                setcookie("Email", $usuario->correo_electronico, time() + (86400 * 30), "/"); // 86400 = 1 day
                setcookie("Materno", $usuario->materno, time() + (86400 * 30), "/"); // 86400 = 1 day
                setcookie("UserID", $usuario->id_user, time() + (86400 * 30), "/"); // 86400 = 1 day
                setcookie("Tipo_Usuario", $usuario->id_tipo_usuario, time() + (86400 * 30), "/"); // 86400 = 1 day

                $response = array(
                    'status' => 1,
                    'message' => 'Success',
                    'Code' => 200
                );
                return json_encode($response);
            } else {
                $response = array(
                    'status' => 0,
                    'message' => 'Usuario o contraseña incorrectos',
                    'Code' => 400

                );
                return json_encode($response);
            }
        }

        
    }

    public function logout_cliente()
    {
        session()->destroy();

        return redirect()->to(base_url('login'));
    }
}
