<?php
/**
 * Ficha de pago del pedido: /compras/orden/{id_orden}
 */
$idOrden = (int) $orden['id_orden'];
$folio = folio_orden($idOrden, $orden['id_orden_ligada'] ?? null);
$envioDomicilio = (int) $orden['id_tipo_envio'] === 1;
$metodoPago = (int) $orden['id_tipo_pago'] === 1 ? 'PayPal' : 'Depósito bancario';
$cantidadProductos = array_sum(array_map(static fn($p) => (int) $p['cantidad'], $productos));
$moneda = static fn($valor) => '$ ' . number_format((float) $valor, 2);
$porCotizar = !empty($porCotizar);
$listaParaPagar = !empty($listaParaPagar);
?>
<main class="py-5 compra-detalle" style="background-color: #0d0d0d; min-height: 80vh;">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12 d-flex flex-wrap justify-content-between align-items-end gap-2">
                <div>
                    <h2 class="text-white fw-bold">Ficha de pago · Pedido #<?= $folio ?></h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-white-50">Inicio</a></li>
                            <li class="breadcrumb-item"><a href="<?= base_url('mis-compras') ?>" class="text-white-50">Mis Compras</a></li>
                            <li class="breadcrumb-item active text-primary" aria-current="page">Ficha de pago #<?= $folio ?></li>
                        </ol>
                    </nav>
                </div>
                <span class="badge <?= (int) $orden['id_estatus_pago'] === 2 ? 'bg-success' : ((int) $orden['id_estatus_pago'] === 3 ? 'bg-danger' : 'bg-warning text-dark') ?> fs-6">
                    Pago: <?= esc($orden['estatus_pago'] ?? 'Pendiente') ?>
                </span>
            </div>
        </div>

        <?= view('cliente/pedido/_aviso_ligada', ['orden' => $orden]) ?>

        <!-- Contacto / Envío / Datos fiscales -->
        <div class="row g-4">
            <?= view('cliente/pedido/_contacto', ['orden' => $orden, 'contacto' => $contacto]) ?>

            <?php if ($direccion): ?>
                <?= view('cliente/pedido/_direccion_envio', ['direccion' => $direccion]) ?>
            <?php else: ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card bg-dark text-white border-secondary h-100">
                        <div class="card-body">
                            <h5 class="card-title fw-bold mb-3"><i class="fa-solid fa-truck text-primary me-2"></i>Dirección de Envío</h5>
                            <p class="mb-0 text-white-50">Recoger en oficina.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($facturacion): ?>
                <?= view('cliente/pedido/_direccion_fiscal', ['facturacion' => $facturacion]) ?>
            <?php else: ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card bg-dark text-white border-secondary h-100">
                        <div class="card-body">
                            <h5 class="card-title fw-bold mb-3"><i class="fa-solid fa-file-invoice text-primary me-2"></i>Datos Fiscales</h5>
                            <p class="mb-0 text-white-50">No se solicitó factura.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Productos -->
        <div class="table-responsive mt-5">
            <table class="table table-dark align-middle mb-0 tabla-productos-pedido">
                <thead>
                    <tr class="text-white-50 small">
                        <th>Producto</th>
                        <th class="text-center">Precio</th>
                        <th class="text-center">Cantidad</th>
                        <th class="text-center">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $producto): ?>
                        <?= view('cliente/pedido/_producto_fila', ['producto' => $producto]) ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Tipo de envío y método de pago / Detalles de pago -->
        <div class="row g-4 mt-4">
            <div class="col-md-6">
                <div class="card bg-dark text-white border-secondary h-100">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-2"><i class="fa-solid fa-truck-fast text-primary me-2"></i>Tipo de envío</h5>
                        <p class="mb-4"><?= $envioDomicilio ? 'Envío a domicilio' : 'Recoger en oficina' ?></p>

                        <h5 class="card-title fw-bold mb-2"><i class="fa-solid fa-credit-card text-primary me-2"></i>Método de pago</h5>
                        <p class="mb-0"><?= $metodoPago ?></p>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card bg-dark text-white border-secondary h-100">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3"><i class="fa-solid fa-receipt text-primary me-2"></i>Detalles de pago</h5>
                        <table class="table table-dark mb-0">
                            <tr><td class="text-white-50">Cantidad de productos</td><td class="text-end"><?= $cantidadProductos ?></td></tr>
                            <tr><td class="text-white-50">Subtotal</td><td class="text-end"><?= $moneda($orden['subtotal']) ?></td></tr>
                            <?php if ((float) $orden['envio'] > 0): ?>
                                <tr><td class="text-white-50">Envío</td><td class="text-end"><?= $moneda($orden['envio']) ?></td></tr>
                            <?php endif; ?>
                            <tr><td class="text-white-50">IVA</td><td class="text-end"><?= $moneda($orden['iva']) ?></td></tr>
                            <tr><td class="fw-bold">Total a pagar</td><td class="text-end fw-bold fs-5"><?= $porCotizar ? '<span class="especial-precio">Por cotizar</span>' : $moneda($orden['total']) . ' MXN' ?></td></tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-4">
            <a href="<?= base_url('mis-compras') ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left me-1"></i> Regresar a Mis Compras</a>
            <a href="<?= base_url('compras/productos/' . $idOrden) ?>" class="btn btn-outline-light"><i class="fa-solid fa-eye me-1"></i> Ver pedido</a>
            <?php if ($listaParaPagar): ?>
                <a href="<?= base_url('compras/pagar/' . $idOrden) ?>" class="btn btn-warning fw-bold"><i class="fa-brands fa-paypal me-1"></i> Pagar en línea</a>
            <?php endif; ?>
        </div>
    </div>
</main>

<style>
    .compra-detalle__thumb { width: 90px; height: auto; background: #fff; }
    .compra-detalle__color { display: inline-block; width: 22px; height: 22px; border-radius: 50%; border: 1px solid #fff; }
    .compra-detalle__posicion { max-width: 120px; margin-top: 4px; }
</style>
