<!-- cart page area start here -->
<section class="discount-area bg-image pt-130 pb-130" data-background="<?= base_url() ?>/assets/images/bg/discount-bg.jpg">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="discount__item">
                    <div class="section-header text-center">
                        <div class="section-title-icon wow fadeInUp" data-wow-delay=".1s">
                            <h2>Compra Cancelada</h2>
                        </div>
                        <p class="mt-30 wow fadeInUp mb-55 fs-08" data-wow-delay=".2s">
                            Su compra ha sido cancelada<?= !empty($idOrden) ? ' (pedido #' . (int) $idOrden . ')' : '' ?>.
                            <br>Tus placas siguen en el carrito por si deseas intentarlo de nuevo.
                        </p>
                        <a class="btn-one wow fadeInUp me-0 me-sm-4" style="margin: 0 auto !important;" data-wow-delay=".3s" href="<?= base_url('carrito') ?>"><span>Volver al carrito</span></a>
                        <a class="btn-one wow fadeInUp me-0 me-sm-4 mt-3 mt-sm-0" data-wow-delay=".3s" href="<?= base_url('mis-compras') ?>"><span>Ver mis ordenes</span></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>