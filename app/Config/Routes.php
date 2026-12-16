<?php

namespace Config;

// Create a new instance of our RouteCollection class.
$routes = Services::routes();

// Load the system's routing file first, so that the app and ENVIRONMENT
// can override as needed.
if (is_file(SYSTEMPATH . 'Config/Routes.php')) {
    require SYSTEMPATH . 'Config/Routes.php';
}

/*
 * --------------------------------------------------------------------
 * Router Setup
 * --------------------------------------------------------------------
 */
$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('Home');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
// The Auto Routing (Legacy) is very dangerous. It is easy to create vulnerable apps
// where controller filters or CSRF protection are bypassed.
// If you don't want to define all routes, please use the Auto Routing (Improved).
// Set `$autoRoutesImproved` to true in `app/Config/Feature.php` and set the following to true.
// $routes->setAutoRoute(false);

/*
 * --------------------------------------------------------------------
 * Route Definitions
 * --------------------------------------------------------------------
 */

// We get a performance increase by specifying the default
// route since we don't have to scan directories.
/**********************************************************************/
/* Website */
/**********************************************************************/
// Home
$routes->get('/', 'Home::index');

// Login de clientes
$routes->get('login', 'Home::iniciar_sesion');
$routes->post('login/autenticar', 'UserController::login_cliente');
$routes->get('login/salir', 'UserController::logout_cliente');

$routes->get('/cliente', 'Cliente::index');

// Registro de clientes
$routes->get('/registro', 'RegistroController::index');
$routes->get('/register', 'RegistroController::index');
$routes->post('/registro/guardar', 'RegistroController::guardar');
$routes->post('boletin/registro', 'BoletinesController::registro');

// Área privada de clientes
$routes->group('', ['filter' => 'authCliente:2'], static function ($routes) {

    // Mi cuenta
    $routes->get('mi-cuenta', 'ClientesController::mi_cuenta');
    $routes->post('mi-cuenta/actualizar-datos', 'ClientesController::actualizar_datos');
    $routes->post('mi-cuenta/cambiar-password', 'ClientesController::cambiar_password');

    // Mis compras
    $routes->get('mis-compras', 'ClientesController::mis_compras');
    $routes->get('mis-compras/detalle/(:num)', 'ClientesController::detalle_compra/$1');

    // Detalle del pedido: comprobante, constancia, reseñas
    $routes->get('compras/productos/(:num)', 'ComprasController::productos/$1');
    $routes->get('compras/orden/(:num)', 'ComprasController::orden/$1');
    $routes->post('compras/productos/(:num)/comprobante', 'ComprasController::subirComprobante/$1');
    $routes->post('compras/productos/(:num)/constancia', 'ComprasController::subirConstancia/$1');
    $routes->post('compras/productos/(:num)/resena', 'ComprasController::guardarResena/$1');
    $routes->get('compras/archivo/(:num)/(comprobante|constancia)', 'ComprasController::archivo/$1/$2');
    $routes->get('compras/pagar/(:num)', 'ComprasController::pagar/$1');

    // Mis direcciones
    $routes->get('mis-direcciones', 'ClientesController::mis_direcciones');
    $routes->post('mis-direcciones/guardar', 'ClientesController::guardar_direccion');
    $routes->get('mis-direcciones/obtener/(:num)', 'ClientesController::obtener_direccion/$1');
    $routes->post('mis-direcciones/actualizar', 'ClientesController::actualizar_direccion');
    $routes->post('mis-direcciones/eliminar/(:num)', 'ClientesController::eliminar_direccion/$1');

    // Domicilio Fiscal
    $routes->get('domicilio-fiscal', 'ClientesController::domicilio_fiscal');
    $routes->post('domicilio-fiscal/guardar', 'ClientesController::guardar_domicilio_fiscal');
    $routes->get('domicilio-fiscal/obtener/(:num)', 'ClientesController::obtener_domicilio_fiscal/$1');
    $routes->post('domicilio-fiscal/eliminar/(:num)', 'ClientesController::eliminar_domicilio_fiscal/$1');

    // Checkout: Paso 2
    $routes->get('carrito/paso2', 'Cliente::paso2');
    $routes->post('carrito/paso2/domicilios', 'Cliente::seleccionar_domicilios');

    // Checkout: Paso 3
    $routes->get('carrito/paso3', 'Cliente::paso3');
    $routes->post('carrito/procesar-compra', 'CarritoController::procesarCompra');
});

//Secciones
$routes->get('/web/acerca_de', 'Home::acerca_de');
$routes->get('/acerca_de', 'Home::acerca_de'); // Alias para acceso directo
$routes->get('/web/galeria', 'Home::galeria');
$routes->get('/galeria', 'Home::galeria'); // Alias para acceso directo
$routes->get('/web/faqs', 'Home::faqs');
$routes->get('/faqs', 'Home::faqs'); // Alias para acceso directo
$routes->get('/web/contacto', 'Home::contacto');
$routes->get('/contacto', 'Home::contacto'); // Alias para acceso directo

