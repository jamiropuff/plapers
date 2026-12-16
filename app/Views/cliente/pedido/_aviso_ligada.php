<?php
/**
 * Compra mixta: la orden de placas especiales está ligada a la de placas
 * normales; son la misma compra y se entregan juntas.
 * Recibe $orden (fila de ComprasController::ordenDelCliente).
 */
$idLigada = (int) ($orden['id_orden_ligada'] ?? 0);
$idEspecial = (int) ($orden['orden_especial'] ?? 0);

if ($idLigada > 0 || $idEspecial > 0): ?>
    <div class="alert alert-info d-flex align-items-start">
        <i class="fa-solid fa-link me-2 mt-1"></i>
        <div>
            <?php if ($idLigada > 0): ?>
                Este pedido de <strong>placas especiales</strong> es parte de tu misma compra que el pedido
                <a href="<?= base_url('compras/productos/' . $idLigada) ?>" class="fw-bold">#<?= $idLigada ?></a>.
                El envío se cobró en el pedido #<?= $idLigada ?> y las placas de ambos pedidos se entregan juntas.
            <?php else: ?>
                Tu compra también incluye el pedido de <strong>placas especiales</strong>
                <a href="<?= base_url('compras/productos/' . $idEspecial) ?>" class="fw-bold">#<?= $idEspecial ?>(<?= (int) $orden['id_orden'] ?>)</a>.
                Las placas de ambos pedidos se entregan juntas.
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
