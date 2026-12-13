<?php
$Accesorios = $Accesorios ?? [];
$moneda = static fn($valor) => '$' . number_format((float) $valor, 2);
$fotoUrl = static fn(array $a) => base_url('fotos/' . (int) $a['id_subcategoria'] . '/' . $a['foto']);

// Tipos para el filtro (subcategorías: base, porta placa americano, porta placa europeo).
$tipos = [];
foreach ($Accesorios as $accesorio) {
    $tipos[(int) $accesorio['id_subcategoria']] = $accesorio['nom_subcategoria'];
}
?>
<main>
    <section class="product-area pt-30 pb-130">
        <div class="container">
            <div class="pb-20 bor-bottom shop-page-wrp d-flex justify-content-between align-items-center mb-65">
                <h2 class="title-placas"><?= esc($Titulo) ?></h2>
                <p class="fw-600"><?= esc($Descripcion) ?></p>
                <?php if (count($tipos) > 1): ?>
                    <div class="short">
                        <select id="filtroAccesorios" aria-label="Filtrar accesorios">
                            <option value="0">Todo</option>
                            <?php foreach ($tipos as $idTipo => $nombreTipo): ?>
                                <option value="<?= $idTipo ?>"><?= esc(ucfirst($nombreTipo)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!$Accesorios): ?>
                <p class="text-white text-center">Por el momento no hay accesorios disponibles.</p>
            <?php endif; ?>

            <div class="row g-4">
                <?php foreach ($Accesorios as $accesorio):
                    $url = base_url('accesorios/detalle/' . (int) $accesorio['id_producto']);
                    $datos = [
                        'id_producto'     => (int) $accesorio['id_producto'],
                        'nom_producto'    => $accesorio['nom_producto'],
                        'descripcion'     => $accesorio['descripcion'] ?? '',
                        'precio_unitario' => (float) $accesorio['precio_unitario'],
                        'id_categoria'    => (int) $accesorio['id_categoria'],
                        'id_subcategoria' => (int) $accesorio['id_subcategoria'],
                        'foto'            => $fotoUrl($accesorio),
                    ];
                ?>
                    <div class="col-xl-3 col-lg-4 col-md-6 accesorio-item" data-tipo="<?= (int) $accesorio['id_subcategoria'] ?>">
                        <div class="product__item">
                            <a href="<?= $url ?>" class="product__image pt-20 d-block">
                                <img class="font-image" src="<?= esc($datos['foto'], 'attr') ?>" alt="<?= esc($accesorio['nom_producto'], 'attr') ?>">
                                <img class="back-image" src="<?= esc($datos['foto'], 'attr') ?>" alt="">
                            </a>
                            <div class="product__content">
                                <h4 class="product-title"><a href="<?= $url ?>" class="secondary-hover"><?= esc($accesorio['nom_producto']) ?></a></h4>
                                <p class="fs-10"><?= esc($accesorio['clave']) ?></p>
                                <span class="secondary-color"><?= $moneda($accesorio['precio_unitario']) ?></span>
                                <div class="mt-3">
                                    <button type="button" class="btn btn-sm btn-primary btn-agregar-accesorio"
                                        data-accesorio="<?= esc(json_encode($datos, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr') ?>">
                                        <i class="fa-regular fa-cart-shopping me-1" aria-hidden="true"></i> Agregar al carrito
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>

<?= view('store/_accesorios_carrito') ?>

<script>
    document.querySelectorAll('.btn-agregar-accesorio').forEach(function (boton) {
        boton.addEventListener('click', function () {
            agregarAccesorio(JSON.parse(boton.dataset.accesorio), 1);
        });
    });

    // nice-select (script.js) dispara "change" con jQuery: se escucha con jQuery al cargar la página.
    document.addEventListener('DOMContentLoaded', function () {
        var filtroAccesorios = document.getElementById('filtroAccesorios');
        if (!filtroAccesorios || !window.jQuery) return;

        jQuery(filtroAccesorios).on('change', function () {
            var tipo = String(filtroAccesorios.value);
            document.querySelectorAll('.accesorio-item').forEach(function (item) {
                item.style.display = (tipo === '0' || item.dataset.tipo === tipo) ? '' : 'none';
            });
        });
    });
</script>
