<?php
/**
 * Detalle de un pedido del cliente: /compras/productos/{id_orden}
 */
$idOrden = (int) $orden['id_orden'];
$folio = folio_orden($idOrden, $orden['id_orden_ligada'] ?? null);
$esDeposito = (int) $orden['id_tipo_pago'] === 2;
$requiereFactura = (int) $orden['id_facturacion'] > 0;

$limpiar = static fn($valor) => ($valor === null || $valor === '' || $valor === '0') ? '' : (string) $valor;
$esImagen = static fn(string $archivo) => in_array(strtolower(pathinfo($archivo, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'], true);

$urlComprobante = base_url('compras/archivo/' . $idOrden . '/comprobante');
$urlConstancia = base_url('compras/archivo/' . $idOrden . '/constancia');
$porCotizar = !empty($porCotizar);
$listaParaPagar = !empty($listaParaPagar);
$pagoCancelado = service('request')->getGet('pago') === 'cancelado';
?>
<main class="py-5 compra-detalle" style="background-color: #0d0d0d; min-height: 80vh;">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="text-white fw-bold">Pedido #<?= $folio ?></h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-white-50">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="<?= base_url('mis-compras') ?>" class="text-white-50">Mis Compras</a></li>
                        <li class="breadcrumb-item active text-primary" aria-current="page">Pedido #<?= $folio ?></li>
                    </ol>
                </nav>
            </div>
        </div>

        <?= view('cliente/pedido/_aviso_ligada', ['orden' => $orden]) ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
        <?php endif; ?>
        <?php if ($pagoCancelado && $listaParaPagar): ?>
            <div class="alert alert-info">No se completó el pago en PayPal. Tu pedido sigue pendiente: puedes intentarlo de nuevo o pagar por depósito y subir tu comprobante.</div>
        <?php endif; ?>
        <?php if ($porCotizar): ?>
            <div class="alert alert-warning">Estamos revisando el diseño de tus placas especiales. Te enviaremos el costo por correo y aquí podrás pagar en línea o subir tu comprobante de depósito.</div>
        <?php elseif ($listaParaPagar): ?>
            <div class="alert alert-success">Tu pedido ya tiene costo. Total a pagar: <strong>$<?= number_format((float) $orden['total'], 2) ?> MXN</strong>. Puedes pagar en línea o subir tu comprobante de depósito.</div>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <span class="badge bg-info text-dark">Pedido: <?= esc($orden['estatus_pedido'] ?? 'En proceso') ?></span>
            <span class="badge <?= (int) $orden['id_estatus_pago'] === 2 ? 'bg-success' : ((int) $orden['id_estatus_pago'] === 3 ? 'bg-danger' : 'bg-warning text-dark') ?>">
                Pago: <?= esc($orden['estatus_pago'] ?? 'Pendiente') ?>
            </span>
            <span class="badge bg-secondary">Método: <?= esc($orden['tipo_pago'] ?? '') ?></span>
            <span class="badge bg-secondary"><?= (int) $orden['id_tipo_envio'] === 1 ? 'Envío a domicilio' : 'Recoger en oficina' ?></span>
        </div>

        <div class="row g-4">
            <?= view('cliente/pedido/_contacto', ['orden' => $orden, 'contacto' => $contacto]) ?>

            <!-- Comprobante de pago (depósito) -->
            <?php if ($esDeposito): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card bg-dark text-white border-secondary h-100">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3"><i class="fa-solid fa-receipt text-primary me-2"></i>Comprobante de pago</h5>

                        <?php if (!empty($orden['comprobante'])): ?>
                            <a href="<?= $urlComprobante ?>" target="_blank" rel="noopener" class="d-block mb-3">
                                <?php if ($esImagen($orden['comprobante'])): ?>
                                    <img src="<?= $urlComprobante ?>" alt="Comprobante de pago" class="img-fluid rounded border border-secondary compra-detalle__archivo">
                                <?php else: ?>
                                    <i class="fa-solid fa-file fa-2x me-2"></i> Ver comprobante
                                <?php endif; ?>
                            </a>
                            <small class="text-white-50 d-block mb-2">¿Te equivocaste de archivo? Puedes reemplazarlo:</small>
                        <?php else: ?>
                            <p class="small text-white-50">Sube la foto o captura de tu depósito o transferencia (JPG, PNG o GIF, máx. 5 MB).</p>
                        <?php endif; ?>

                        <?php if ($porCotizar): ?>
                            <p class="small text-warning mb-0">Podrás subir tu comprobante cuando te enviemos el costo de tus placas especiales.</p>
                        <?php else: ?>
                        <form action="<?= base_url('compras/productos/' . $idOrden . '/comprobante') ?>" method="post" enctype="multipart/form-data" class="js-subir-archivo" data-max="5242880" data-ext="jpg,jpeg,png,gif">
                            <?= csrf_field() ?>
                            <input type="file" class="form-control mb-2" name="archivo" accept=".jpg,.jpeg,.png,.gif,image/*" required>
                            <button class="btn btn-primary w-100" type="submit">
                                <i class="fa-solid fa-upload me-1"></i> <?= empty($orden['comprobante']) ? 'Cargar' : 'Reemplazar' ?>
                            </button>
                        </form>
                        <?php endif; ?>

                        <?php if ($listaParaPagar): ?>
                            <div class="text-center text-white-50 small my-2">o bien</div>
                            <a href="<?= base_url('compras/pagar/' . $idOrden) ?>" class="btn btn-warning w-100 fw-bold">
                                <i class="fa-brands fa-paypal me-1"></i> Pagar en línea con PayPal
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Constancia de situación fiscal (si pidió factura) -->
            <?php if ($requiereFactura): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card bg-dark text-white border-secondary h-100">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3"><i class="fa-solid fa-file-pdf text-primary me-2"></i>Constancia de Situación Fiscal</h5>

                        <?php if (!empty($orden['constancia'])): ?>
                            <?php if ($esImagen($orden['constancia'])): ?>
                                <a href="<?= $urlConstancia ?>" target="_blank" rel="noopener" class="d-block mb-3">
                                    <img src="<?= $urlConstancia ?>" alt="Constancia de situación fiscal" class="img-fluid rounded border border-secondary compra-detalle__archivo">
                                </a>
                            <?php else: ?>
                                <object data="<?= $urlConstancia ?>" type="application/pdf" class="w-100 rounded border border-secondary mb-2 compra-detalle__pdf">
                                    <a href="<?= $urlConstancia ?>" target="_blank" rel="noopener">Ver constancia (PDF)</a>
                                </object>
                                <a href="<?= $urlConstancia ?>" target="_blank" rel="noopener" class="d-block small mb-3 text-info">
                                    <i class="fa-solid fa-up-right-from-square me-1"></i>Abrir PDF en otra pestaña
                                </a>
                            <?php endif; ?>
                            <small class="text-white-50 d-block mb-2">¿Necesitas actualizarla? Puedes reemplazarla:</small>
                        <?php else: ?>
                            <p class="small text-white-50">Sube tu constancia para poder emitir tu factura (PDF o imagen, máx. 5 MB).</p>
                        <?php endif; ?>

                        <form action="<?= base_url('compras/productos/' . $idOrden . '/constancia') ?>" method="post" enctype="multipart/form-data" class="js-subir-archivo" data-max="5242880" data-ext="pdf,jpg,jpeg,png">
                            <?= csrf_field() ?>
                            <input type="file" class="form-control mb-2" name="archivo" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/*" required>
                            <button class="btn btn-primary w-100" type="submit">
                                <i class="fa-solid fa-upload me-1"></i> <?= empty($orden['constancia']) ? 'Cargar' : 'Reemplazar' ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?= view('cliente/pedido/_direccion_envio', ['direccion' => $direccion]) ?>

            <?= view('cliente/pedido/_direccion_fiscal', ['facturacion' => $facturacion]) ?>
        </div>

        <!-- Placas del pedido -->
        <?php foreach ($productos as $producto): ?>
        <?php
        $idOrdenProducto = (int) $producto['id_orden_producto'];
        $idCategoria = (int) ($producto['id_categoria'] ?? 0);
        $idPosicion = (int) $producto['id_posicion'];
        $idColor = (int) $producto['id_color'];
        $esAccesorio = $idCategoria === 5;

        $lineas = [];
        for ($n = 1; $n <= 3; $n++) {
            $texto = trim((string) ($producto['texto_linea' . $n] ?? ''));
            if ($texto === '') {
                continue;
            }
            $lineas[$n] = [
                'texto' => $texto,
                'clase' => 'ff-tipo-' . (int) $producto['fuente_linea' . $n]
                    . ' posicion-' . $idPosicion
                    . ' personaliza-' . (int) $producto['caracteres_linea' . $n]
                    . ' letra-color-' . $idColor
                    . ' linea-' . $n,
            ];
        }

        $terminado = (int) $producto['id_terminado'];
        $idSubcategoria = (int) ($producto['id_subcategoria'] ?? 0);
        // Charola SC3: imagen propia del producto y opaca, va detrás de la imagen del cliente.
        $acabadoDetras = $terminado === 2 && $idSubcategoria === 3;
        if ($terminado === 1) {
            $imgAcabado = 'acabado/' . $idCategoria . '/acabado-' . $idColor . '.png';
        } elseif ($acabadoDetras) {
            $imgAcabado = 'acabado/' . $idCategoria . '/acabado-ch-' . (int) $producto['id_producto'] . '.png';
        } elseif ($terminado === 2) {
            $imgAcabado = 'acabado/' . $idCategoria . '/acabado-ch.png';
        } else {
            $imgAcabado = 'acabado/' . $idCategoria . '/acabado-pl.png';
        }

        $ratingActual = (int) ($producto['rating'] ?? 0);
        ?>
        <hr class="border-secondary my-5">

        <div class="row g-4 align-items-center">
            <div class="col-md-7 col-lg-6">
                <?php if ($esAccesorio): ?>
                    <img src="<?= esc($producto['foto']) ?>" alt="<?= esc($producto['nom_producto']) ?>" class="img-fluid">
                <?php else: ?>
                    <div class="categoria-<?= $idCategoria ?> compra-detalle__placa" id="placa">
                        <?php foreach ($lineas as $linea): ?>
                            <div style="text-transform: uppercase;" class="<?= esc($linea['clase']) ?>"><?= esc($linea['texto']) ?></div>
                        <?php endforeach; ?>
                        <div class="imgs-zoom-area" style="position: relative; top:0; left:0; width:100%;">
                            <img class="placa--img" src="<?= esc($producto['foto']) ?>" alt="<?= esc($producto['nom_producto']) ?>" style="position: relative; top:0; left:0; width:100%;">
                            <?php if ($acabadoDetras): ?>
                                <img src="<?= base_url($imgAcabado) ?>" alt="" style="position: absolute; top:0; left:0; width:100%; height:100%;">
                            <?php endif; ?>
                            <?php if (!empty($producto['imagen_url'])): ?>
                                <img class="placa-especial-fondo" src="<?= esc($producto['imagen_url']) ?>" alt="Diseño de la placa especial">
                                <div class="placa-especial-barrenos"><span></span><span></span><span></span><span></span></div>
                            <?php endif; ?>
                            <?php if (!$acabadoDetras): ?>
                                <img src="<?= base_url($imgAcabado) ?>" alt="" style="position: absolute; top:0; left:0; width:100%; height:100%;">
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Reseña -->
            <div class="col-md-5 col-lg-6">
                <div class="card bg-dark text-white border-secondary">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3"><i class="fa-solid fa-star text-primary me-2"></i><?= $ratingActual > 0 ? 'Tu reseña' : 'Agregar reseña' ?></h5>
                        <form action="<?= base_url('compras/productos/' . $idOrden . '/resena') ?>" method="post" class="js-resena">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_orden_producto" value="<?= $idOrdenProducto ?>">
                            <input type="hidden" name="rating" value="<?= $ratingActual ?: '' ?>">

                            <div class="rating-estrellas mb-3" role="radiogroup" aria-label="Calificación">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <button type="button" class="rating-estrellas__item<?= $i <= $ratingActual ? ' activa' : '' ?>" data-valor="<?= $i ?>" aria-label="<?= $i ?> estrella<?= $i > 1 ? 's' : '' ?>">
                                        <i class="fa-solid fa-star"></i>
                                    </button>
                                <?php endfor; ?>
                            </div>

                            <textarea name="resena" class="form-control mb-2" rows="4" maxlength="255" placeholder="Cuéntanos qué te pareció tu placa (opcional)"><?= esc($producto['descripcion'] ?? '') ?></textarea>
                            <button class="btn btn-primary w-100" type="submit"><?= $ratingActual > 0 ? 'Actualizar reseña' : 'Enviar reseña' ?></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Desglose del producto -->
        <div class="table-responsive mt-4">
            <table class="table table-dark align-middle mb-0 tabla-productos-pedido">
                <thead>
                    <tr class="text-white-50 small">
                        <th>Producto</th>
                        <th class="text-center">Precio</th>
                        <th class="text-center">Cantidad</th>
                        <th class="text-center">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?= view('cliente/pedido/_producto_fila', ['producto' => $producto]) ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>

        <!-- Totales del pedido -->
        <hr class="border-secondary my-5">
        <div class="row justify-content-end">
            <div class="col-md-6 col-lg-4">
                <table class="table table-dark mb-0">
                    <tr><td class="text-white-50">Subtotal</td><td class="text-end">$<?= number_format((float) $orden['subtotal'], 2) ?></td></tr>
                    <tr><td class="text-white-50">IVA</td><td class="text-end">$<?= number_format((float) $orden['iva'], 2) ?></td></tr>
                    <?php if ((float) $orden['envio'] > 0): ?>
                        <tr><td class="text-white-50">Envío</td><td class="text-end">$<?= number_format((float) $orden['envio'], 2) ?></td></tr>
                    <?php endif; ?>
                    <tr><td class="fw-bold">Total</td><td class="text-end fw-bold"><?= $porCotizar ? '<span class="especial-precio">Por cotizar</span>' : '$' . number_format((float) $orden['total'], 2) . ' MXN' ?></td></tr>
                </table>
            </div>
        </div>

        <div class="mt-4">
            <a href="<?= base_url('mis-compras') ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left me-1"></i> Regresar a Mis Compras</a>
        </div>
    </div>
</main>

<style>
    .compra-detalle__archivo { max-height: 320px; object-fit: contain; background: #111; }
    .compra-detalle__pdf { height: 320px; background: #fff; }
    .compra-detalle__placa { margin: 0 auto; max-width: 560px; }
    .compra-detalle__thumb { width: 90px; height: auto; background: #fff; }
    .compra-detalle__color { display: inline-block; width: 22px; height: 22px; border-radius: 50%; border: 1px solid #fff; }
    .compra-detalle__posicion { max-width: 120px; margin-top: 4px; }
    .rating-estrellas { display: flex; gap: .35rem; }
    .rating-estrellas__item { background: none; border: 0; padding: 0; font-size: 1.8rem; color: #555; cursor: pointer; transition: color .15s, transform .15s; }
    .rating-estrellas__item.activa, .rating-estrellas__item.hover { color: #f5b301; }
    .rating-estrellas__item:hover { transform: scale(1.1); }
</style>

<script src="<?= base_url('js/cliente/compraProductos.js') ?>"></script>
