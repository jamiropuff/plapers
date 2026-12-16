<!-- Mis Compras - Area de Cliente -->
<main class="py-5" style="background-color: #0d0d0d; min-height: 80vh;">
    <div class="container">
        <!-- Breadcrumb / Titulo -->
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="text-white fw-bold">Mis Compras</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-white-50">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="<?= base_url('mi-cuenta') ?>" class="text-white-50">Mi Cuenta</a></li>
                        <li class="breadcrumb-item active text-primary" aria-current="page">Mis Compras</li>
                    </ol>
                </nav>
            </div>
        </div>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Columna Navegación -->
            <div class="col-lg-4 col-xl-3">
                <?= view('cliente/nav_cliente', ['seccion_activa' => 'mis_compras']) ?>
            </div>

            <!-- Columna Contenido Principal -->
            <div class="col-lg-8 col-xl-9">
                <div class="card bg-dark text-white border-secondary shadow-sm">
                    <div class="card-header bg-transparent border-secondary py-3 d-flex justify-content-between align-items-center">
                        <h5 class="card-title text-white mb-0">
                            <i class="fa-solid fa-box-open text-primary me-2"></i> Historial de Pedidos
                        </h5>
                        <span class="badge bg-secondary"><?= count($ordenes) ?> órdenes</span>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($ordenes)): ?>
                            <div class="p-5 text-center">
                                <div class="text-white-50 mb-3">
                                    <i class="fa-solid fa-cart-shopping fa-3x"></i>
                                </div>
                                <h5 class="text-white">Aún no tienes compras realizadas</h5>
                                <p class="text-white-50 small mb-4">Explora nuestro catálogo de placas personalizadas y haz tu primer pedido.</p>
                                <a href="<?= base_url('placas/tienda') ?>" class="btn btn-primary px-4 py-2">
                                    <i class="fa-solid fa-store me-2"></i> Ir a la Tienda
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover align-middle mb-0">
                                    <thead>
                                        <tr class="text-white-50 small border-secondary">
                                            <th class="ps-4">Folio</th>
                                            <th>Fecha</th>
                                            <th>Estatus Pedido</th>
                                            <th>Estatus Pago</th>
                                            <th>Total</th>
                                            <th class="text-center">Ver pedido<br>Subir comprobante de pago<br>Subir constancia de situación fiscal</th>
                                            <th class="text-center">Ver Ficha de Pago</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($ordenes as $orden): ?>
                                            <?php
                                            $porCotizar = (int) ($orden->pendientes ?? 0) > 0;
                                            $listaParaPagar = (int) ($orden->especiales ?? 0) > 0 && !$porCotizar
                                                && (float) $orden->total > 0 && (int) $orden->id_estatus_pago === 1;
                                            ?>
                                            <tr class="border-secondary">
                                                <td class="ps-4 fw-bold text-primary">
                                                    #<?= esc(folio_orden($orden->id_orden, $orden->id_orden_ligada ?? null)) ?>
                                                    <?php if ((int) ($orden->id_orden_ligada ?? 0) > 0): ?>
                                                        <div class="small fw-normal text-white-50">Placas especiales de tu pedido #<?= (int) $orden->id_orden_ligada ?></div>
                                                    <?php elseif ((int) ($orden->orden_especial ?? 0) > 0): ?>
                                                        <div class="small fw-normal">
                                                            <a href="<?= base_url('compras/productos/' . (int) $orden->orden_especial) ?>" class="text-white-50" title="Misma compra: se entregan juntas">
                                                                <i class="fa-solid fa-link me-1"></i>+ placas especiales #<?= (int) $orden->orden_especial ?>
                                                            </a>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="small text-white-50"><?= esc($orden->fecha_pedido ? date('d/m/Y', strtotime($orden->fecha_pedido)) : 'N/A') ?></td>
                                                <td>
                                                    <span class="badge bg-info text-dark">
                                                        <?= esc($orden->estatus_pedido ?? 'En proceso') ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if (isset($orden->id_estatus_pago) && $orden->id_estatus_pago == 2): ?>
                                                        <span class="badge bg-success">Pagado</span>
                                                    <?php elseif (isset($orden->id_estatus_pago) && $orden->id_estatus_pago == 3): ?>
                                                        <span class="badge bg-danger">Cancelado</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning text-dark">Pendiente</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="fw-bold"><?= $porCotizar ? '<span class="especial-precio">Por cotizar</span>' : '$' . number_format((float) $orden->total, 2) . ' MXN' ?></td>
                                                <td class="text-center">
                                                    <?php if ($listaParaPagar): ?>
                                                        <div class="d-flex flex-column gap-1 align-items-center">
                                                            <a href="<?= base_url('compras/productos/' . (int) $orden->id_orden) ?>" class="btn btn-sm btn-outline-light">
                                                                <i class="fa-solid fa-file-arrow-up me-1"></i> Subir comprobante
                                                            </a>
                                                            <a href="<?= base_url('compras/pagar/' . (int) $orden->id_orden) ?>" class="btn btn-sm btn-warning fw-bold">
                                                                <i class="fa-brands fa-paypal me-1"></i> Pagar en línea
                                                            </a>
                                                        </div>
                                                    <?php else: ?>
                                                        <a href="<?= base_url('compras/productos/' . (int) $orden->id_orden) ?>" class="btn btn-sm btn-outline-light">
                                                            <i class="fa-solid fa-file-arrow-up me-1"></i> Ver pedido
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <a href="<?= base_url('compras/orden/' . (int) $orden->id_orden) ?>" class="btn btn-sm btn-outline-light">
                                                        <i class="fa-solid fa-file-invoice-dollar me-1"></i> Ficha de pago
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="<?= base_url('js/cliente.js') ?>"></script>
