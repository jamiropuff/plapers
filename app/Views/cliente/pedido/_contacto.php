<?php
// Parcial compartido por compras/productos y compras/orden.
$limpiar = static fn($valor) => ($valor === null || $valor === '' || $valor === '0') ? '' : (string) $valor;
?>
            <!-- Datos de contacto -->
            <div class="col-md-6 col-lg-4">
                <div class="card bg-dark text-white border-secondary h-100">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3"><i class="fa-solid fa-user text-primary me-2"></i>Datos de Contacto</h5>
                        <p class="mb-2"><span class="text-white-50">Nombre:</span><br>
                            <?= esc(trim(($contacto['nombres'] ?? '') . ' ' . ($contacto['paterno'] ?? '') . ' ' . ($contacto['materno'] ?? ''))) ?>
                        </p>
                        <p class="mb-2"><span class="text-white-50">Correo:</span><br><?= esc($contacto['correo_electronico'] ?? '') ?></p>
                        <p class="mb-2"><span class="text-white-50">Tus observaciones:</span><br><?= esc($limpiar($orden['observaciones_usuario'] ?? '') ?: '—') ?></p>
                        <p class="mb-0"><span class="text-white-50">Observaciones Plapers:</span><br><?= esc($limpiar($orden['observaciones_plapers'] ?? '') ?: '—') ?></p>
                    </div>
                </div>
            </div>
