<?php
/**
 * Dashboard del panel para Producción (Home::dashboard, rol 5): sin ventas ni importes.
 * Pendientes = órdenes pagadas "En producción"; producidas = placas fabricadas en el año elegido.
 */
$numero = static fn ($valor) => number_format((int) $valor);
$placasTexto = static fn ($n) => $numero($n) . ((int) $n === 1 ? ' placa' : ' placas');

$placasPendientes = array_sum(array_column($pendientes, 'placas'));
$hoy = date('Y-m-d');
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
                            <h2 class="text-dark mb-1 font-weight-light fs-totales"><?= $numero($placasPendientes) ?></h2>
                            <h6 class="text-muted font-weight-normal mb-0 w-100 text-truncate">Placas pendientes<br>(en producción)</h6>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="clock"></i></span>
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
                            <h2 class="text-dark mb-1 font-weight-light fs-totales"><?= $numero(count($pendientes)) ?></h2>
                            <h6 class="text-muted font-weight-normal mb-0 w-100 text-truncate">Órdenes pendientes<br>(en producción)</h6>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="clipboard"></i></span>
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
                            <h2 class="text-dark mb-1 font-weight-light fs-totales"><?= $numero($resumen['placas']) ?></h2>
                            <h6 class="text-muted font-weight-normal mb-0 w-100 text-truncate">Placas producidas<br>en <?= (int) $anio ?></h6>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="package"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="w-100">
                            <h2 class="text-dark mb-1 font-weight-light fs-totales"><?= $numero($resumen['ordenes']) ?></h2>
                            <h6 class="text-muted font-weight-normal mb-0 w-100 text-truncate">Órdenes producidas<br>en <?= (int) $anio ?></h6>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="check-circle"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Placas pendientes -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Placas pendientes</h4>
                    <p class="text-muted font-14 mb-0">Órdenes en producción, la entrega más próxima primero</p>
                    <div class="table-responsive mt-3" style="max-height: 294px; overflow-y: auto;">
                        <table class="table table-sm no-wrap v-middle mb-0">
                            <thead>
                                <tr class="border-0">
                                    <th class="border-0 font-14 font-weight-medium text-muted">Orden</th>
                                    <th class="border-0 font-14 font-weight-medium text-muted">Cliente</th>
                                    <th class="border-0 font-14 font-weight-medium text-muted text-end">Placas</th>
                                    <th class="border-0 font-14 font-weight-medium text-muted">Entrega</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pendientes)): ?>
                                    <tr><td colspan="4" class="text-muted">No hay placas pendientes.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($pendientes as $orden): ?>
                                    <?php
                                    $entrega = $orden['fecha_entrega'];
                                    $claseEntrega = !$entrega ? 'text-muted' : ($entrega < $hoy ? 'text-danger' : ($entrega === $hoy ? 'text-warning' : ''));
                                    ?>
                                    <tr>
                                        <td class="font-14">
                                            <a href="/panel/ordenes/productos/<?= (int) $orden['id_orden'] ?>">#<?= esc(folio_orden($orden['id_orden'], $orden['id_orden_ligada'])) ?></a>
                                            <?php if ($orden['recoleccion']): ?>
                                                <span class="badge bg-light text-dark ms-1">Recolección</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="font-14 text-dark text-truncate" style="max-width: 180px;" title="<?= esc($orden['cliente']) ?>"><?= esc($orden['cliente']) ?></td>
                                        <td class="font-14 text-end"><?= $numero($orden['placas']) ?></td>
                                        <td class="font-14 <?= $claseEntrega ?>">
                                            <?php if ($entrega): ?>
                                                <?= date('d/m/Y', strtotime($entrega)) ?>
                                                <?php if ($entrega < $hoy): ?><small>(vencida)</small><?php elseif ($entrega === $hoy): ?><small>(hoy)</small><?php endif; ?>
                                            <?php else: ?>
                                                Sin fecha
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráfica -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Placas producidas por mes</h4>
                    <p class="text-muted font-14 mb-0">Placas fabricadas en <?= (int) $anio ?> · <?= $placasTexto($resumen['placas']) ?></p>
                    <div class="grafica-produccion-mes mt-3 position-relative" style="height: 294px;"></div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- ============================================================== -->
<!-- End Container fluid  -->
<!-- ============================================================== -->
