<?php
$a = $Accesorio;
$dirFotos = base_url('fotos/' . (int) $a['id_subcategoria']) . '/';
$foto = $dirFotos . $a['foto'];
$ejemplo = !empty($a['ejemplo']) ? $dirFotos . $a['ejemplo'] : null;
$datos = [
    'id_producto'     => (int) $a['id_producto'],
    'nom_producto'    => $a['nom_producto'],
    'descripcion'     => $a['descripcion'] ?? '',
    'precio_unitario' => (float) $a['precio_unitario'],
    'id_categoria'    => (int) $a['id_categoria'],
    'id_subcategoria' => (int) $a['id_subcategoria'],
    'foto'            => $foto,
];
?>
<main>
    <section class="product-area pt-30 pb-130">
        <div class="container">
            <nav class="mb-30" aria-label="Ruta">
                <a href="<?= base_url() ?>" class="text-white-50">Inicio</a>
                <span class="text-white-50 mx-2">&gt;</span>
                <a href="<?= base_url('accesorios') ?>" class="text-white-50">Accesorios</a>
                <span class="text-white-50 mx-2">&gt;</span>
                <span class="text-white"><?= esc($a['nom_producto']) ?></span>
            </nav>

            <div class="row g-5">
                <div class="col-md-5">
                    <img id="accesorioFoto" class="img-fluid w-100" src="<?= esc($foto, 'attr') ?>" alt="<?= esc($a['nom_producto'], 'attr') ?>" style="border-radius: 8px;">
                    <?php if ($ejemplo): ?>
                        <div class="d-flex gap-2 mt-3">
                            <img class="accesorio-miniatura" src="<?= esc($foto, 'attr') ?>" alt="Foto del producto" style="width: 80px; cursor: pointer; border-radius: 5px; border: 1px solid #fff;">
                            <img class="accesorio-miniatura" src="<?= esc($ejemplo, 'attr') ?>" alt="Ejemplo de uso" style="width: 80px; cursor: pointer; border-radius: 5px; border: 1px solid #fff;">
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-md-7">
                    <h2 class="title-placas mb-2"><?= esc($a['nom_producto']) ?></h2>
                    <p class="fs-10 mb-3"><?= esc($a['clave']) ?></p>
                    <h3 class="secondary-color mb-4">$<?= number_format((float) $a['precio_unitario'], 2) ?></h3>

                    <?php if (trim((string) $a['descripcion']) !== ''): ?>
                        <p class="text-white mb-4"><?= nl2br(esc($a['descripcion'])) ?></p>
                    <?php endif; ?>

                    <hr>

                    <div class="d-flex align-items-end gap-3 flex-wrap mt-4">
                        <div>
                            <label for="cantidadAccesorio" class="form-label fw-bold text-white">Cantidad</label>
                            <input type="number" id="cantidadAccesorio" class="form-control" value="1" min="1" max="999" step="1" style="width: 110px;">
                        </div>
                        <button type="button" class="btn btn-primary" id="btnAgregarAccesorio">
                            <i class="fa-regular fa-cart-shopping me-1" aria-hidden="true"></i> Agregar al carrito
                        </button>
                        <a href="<?= base_url('accesorios') ?>" class="btn btn-outline-light">Ver más accesorios</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?= view('store/_accesorios_carrito') ?>

<script>
    (function () {
        var datos = <?= json_encode($datos, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

        document.getElementById('btnAgregarAccesorio').addEventListener('click', function () {
            agregarAccesorio(datos, document.getElementById('cantidadAccesorio').value);
        });

        document.querySelectorAll('.accesorio-miniatura').forEach(function (miniatura) {
            miniatura.addEventListener('click', function () {
                document.getElementById('accesorioFoto').src = miniatura.src;
            });
        });
    })();
</script>