// Tienda
$routes->addRedirect('placas/tienda', 'placas/americana');
$routes->get('placas/americana', 'Placas::americana');
$routes->get('placas/europea', 'Placas::europea');
$routes->get('placas/bicicleta', 'Placas::bicicleta');
$routes->get('placas/euromini', 'Placas::euromini');

$routes->get('placas/detalle/(:num)', 'Placas::detalle/$1');
$routes->get('placas/detalles_producto/(:num)', 'Placas::detalleJSON/$1');
$routes->get('accesorios', 'Placas::accesorios');
$routes->get('accesorios/detalle/(:num)', 'Placas::detalleAccesorio/$1');

// Placas especiales (imagen del cliente + texto)
$routes->get('placas/especial', 'Placas::especial');
$routes->post('placas/especial/imagen', 'Placas::subirImagenEspecial');
$routes->get('placas/especial/imagen/(:segment)', 'Placas::imagenEspecial/$1');

// PayPal - Retornos del checkout
$routes->match(['get', 'post'], 'carrito/success', 'Cliente::paypal_success');
$routes->get('carrito/cancel', 'Cliente::paypal_cancel');

// PayPal - IPN (solo POST, sin barra final: PayPal no sigue redirecciones)
$routes->post('carrito/verify', 'Cliente::verify');


//Catalogos
$routes->get('catalogos', 'Catalogos::catalogos');

// Carrito
$routes->get('carrito', 'CarritoController::carrito');
// Precios calculados en el servidor (misma regla que se cobra)
$routes->post('carrito/cotizar', 'CarritoController::cotizar');
// Guardar en sesión el tipo de envío y método de pago elegidos en el carrito
$routes->post('carrito/opciones', 'CarritoController::opciones');
// Datos adicionales (domicilios)
$routes->get('carrito/continuar', 'Cliente::continuar_compra');


// Footer
$routes->get('aviso-de-privacidad', 'Home::aviso_privacidad');

// Contact
$routes->post('enviar_contacto', 'Home::enviar_contacto');



/**********************************************************************/
/* Admin */
/**********************************************************************/
$routes->get('panel', 'Home::admin');

// Login
$routes->post('admin/login', 'UserController::login');
$routes->get('admin/logout', 'UserController::logout');

use Config\PanelAccesos;

// Todo el personal (Admin, Ventas, Diseño, Producción)
$routes->group('', ['filter' => PanelAccesos::filtro('staff')], static function ($routes) {
    $routes->get('panel/home', 'Home::dashboard');
    $routes->get('uploads/(:segment)/(:any)', 'FileController::serveFile/$1/$2');

    // Password
    $routes->get('panel/password', 'UserController::password');
    $routes->post('panel/password/upd', 'UserController::upd_pass');
    //$routes->get('/password/upd/(:num)', 'UserController::upd_pass/$1'); // Solo para actualizar manualmente
});

// Usuarios (Admin)
$routes->group('', ['filter' => PanelAccesos::filtro('usuarios')], static function ($routes) {
    $routes->get('panel/usuarios/user', 'UserController::ver_usuarios');
    $routes->get('panel/usuarios/staff', 'UserController::ver_usuarios');
    $routes->post('panel/usuarios/lista', 'UserController::usuariosJSON');
    $routes->get('panel/usuarios/editar/(:num)', 'UserController::editar_usuario/$1');
    $routes->post('panel/usuarios/editar/(:num)', 'UserController::guardar_usuario/$1');
    // Liga anterior de la tabla de usuarios
    $routes->get('usuarios/editar/(:num)', 'UserController::editar_usuario/$1');
    // $routes->get('/users/create', 'UserController::crear_usuario');
    // $routes->get('/users/testpass', 'UserController::test_pass');
    // $routes->post('/users/update', 'UserController::update');
    // $routes->post('/users/delete', 'UserController::delete');
});

// Órdenes (Admin, Ventas, Producción)
$routes->group('', ['filter' => PanelAccesos::filtro('ordenes')], static function ($routes) {
    $routes->get('panel/ordenes/activas', 'OrdenesController::ordenes_activas');
    $routes->get('panel/ordenes/lista_activas', 'OrdenesController::ordenes_activasJSON');
    $routes->get('panel/ordenes/productos/(:num)', 'OrdenesController::productos/$1');
    // Cambio de estatus del pedido y Excel por orden
    $routes->get('panel/ordenes/estatus/correo', 'OrdenesController::borradorCorreoEstatus');
    $routes->post('panel/ordenes/estatus/pedido', 'OrdenesController::cambiarEstatusPedido');
    $routes->get('panel/ordenes/excel/(:num)', 'OrdenesController::excel/$1');
    $routes->get('panel/ordenes/finalizadas', 'OrdenesController::ordenes_finalizadas');
    $routes->post('panel/ordenes/lista_finalizadas', 'OrdenesController::ordenes_finalizadasJSON');
});

