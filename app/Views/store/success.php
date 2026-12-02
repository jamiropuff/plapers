<!-- cart page area start here -->
<section class="discount-area bg-image pt-130 pb-130" data-background="<?= base_url() ?>/assets/images/bg/discount-bg.jpg">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="discount__item">
                    <div class="section-header text-center">
<?php $estado = $estado ?? 'pagado'; ?>
                        <div class="section-title-icon wow fadeInUp" data-wow-delay=".1s">
                            <h2><?= $estado === 'pagado' ? '¡Gracias!' : ($estado === 'pendiente' ? 'Pago en revisión' : 'Pago no confirmado') ?></h2>
                        </div>
                        <p class="mt-30 wow fadeInUp mb-55 fs-08" data-wow-delay=".2s">
                            <?php if ($estado === 'pagado'): ?>
                                Recibimos tu pago<?= !empty($idOrden) ? ' del pedido #' . (int) $idOrden : '' ?>. Te enviamos un correo de confirmación.
                            <?php else: ?>
                                <?= !empty($idOrden) ? 'Pedido #' . (int) $idOrden . '. ' : '' ?><?= esc($mensaje ?? '') ?>
                            <?php endif; ?>
                        </p>
                        <a class="btn-one wow fadeInUp me-0 me-sm-4" style="margin: 0 auto !important;" data-wow-delay=".3s" href="<?= base_url('mis-compras') ?>"><span>Ver mis ordenes</span></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if (in_array($estado, ['pagado', 'pendiente'], true)): ?>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        // La compra terminó: limpiar el carrito y las opciones del checkout.
        localStorage.removeItem('Carrito');
        localStorage.removeItem('checkoutPaso2Draft');
        sessionStorage.removeItem('checkoutPaso2Draft');

        if (typeof actualizarContadorCarrito === 'function') actualizarContadorCarrito();
    });
</script>
<?php endif; ?>
