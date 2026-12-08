<?php
// Parcial compartido por compras/productos y compras/orden.
$limpiar = static fn($valor) => ($valor === null || $valor === '' || $valor === '0') ? '' : (string) $valor;
?>
            <!-- Dirección fiscal -->
            <?php if ($facturacion): ?>
            <?php
            $esMoral = (int) $facturacion['tipo_persona'] === 2;
            $titular = $esMoral
                ? $limpiar($facturacion['razon_social'])
                : trim($limpiar($facturacion['nombres']) . ' ' . $limpiar($facturacion['paterno']) . ' ' . $limpiar($facturacion['materno']));
            if ($titular === '') {
                $titular = $limpiar($facturacion['razon_social']);
            }
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card bg-dark text-white border-secondary h-100">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3"><i class="fa-solid fa-file-invoice text-primary me-2"></i>Dirección Fiscal</h5>
                        <p class="mb-2"><span class="text-white-50"><?= $esMoral ? 'Razón social' : 'Nombre' ?>:</span> <?= esc($titular) ?></p>
                        <p class="mb-2"><span class="text-white-50">RFC:</span> <?= esc($limpiar($facturacion['rfc'])) ?></p>
                        <?php if (!$esMoral && $limpiar($facturacion['curp']) !== ''): ?>
                            <p class="mb-2"><span class="text-white-50">CURP:</span> <?= esc($facturacion['curp']) ?></p>
                        <?php endif; ?>
                        <?php if ($limpiar($facturacion['nombre_uso'] ?? '') !== ''): ?>
                            <p class="mb-2"><span class="text-white-50">Uso CFDI:</span> <?= esc($facturacion['nombre_uso']) ?></p>
                        <?php endif; ?>
                        <p class="mb-0">
                            <?= esc($limpiar($facturacion['calle'])) ?> No. <?= esc($limpiar($facturacion['numero'])) ?> <?= esc($limpiar($facturacion['interior'])) ?><br>
                            Col. <?= esc($limpiar($facturacion['colonia'])) ?><br>
                            <?= esc($limpiar($facturacion['municipio'])) ?><?= $limpiar($facturacion['nombre_estado'] ?? '') !== '' ? ', ' . esc($facturacion['nombre_estado']) : '' ?><br>
                            C.P. <?= esc($limpiar($facturacion['codigo_postal'])) ?>
                        </p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
