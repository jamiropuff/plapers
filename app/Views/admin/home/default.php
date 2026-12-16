<?php
/**
 * Dashboard del panel (Home::dashboard). Ventas = órdenes pagadas del año elegido.
 * Diseño y Producción no ven importes ($verImportes = false).
 */
$verImportes = !empty($verImportes);
$moneda = static fn ($valor) => '$' . number_format((float) $valor, 2);
$numero = static fn ($valor) => number_format((int) $valor);
$mesesNombre = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

$topCantidad = $resumen['top_cantidad'] ?? null;
$topImporte = $resumen['top_importe'] ?? null;
$nombreProducto = static fn (?array $p) => $p ? $p['nombre'] . ($p['categoria'] !== '' ? ' · ' . $p['categoria'] : '') : 'Sin ventas';
$hayMejorCliente = (bool) array_filter(array_column($mejorClientePorMes, 'cliente'));
?>
<!-- ============================================================== -->
<!-- Container fluid  -->
<!-- ============================================================== -->
<div class="container-fluid">
    <!-- Año -->
    <div class="row mb-3">
        <div class="col-12 d-flex justify-content-end">
            <form method="get" action="<?= base_url('panel/home') ?>" class="d-flex align-items-center gap-2">
                <label for="anioDashboard" class="text-muted mb-0">Año</label>
                <select id="anioDashboard" name="anio" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                    <?php foreach ($anios as $a): ?>
                        <option value="<?= (int) $a ?>" <?= (int) $a === (int) $anio ? 'selected' : '' ?>><?= (int) $a ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
    </div>

    <!-- *************************************************************** -->
    <!-- Cuadritos -->
    <!-- *************************************************************** -->
    <div class="row">
        <div class="col-sm-6 col-lg-3">
            <div class="card border-end">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="w-100">
                            <h2 class="text-dark mb-1 font-weight-light fs-totales"><?= $numero($resumen['placas']) ?></h2>
                            <h6 class="text-muted font-weight-normal mb-0 w-100 text-truncate">Total de placas vendidas</h6>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="package"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-end">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="w-100">
                            <h2 class="text-dark mb-1 font-weight-light fs-totales"><?= $verImportes ? $moneda($resumen['ventas']) : '—' ?></h2>
                            <h6 class="text-muted font-weight-normal mb-0 w-100 text-truncate">Total de ventas<br>($ MXN)</h6>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="dollar-sign"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-end">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="w-100" style="min-width: 0;">
                            <h2 class="text-dark mb-1 font-weight-light fs-totales"><?= $topCantidad ? $numero($topCantidad['cantidad']) : '0' ?></h2>
                            <h6 class="text-muted font-weight-normal mb-1 w-100 text-truncate">Producto más vendido<br>(cantidad)</h6>
                            <small class="text-dark d-block " title="<?= esc($nombreProducto($topCantidad)) ?>"><?= esc($nombreProducto($topCantidad)) ?></small>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="award"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="w-100" style="min-width: 0;">
                            <h2 class="text-dark mb-1 font-weight-light fs-totales"><?= $verImportes ? ($topImporte ? $moneda($topImporte['importe']) : '$0.00') : '—' ?></h2>
                            <h6 class="text-muted font-weight-normal mb-1 w-100 text-truncate">Producto más vendido<br>($ MXN)</h6>
                            <small class="text-dark d-block " title="<?= esc($nombreProducto($topImporte)) ?>"><?= esc($nombreProducto($topImporte)) ?></small>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="trending-up"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- *************************************************************** -->
    <!-- Gráficas -->
    <!-- *************************************************************** -->
    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Total de ventas por mes</h4>
                    <p class="text-muted font-14 mb-0">Placas vendidas en <?= (int) $anio ?></p>
                    <div class="grafica-ventas-mes mt-3 position-relative" style="height: 294px;"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Cliente que más compró por mes</h4>
                    <p class="text-muted font-14 mb-0">Placas compradas por el mejor cliente de cada mes de <?= (int) $anio ?></p>
                    <div class="grafica-mejor-cliente mt-3 position-relative" style="height: 294px;"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Actividad reciente -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Actividad reciente</h4>
                    <p class="text-muted font-14 mb-0">Últimos clientes que compraron</p>
                    <div class="mt-4 activity">
                        <?php if (empty($ultimasCompras)): ?>
                            <p class="text-muted mb-0">Aún no hay compras pagadas.</p>
                        <?php endif; ?>
                        <?php foreach ($ultimasCompras as $i => $compra): ?>
                            <div class="d-flex align-items-start <?= $i < count($ultimasCompras) - 1 ? 'border-left-line pb-3' : '' ?>">
                                <div>
                                    <a href="/panel/ordenes/productos/<?= (int) $compra['id_orden'] ?>" class="btn btn-info btn-circle mb-2 btn-item">
                                        <i data-feather="shopping-cart"></i>
                                    </a>
                                </div>
                                <div class="ms-3 mt-2">
                                    <h5 class="text-dark font-weight-medium mb-2"><?= esc($compra['cliente']) ?></h5>
                                    <p class="font-14 mb-2 text-muted">
                                        Compró <strong><?= $numero($compra['placas']) ?></strong> placa<?= (int) $compra['placas'] === 1 ? '' : 's' ?>
                                        <?php if ($verImportes): ?>
                                            por <strong><?= $moneda($compra['total']) ?></strong>
                                        <?php endif; ?>
                                        <br>
                                        <a href="/panel/ordenes/productos/<?= (int) $compra['id_orden'] ?>">Orden #<?= esc(folio_orden($compra['id_orden'], $compra['id_orden_ligada'])) ?></a>
                                    </p>
                                    <span class="font-weight-light font-14 text-muted"><?= $compra['fecha'] ? date('d/m/Y H:i', strtotime($compra['fecha'])) : '' ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detalle del mejor cliente por mes -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Mejor cliente de cada mes · <?= (int) $anio ?></h4>
                    <div class="table-responsive mt-3">
                        <table class="table table-sm no-wrap v-middle mb-0">
                            <thead>
                                <tr class="border-0">
                                    <th class="border-0 font-14 font-weight-medium text-muted">Mes</th>
                                    <th class="border-0 font-14 font-weight-medium text-muted">Cliente</th>
                                    <th class="border-0 font-14 font-weight-medium text-muted text-end">Placas</th>
                                    <?php if ($verImportes): ?>
                                        <th class="border-0 font-14 font-weight-medium text-muted text-end">Pagó en el mes</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$hayMejorCliente): ?>
                                    <tr><td colspan="4" class="text-muted">Sin ventas en <?= (int) $anio ?>.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($mejorClientePorMes as $fila): ?>
                                        <?php if ($fila['cliente'] === null) continue; ?>
                                        <tr>
                                            <td class="font-14"><?= $mesesNombre[(int) $fila['mes']] ?></td>
                                            <td class="font-14 text-dark"><?= esc($fila['cliente']) ?></td>
                                            <td class="font-14 text-end"><?= $numero($fila['placas']) ?></td>
                                            <?php if ($verImportes): ?>
                                                <td class="font-14 text-end"><?= $moneda($fila['importe']) ?></td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- ============================================================== -->
<!-- End Container fluid  -->
<!-- ============================================================== -->