// Ficha de pago de la orden (Admin, Ventas)
$routes->group('', ['filter' => PanelAccesos::filtro('ficha_pago')], static function ($routes) {
    $routes->get('panel/ordenes/orden/(:num)', 'OrdenesController::orden/$1');
});

// Cambio de estatus de pago (Admin, Ventas)
$routes->group('', ['filter' => PanelAccesos::filtro('cambiar_pago')], static function ($routes) {
    $routes->post('panel/ordenes/estatus/pago', 'OrdenesController::cambiarEstatusPago');
});

// Placas especiales: costo y correo con el total a pagar (Admin, Ventas)
$routes->group('', ['filter' => PanelAccesos::filtro('cotizar')], static function ($routes) {
    $routes->post('panel/ordenes/especial/precio', 'OrdenesController::guardarPrecioEspecial');
    $routes->get('panel/ordenes/especial/correo/(:num)', 'OrdenesController::borradorCorreoCotizacion/$1');
    $routes->post('panel/ordenes/especial/correo', 'OrdenesController::enviarCorreoCotizacion');
});

// Órdenes canceladas (Admin, Ventas)
$routes->group('', ['filter' => PanelAccesos::filtro('canceladas')], static function ($routes) {
    $routes->get('panel/ordenes/canceladas', 'OrdenesController::ordenes_canceladas');
    $routes->post('panel/ordenes/lista_canceladas', 'OrdenesController::ordenes_canceladasJSON');
});

// Reportes (Admin, Ventas)
$routes->group('', ['filter' => PanelAccesos::filtro('reportes')], static function ($routes) {
    $routes->get('panel/reportes/ver-reporte', 'ReportesController::ver_reporte');
    $routes->get('panel/reportes/lista', 'ReportesController::reporteJSON');
});

// Clientes (Admin, Ventas)
$routes->group('', ['filter' => PanelAccesos::filtro('clientes')], static function ($routes) {
    $routes->get('panel/clientes/ver-clientes', 'ClientesController::ver_clientes');
    $routes->get('panel/clientes/lista', 'ClientesController::listaJSON');
    $routes->get('panel/clientes/info/(:num)', 'ClientesController::info/$1');
    $routes->post('panel/clientes/cambiar_tipo_usuario', 'ClientesController::cambiar_tipo_usuario');
});

// Suscritos al boletín (Admin, Ventas)
$routes->group('', ['filter' => PanelAccesos::filtro('boletin')], static function ($routes) {
    $routes->get('panel/boletin/suscritos', 'BoletinesController::lista_suscritos');
});

// Catálogos (Admin, Diseño)
$routes->group('', ['filter' => PanelAccesos::filtro('catalogos')], static function ($routes) {
    // Categorias
    $routes->get('panel/catalogos/categorias', 'CategoriasController::lista');
    $routes->get('panel/catalogos/categorias/lista', 'CategoriasController::listaJSON');
    $routes->get('panel/catalogos/categorias/(:num)', 'CategoriasController::busca/$1');
    $routes->post('panel/catalogos/categorias/agrega', 'CategoriasController::agrega');
    $routes->post('panel/catalogos/categorias/edita', 'CategoriasController::edita');
    $routes->post('panel/catalogos/categorias/activa', 'CategoriasController::activa');
    $routes->post('panel/catalogos/categorias/desactiva', 'CategoriasController::desactiva');

    // Subcategorias
    $routes->get('panel/catalogos/subcategorias', 'SubcategoriasController::lista');
    $routes->get('panel/catalogos/subcategorias/lista', 'SubcategoriasController::listaJSON');
    $routes->get('panel/catalogos/subcategorias/(:num)', 'SubcategoriasController::busca/$1');
    $routes->post('panel/catalogos/subcategorias/agrega', 'SubcategoriasController::agrega');
    $routes->post('panel/catalogos/subcategorias/edita', 'SubcategoriasController::edita');
    $routes->post('panel/catalogos/subcategorias/activa', 'SubcategoriasController::activa');
    $routes->post('panel/catalogos/subcategorias/desactiva', 'SubcategoriasController::desactiva');

    // Productos
    $routes->get('panel/catalogos/productos', 'ProductosController::lista');
    $routes->get('panel/catalogos/productos/lista', 'ProductosController::listaJSON');
    $routes->get('panel/catalogos/productos/(:num)', 'ProductosController::busca/$1');
    $routes->post('panel/catalogos/productos/agrega', 'ProductosController::agrega');
    $routes->post('panel/catalogos/productos/edita', 'ProductosController::edita');
    $routes->post('panel/catalogos/productos/activa', 'ProductosController::activa');
    $routes->post('panel/catalogos/productos/desactiva', 'ProductosController::desactiva');
});





/*
 * --------------------------------------------------------------------
 * Additional Routing
 * --------------------------------------------------------------------
 *
 * There will often be times that you need additional routing and you
 * need it to be able to override any defaults in this file. Environment
 * based routes is one such time. require() additional route files here
 * to make that happen.
 *
 * You will have access to the $routes object within that file without
 * needing to reload it.
 */
if (is_file(APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php')) {
    require APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php';
}
