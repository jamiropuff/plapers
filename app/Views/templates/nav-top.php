<?php
$session = session();

$esClienteAutenticado =
    $session->has('User_ID') &&
    (int) $session->get('Rol') === 2;

$urlUsuario = $esClienteAutenticado
    ? base_url('cliente')
    : base_url('login');
?>
<!-- Header area start here -->
<div class="top__header py-3" style="background-color: #000000;">
    <div class="container-fluid px-4 px-lg-5">
        <div class="top__wrapper d-flex justify-content-between align-items-center gap-4">
            <a href="<?= base_url() ?>/index.php" class="brand-logo">
                <img src="<?= base_url() ?>/assets/images/logo-plapers/logo-plapers.svg" alt="logo Plapers" class="navbar-logo-img">
            </a>

            <!-- Centered Desktop Menu -->
            <div class="header-wrapper-desktop d-lg-flex d-none">
                <ul class="main-menu-desktop d-flex align-items-center mb-0 list-unstyled gap-3 gap-xl-4 flex-wrap justify-content-center">
                    <li>
                        <a href="<?= base_url() ?>" class="<?= (isset($menu_activo) && $menu_activo == 'inicio') ? 'nav-inicio-link' : '' ?>">INICIO</a>
                    </li>
                    <li>
                        <a href="#">TIENDA <i class="fa-regular fa-angle-down"></i></a>
                        <ul class="sub-menu">
                            <li class="subtwohober">
                                <a href="<?= base_url('placas/americana') ?>">
                                    Americana
                                </a>
                            </li>
                            <li class="subtwohober">
                                <a href="<?= base_url('placas/europea') ?>">
                                    Europea
                                </a>
                            </li>
                            <li class="subtwohober">
                                <a href="<?= base_url('placas/euromini') ?>">
                                    Euromini
                                </a>
                            </li>
                            <li class="subtwohober">
                                <a href="<?= base_url('placas/bicicleta') ?>">
                                    Bicicleta
                                </a>
                            </li>
                            <li class="subtwohober">
                                <a href="<?= base_url('placas/especial') ?>">
                                    Especiales
                                </a>
                            </li>
                            <li class="subtwohober">
                                <a href="<?= base_url('accesorios') ?>">
                                    Accesorios
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li>
                        <a href="<?= base_url('web/acerca_de') ?>" class="<?= (isset($menu_activo) && $menu_activo == 'nosotros') ? 'nav-inicio-link' : '' ?>">NOSOTROS</a>
                    </li>
                    <li>
                        <a href="<?= base_url('web/galeria') ?>" class="<?= (isset($menu_activo) && $menu_activo == 'galeria') ? 'nav-inicio-link' : '' ?>">GALERÍA</a>
                    </li>
                    <li>
                        <a href="<?= base_url('web/faqs') ?>" class="<?= (isset($menu_activo) && $menu_activo == 'faqs') ? 'nav-inicio-link' : '' ?>">FAQS</a>
                    </li>
                    <li>
                        <a href="<?= base_url('web/contacto') ?>" class="<?= (isset($menu_activo) && $menu_activo == 'contacto') ? 'nav-inicio-link' : '' ?>">CONTACTO</a>
                    </li>
                </ul>
            </div>

            <!-- Right Icons -->
            <div class="account__wrap d-flex align-items-center">
                <?php $userAccountUrl = (session()->has('User_ID') && (int)session('Rol') === 2) ? base_url('mi-cuenta') : base_url('login'); ?>
                <div class="account d-flex d-lg-none align-items-center">
                    <div class="user__icon">
                        <a href="<?= esc($urlUsuario) ?>" aria-label="<?= $esClienteAutenticado ? 'Mi cuenta' : 'Iniciar sesión' ?>" title="<?= $esClienteAutenticado ? 'Mi cuenta' : 'Iniciar sesión' ?>">
                            <?= $esClienteAutenticado ? '<i class="fa-solid fa-user-check"></i>' : '<i class="fa-regular fa-user"></i>' ?>
                        </a>
                    </div>
                </div>
                <div class="d-none d-lg-flex align-items-center gap-4">
                    <div class="user__icon">
                        <a href="<?= esc($urlUsuario) ?>" class="text-white fs-5" aria-label="<?= $esClienteAutenticado ? 'Mi cuenta' : 'Iniciar sesión' ?>" title="<?= $esClienteAutenticado ? 'Mi cuenta' : 'Iniciar sesión' ?>">
                            <?= $esClienteAutenticado ? '<i class="fa-solid fa-user-check"></i>' : '<i class="fa-regular fa-user"></i>' ?>
                        </a>
                    </div>
                    <div class="cart__icon position-relative">
                        <a href="<?= base_url() ?>/carrito" class="text-white fs-5">
                            <i class="fa-regular fa-cart-shopping"></i>
                            <span class="cart-badge-dot">0</span>
                        </a>
                    </div>
                </div>
                <div class="cart d-flex d-lg-none align-items-center">
                    <a href="<?= base_url() ?>/carrito" class="cart__icon position-relative">
                        <i class="fa-regular fa-cart-shopping"></i>
                        <span class="cart-badge-dot">0</span>
                    </a>
                </div>
                <!-- Mobile Hamburger Menu -->
                <div class="header-bar d-lg-none ms-3" style="margin-left: 10px; cursor: pointer;">
                    <i class="fa-regular fa-bars text-white fs-5"></i>
                </div>
            </div>
        </div>
    </div>
