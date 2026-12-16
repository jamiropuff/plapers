<?php
/**
 * Aviso de compra mixta: la orden especial está ligada a la normal (o al revés).
 * Recibe $ordenFila (fila de OrdenModel::obtieneDatosOrdenPorId).
 */
$idLigada = (int) ($ordenFila['id_orden_ligada'] ?? 0);
$idEspecial = (int) ($ordenFila['orden_especial'] ?? 0);
$ordenRelacionada = $idLigada ?: $idEspecial;

if ($ordenRelacionada > 0) { ?>
    <div class="col-12">
        <div class="alert alert-info d-flex align-items-center py-2 mb-2">
            <i class="fa-solid fa-link me-2"></i>
            <div>
                <?php if ($idLigada) { ?>
                    Esta orden de <strong>placas especiales</strong> es parte de la misma compra que la orden
                    <a href="/panel/ordenes/productos/<?= $idLigada ?>" class="fw-bold">#<?= $idLigada ?></a>.
                    El envío se cobró en la orden #<?= $idLigada ?>: <strong>se envían juntas</strong>.
                <?php } else { ?>
                    Esta compra también incluye la orden de <strong>placas especiales</strong>
                    <a href="/panel/ordenes/productos/<?= $idEspecial ?>" class="fw-bold">#<?= $idEspecial ?>(<?= (int) $ordenFila['id_orden'] ?>)</a>.
                    Si lleva envío, <strong>se envían juntas</strong>.
                <?php } ?>
            </div>
        </div>
    </div>
<?php } ?>
