<?php
// Parcial compartido por compras/productos y compras/orden.
$limpiar = static fn($valor) => ($valor === null || $valor === '' || $valor === '0') ? '' : (string) $valor;
?>
            <!-- Dirección de envío -->
            <?php if ($direccion): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card bg-dark text-white border-secondary h-100">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3"><i class="fa-solid fa-truck text-primary me-2"></i>Dirección de Envío</h5>
                        <p class="mb-2"><span class="text-white-50">Recibe:</span> <?= esc($limpiar($direccion['recibe'])) ?></p>
                        <p class="mb-2"><span class="text-white-50">Teléfono:</span> <?= esc($limpiar($direccion['telefono'])) ?></p>
                        <p class="mb-2">
                            <?= esc($limpiar($direccion['calle'])) ?> No. <?= esc($limpiar($direccion['numero'])) ?> <?= esc($limpiar($direccion['interior'])) ?><br>
                            Col. <?= esc($limpiar($direccion['colonia'])) ?><br>
                            <?= esc($limpiar($direccion['municipio'])) ?><?= $limpiar($direccion['nombre_estado'] ?? '') !== '' ? ', ' . esc($direccion['nombre_estado']) : '' ?><br>
                            C.P. <?= esc($limpiar($direccion['codigo_postal'])) ?>
                        </p>
                        <?php if ($limpiar($direccion['referencia']) !== ''): ?>
                            <p class="mb-1 small"><span class="text-white-50">Referencia:</span> <?= esc($direccion['referencia']) ?></p>
                        <?php endif; ?>
                        <?php if ($limpiar($direccion['notas_adicionales']) !== ''): ?>
                            <p class="mb-0 small"><span class="text-white-50">Notas:</span> <?= esc($direccion['notas_adicionales']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
