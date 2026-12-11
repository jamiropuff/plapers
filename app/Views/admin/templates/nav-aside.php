<?php use Config\PanelAccesos; ?>
<!-- ============================================================== -->
<!-- Left Sidebar - style you can find in sidebar.scss  -->
<!-- ============================================================== -->
<aside class="left-sidebar" data-sidebarbg="skin6">
  <!-- Sidebar scroll-->
  <div class="scroll-sidebar" data-sidebarbg="skin6">
    <!-- Sidebar navigation-->
    <nav class="sidebar-nav mb-5">
      <ul id="sidebarnav">
        <li class="sidebar-item"> <a class="sidebar-link sidebar-link" href="/panel/home"
            aria-expanded="false"><i data-feather="home" class="feather-icon"></i><span
              class="hide-menu">Dashboard</span></a></li>

        <?php if (PanelAccesos::puede('ordenes')): ?>
        <li class="list-divider"></li>

        <li class="nav-small-cap"><span class="hide-menu">Órdenes</span></li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="/panel/ordenes/activas" aria-expanded="false">
            <i class="fa-solid fa-file-invoice"></i><span class="hide-menu">Activas</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link sidebar-link" href="/panel/ordenes/finalizadas" aria-expanded="false">
            <i class="fa-solid fa-file-import"></i><span class="hide-menu">Finalizadas</span>
          </a>
        </li>
        <?php if (PanelAccesos::puede('canceladas')): ?>
        <li class="sidebar-item">
          <a class="sidebar-link sidebar-link" href="/panel/ordenes/canceladas" aria-expanded="false">
            <i class="fa-solid fa-file-excel"></i><span class="hide-menu">Canceladas</span>
          </a>
        </li>
        <?php endif ?>
        <?php endif ?>

        <?php if (PanelAccesos::puede('reportes')): ?>
        <li class="list-divider"></li>

        <li class="nav-small-cap"><span class="hide-menu">Reportes</span></li>
        <li class="sidebar-item">
          <a class="sidebar-link sidebar-link" href="/panel/reportes/ver-reporte" aria-expanded="false">
            <i class="fa-solid fa-file-invoice-dollar"></i><span class="hide-menu">Ver Reporte</span>
          </a>
        </li>
        <?php endif ?>

        <?php if (PanelAccesos::puede('clientes')): ?>
        <li class="list-divider"></li>

        <li class="nav-small-cap"><span class="hide-menu">Clientes</span></li>
        <li class="sidebar-item">
          <a class="sidebar-link sidebar-link" href="/panel/clientes/ver-clientes" aria-expanded="false">
            <i class="fa-solid fa-users"></i><span class="hide-menu">Ver Clientes</span>
          </a>
        </li>
        <?php endif ?>

        <?php if (PanelAccesos::puede('boletin')): ?>
        <li class="list-divider"></li>

        <li class="nav-small-cap"><span class="hide-menu">Boletín</span></li>
        <li class="sidebar-item">
          <a class="sidebar-link sidebar-link" href="/panel/boletin/suscritos" aria-expanded="false">
            <i class="fa-solid fa-envelope-open-text"></i><span class="hide-menu">Suscritos</span>
          </a>
        </li>
        <?php endif ?>

        <?php if (PanelAccesos::puede('catalogos')): ?>
        <li class="list-divider"></li>

        <li class="nav-small-cap"><span class="hide-menu">Catálogos</span></li>
        <li class="sidebar-item">
          <a class="sidebar-link sidebar-link" href="/panel/catalogos/categorias" aria-expanded="false">
            <i class="fa-solid fa-list"></i><span class="hide-menu">Categorías</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link sidebar-link" href="/panel/catalogos/subcategorias" aria-expanded="false">
            <i class="fa-solid fa-table-cells"></i><span class="hide-menu">Subcategorías</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link sidebar-link" href="/panel/catalogos/productos" aria-expanded="false">
            <i class="fa-solid fa-layer-group"></i><span class="hide-menu">Productos</span>
          </a>
        </li>
        <?php endif ?>

        <?php if (PanelAccesos::puede('usuarios')): ?>
        <li class="list-divider"></li>

        <li class="nav-small-cap"><span class="hide-menu">Usuarios</span></li>
        <li class="sidebar-item">
          <a class="sidebar-link sidebar-link" href="/panel/usuarios/staff" aria-expanded="false">
            <i class="fa-solid fa-users-gear"></i><span class="hide-menu">Staff</span>
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link sidebar-link" href="/panel/usuarios/user" aria-expanded="false">
            <i class="fa-solid fa-user-tag"></i><span class="hide-menu">Usuarios</span>
          </a>
        </li>
        <?php endif ?>

      </ul>
    </nav>
    <!-- End Sidebar navigation -->
  </div>
  <!-- End Sidebar scroll-->
</aside>
<!-- ============================================================== -->
<!-- End Left Sidebar - style you can find in sidebar.scss  -->
<!-- ============================================================== -->

<!-- ============================================================== -->
<!-- Page wrapper  -->
<!-- ============================================================== -->
<div class="page-wrapper">