</div>
<header class="header-section d-lg-none">
    <div class="container">
        <div class="header-wrapper">
            <!-- header-bar moved to top__header -->
            <ul class="main-menu">
                <li>
                    <a href="#">TIENDA <i class="fa-regular fa-angle-down"></i></a>
                    <ul class="sub-menu">
                        <li class="subtwohober">
                            <a href="<?= base_url('placas/americana') ?>">
                                Placa Americana
                            </a>
                        </li>
                        <li class="subtwohober">
                            <a href="<?= base_url('placas/europea') ?>">
                                Placa Europea
                            </a>
                        </li>
                        <li class="subtwohober">
                            <a href="<?= base_url('placas/euromini') ?>">
                                Placa Euromini
                            </a>
                        </li>
                        <li class="subtwohober">
                            <a href="<?= base_url('placas/bicicleta') ?>">
                                Placa Bicicleta
                            </a>
                        </li>
                        <li class="subtwohober">
                            <a href="<?= base_url('placas/especial') ?>">
                                Placa especial
                            </a>
                        </li>
                        <li class="subtwohober">
                            <a href="<?= base_url('accesorios') ?>">
                                Accesorios
                            </a>
                        </li>
                    </ul>
                </li>
                <li>
                    <a href="<?= base_url('web/acerca_de') ?>" class="<?= (isset($menu_activo) && $menu_activo == 'nosotros') ? 'nav-inicio-link' : '' ?>">NOSOTROS</a>
                </li>
                <li>
                    <a href="<?= base_url('web/galeria') ?>" class="<?= (isset($menu_activo) && $menu_activo == 'galeria') ? 'nav-inicio-link' : '' ?>">GALERÍA</a>
                </li>
                <li>
                    <a href="<?= base_url('web/faqs') ?>" class="<?= (isset($menu_activo) && $menu_activo == 'faqs') ? 'nav-inicio-link' : '' ?>">FAQS</a>
                </li>
                <li>
                    <a href="<?= base_url('web/contacto') ?>" class="<?= (isset($menu_activo) && $menu_activo == 'contacto') ? 'nav-inicio-link' : '' ?>">CONTACTO</a>
                </li>
            </ul>
        </div>
    </div>

</header>
<!-- Header area end here -->

<!-- Preloader area start -->
<div class="loading">
    <span class="text-capitalize">L</span>
    <span>o</span>
    <span>a</span>
    <span>d</span>
    <span>i</span>
    <span>n</span>
    <span>g</span>
</div>

<div id="preloader">
</div>
<!-- Preloader area end -->

<!-- Mouse cursor area start here -->
<div class="mouse-cursor cursor-outer"></div>
<div class="mouse-cursor cursor-inner"></div>
<!-- Mouse cursor area end here -->

<main>