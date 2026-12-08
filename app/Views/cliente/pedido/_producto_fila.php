<?php
// Fila de la tabla Producto / Precio / Cantidad / Total (compartida).
$idPosicion = (int) $producto['id_posicion'];
$esAccesorio = (int) ($producto['id_categoria'] ?? 0) === 5;
$esEspecial = !empty($producto['imagen_url']);
$porCotizar = '<span class="especial-precio">Por cotizar</span>';
$lineas = [];
for ($n = 1; $n <= 3; $n++) {
    $texto = trim((string) ($producto['texto_linea' . $n] ?? ''));
    if ($texto !== '') {
        $lineas[$n] = ['texto' => $texto];
    }
}
?>
                    <tr>
                        <td>
                            <div class="d-flex gap-3 align-items-start">
                                <img src="<?= esc($esEspecial ? $producto['imagen_url'] : $producto['foto']) ?>" alt="" class="compra-detalle__thumb rounded">
                                <div>
                                    <div class="fw-bold"><?= esc($producto['nom_producto']) ?></div>
                                    <div class="small text-white-50">Categoría: <?= esc($producto['nom_categoria']) ?></div>
                                    <?php if (!$esAccesorio): ?>
                                        <?php foreach ($lineas as $n => $linea): ?>
                                            <div class="small">Línea <?= $n ?>: <?= esc($linea['texto']) ?></div>
                                        <?php endforeach; ?>
                                        <div class="small d-flex align-items-center gap-2 mt-1">
                                            Color:
                                            <span class="compra-detalle__color" style="background-color:#<?= esc($producto['hex'] ?? '') ?>"></span>
                                            <?= esc($producto['color'] ?? '') ?>
                                        </div>
                                        <?php if ($idPosicion > 0): ?>
                                            <div class="small mt-1">Distribución:<br>
                                                <img src="<?= base_url('img/posiciones/p' . $idPosicion . '.jpg') ?>" alt="Distribución <?= $idPosicion ?>" class="compra-detalle__posicion">
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td class="text-center"><?= $esEspecial && (float) $producto['precio_unitario'] <= 0 ? $porCotizar : '$' . number_format((float) $producto['precio_unitario'], 2) ?></td>
                        <td class="text-center"><?= (int) $producto['cantidad'] ?></td>
                        <td class="text-center fw-bold"><?= $esEspecial && (float) $producto['total'] <= 0 ? $porCotizar : '$' . number_format((float) $producto['total'], 2) ?></td>
                    </tr>
