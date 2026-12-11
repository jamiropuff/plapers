<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthRoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        // Validar que exista una sesión autenticada.
        if (
            !$session->has('User_ID') ||
            !$session->has('Rol')
        ) {
            if (empty($arguments) || !in_array('2', $arguments, true)) {
                return redirect()->to(ADMIN_HOME . 'panel');
            }

            // Cliente sin sesión: al iniciar sesión regresa a la página que pidió
            // (main.js solo acepta destinos internos permitidos).
            $destino = trim($request->getUri()->getPath(), '/');

            return redirect()->to(base_url('login') . ($destino !== '' ? '?redirect=' . rawurlencode($destino) : ''));
        }

        // Roles permitidos definidos en Routes.php.
        $rolesPermitidos = array_map(
            'intval',
            $arguments ?? []
        );

        // Validar permisos.
        if (!in_array((int) $session->Rol, $rolesPermitidos, true)) {

            if ((int) $session->Rol === 2) {
                return redirect()->to(base_url('mi-cuenta'));
            }

            // Personal sin permiso para esta sección.
            $esAjax = $request->isAJAX()
                || str_contains($request->getHeaderLine('Accept'), 'application/json')
                || strtolower($request->getMethod()) === 'post';

            if ($esAjax) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['ok' => false, 'msg' => 'No tienes permiso para esta sección.']);
            }

            return redirect()->to(ADMIN_HOME . 'panel/home');
        }
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null
    ) {
        // Sin acciones posteriores.
    }
}
