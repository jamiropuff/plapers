<?php
/**
 * Aviso "Agregado a tu carrito" y función agregarAccesorio() para las páginas de accesorios.
 * Usa agregarProductoCarrito() de public/js/placas/carrito.js (se carga en el footer).
 * Los accesorios no llevan personalización: se acumulan por id de producto.
 */
?>
<dialog id="modalCarritoAgregado" class="plap-cart-dialog" aria-labelledby="modalCarritoTitulo" aria-describedby="modalCarritoDescripcion">
    <div class="plap-cart-dialog__content">
        <button type="button" class="plap-cart-dialog__close" onclick="cerrarModalCarritoAgregado()" aria-label="Cerrar aviso">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
        <div class="plap-cart-dialog__check" aria-hidden="true">
            <i class="fa-solid fa-check"></i>
        </div>
        <p class="plap-cart-dialog__eyebrow">AGREGADO A TU CARRITO</p>
        <h2 id="modalCarritoTitulo">¡Accesorio agregado!</h2>
        <p id="modalCarritoDescripcion" class="plap-cart-dialog__description">Puedes revisar tu pedido o seguir comprando.</p>
        <div class="plap-cart-dialog__product">
            <img id="productoAgregadoImagen" src="" alt="" hidden>
            <div>
                <strong id="productoAgregadoNombre"></strong>
                <span id="productoAgregadoCantidad"></span>
            </div>
        </div>
        <div class="plap-cart-dialog__actions">
            <a class="plap-cart-dialog__primary" href="<?= base_url('carrito') ?>">
                <i class="fa-regular fa-cart-shopping" aria-hidden="true"></i> Ir al carrito
            </a>
            <button type="button" class="plap-cart-dialog__secondary" onclick="cerrarModalCarritoAgregado()">Seguir comprando</button>
        </div>
    </div>
</dialog>

<script>
    var cierreModalCarritoTimer = null;

    /** datos: {id_producto, nom_producto, descripcion, precio_unitario, id_categoria, id_subcategoria, foto} */
    function agregarAccesorio(datos, cantidad) {
        var unidades = parseInt(cantidad, 10);
        if (!Number.isInteger(unidades) || unidades < 1) {
            Swal.fire({ icon: 'warning', title: 'Cantidad no válida', text: 'La cantidad debe ser al menos 1.', confirmButtonColor: '#ef393e' });
            return;
        }

        var precio = Number(datos.precio_unitario) || 0;
        var producto = {
            id_producto: datos.id_producto,
            nom_producto: datos.nom_producto,
            descripcion: datos.descripcion || '',
            cantidad: unidades,
            precio_unitario: precio.toString(),
            precio: precio * unidades,
            nom_categoria: 'Accesorios',
            id_categoria: String(datos.id_categoria),
            id_subcategoria: datos.id_subcategoria,
            personalizacion: null,
            foto: datos.foto || ''
        };

        try {
            agregarProductoCarrito(producto, unidades);
        } catch (error) {
            Swal.fire({ icon: 'error', title: 'No se pudo agregar', text: error.message, confirmButtonColor: '#ef393e' });
            return;
        }
        mostrarModalCarritoAgregado(producto, unidades);
    }

    function mostrarModalCarritoAgregado(producto, cantidad) {
        var modal = document.getElementById('modalCarritoAgregado');
        var imagen = document.getElementById('productoAgregadoImagen');
        if (!modal || typeof modal.showModal !== 'function') return;

        document.getElementById('productoAgregadoNombre').textContent = producto.nom_producto;
        document.getElementById('productoAgregadoCantidad').textContent = cantidad + (cantidad === 1 ? ' pieza agregada' : ' piezas agregadas');
        if (producto.foto) {
            imagen.src = producto.foto;
            imagen.hidden = false;
        } else {
            imagen.removeAttribute('src');
            imagen.hidden = true;
        }

        window.clearTimeout(cierreModalCarritoTimer);
        if (!modal.open) modal.showModal();
        window.requestAnimationFrame(function () {
            modal.classList.add('is-visible');
        });
    }

    function cerrarModalCarritoAgregado() {
        var modal = document.getElementById('modalCarritoAgregado');
        if (!modal || !modal.open) return;

        modal.classList.remove('is-visible');
        window.clearTimeout(cierreModalCarritoTimer);
        cierreModalCarritoTimer = window.setTimeout(function () {
            if (modal.open) modal.close();
        }, 180);
    }
</script>
