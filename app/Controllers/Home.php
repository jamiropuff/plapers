<?php

namespace App\Controllers;
use App\Models\GaleriaModel;

class Home extends BaseController
{
    public function index()
    {

        $data = array(
            'Titulo' => "Home",
            'Descripcion' => ""
        );

        $data_nav = ['menu_activo' => 'inicio'];
        echo view('templates/header');
        echo view('templates/nav-top', $data_nav);
        echo view('home/banner-slides');
        echo view('home/default',$data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    public function acerca_de()
    {

        $data = array(
            'Titulo' => "Acerca de",
            'Descripcion' => ""
        );

        $data_nav = ['menu_activo' => 'nosotros'];
        echo view('templates/header');
        echo view('templates/nav-top', $data_nav);
        echo view('aboutus/default', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    public function galeria()
    {

        $galeriaModel = new GaleriaModel();

        $data = array(
            'Titulo' => "Galeria",
            'Descripcion' => "",
            'Galeria' => $galeriaModel->obtiene_galeria()
        );

        $data_nav = ['menu_activo' => 'galeria'];
        echo view('templates/header');
        echo view('templates/nav-top', $data_nav);
        echo view('gallery/default', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    public function faqs()
    {

        $data = array(
            'Titulo' => "Faqs",
            'Descripcion' => ""
        );

        $data_nav = ['menu_activo' => 'faqs'];
        echo view('templates/header');
        echo view('templates/nav-top', $data_nav);
        echo view('faqs/default', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    public function contacto()
    {

        $data = array(
            'Titulo' => "Contacto",
            'Descripcion' => ""
        );

        $data_nav = ['menu_activo' => 'contacto'];
        echo view('templates/header');
        echo view('templates/nav-top', $data_nav);
        echo view('contact/default', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    public function iniciar_sesion()
    {

        $data = array(
            'Titulo' => "Inicio de Sesión",
            'Descripcion' => "",
        );

        echo view('templates/header');
        echo view('templates/nav-top');
        echo view('users/default', $data);
        echo view('templates/footer');
        echo view('templates/close');
    }

    

    public function admin()
    {
        $session = session();

        // Si ya inició sesión como admin, NO mostrar login otra vez
        if ($session->has('User_ID') && \Config\PanelAccesos::puede('staff')) {
            return redirect()->to(ADMIN_HOME . 'panel/home');
        }

        echo view('admin/templates/index');
    }

    public function dashboard()
    {
        $session = session();

        $data_breadcrumb = array(
            'title' => 'Dashboard',
            'icon' => '<i class="fas fa-tachometer-alt"></i>'
        );

        helper('orden');
        $dashboard = new \App\Models\DashboardModel();

        $data_session = array(
            'session' => $session
        );

        $data_footer = array(
            'menu' => 'dashboard',
        );

        // Producción no ve ventas: solo sus placas pendientes y las fabricadas.
        if ((int) $session->get('Rol') === 5) {
            $anios = $dashboard->aniosConProduccion();
            $anio = $this->anioElegido($anios);

            $data_main = array(
                'menu' => 'dashboard',
                'anio' => $anio,
                'anios' => $anios,
                'pendientes' => $dashboard->ordenesPendientesProduccion(),
                'resumen' => $dashboard->resumenProduccion($anio),
                'produccionPorMes' => $dashboard->produccionPorMes($anio),
            );

            echo view('admin/templates/header');
            echo view('admin/templates/nav-top', $data_session);
            echo view('admin/templates/nav-aside');
            echo view('admin/templates/breadcrumb', $data_breadcrumb);
            echo view('admin/home/produccion', $data_main);
            echo view('admin/templates/footer', $data_footer);
            echo view('admin/scripts/dashboard-produccion', $data_main);
            echo view('admin/templates/end', $data_footer);
            return;
        }

        // Año a consultar: ?anio= si tiene ventas; si no, el año en curso.
        $anios = $dashboard->aniosConVentas();
        $anio = $this->anioElegido($anios);

        $data_main = array(
            'menu' => 'dashboard',
            'anio' => $anio,
            'anios' => $anios,
            'resumen' => $dashboard->resumen($anio),
            'ventasPorMes' => $dashboard->ventasPorMes($anio),
            'mejorClientePorMes' => $dashboard->mejorClientePorMes($anio),
            'ultimasCompras' => $dashboard->ultimasCompras(3),
            // Diseño y Producción no ven importes (Config\PanelAccesos).
            'verImportes' => \Config\PanelAccesos::puede('ver_importes'),
        );

        echo view('admin/templates/header');
        echo view('admin/templates/nav-top', $data_session);
        echo view('admin/templates/nav-aside');
        echo view('admin/templates/breadcrumb', $data_breadcrumb);
        echo view('admin/home/default', $data_main);
        echo view('admin/templates/footer', $data_footer);
        echo view('admin/scripts/dashboard', $data_main);
        echo view('admin/templates/end', $data_footer);
    }

    /**
     * Año a consultar: ?anio= si está en $anios; si no, el año en curso
     * (que se agrega a $anios para que aparezca en el selector).
     */
    private function anioElegido(array &$anios): int
    {
        $anio = (int) $this->request->getGet('anio');
        if (!in_array($anio, $anios, true)) {
            $anio = (int) date('Y');
        }
        if (!in_array($anio, $anios, true)) {
            array_unshift($anios, $anio);
        }

        return $anio;
    }
}
