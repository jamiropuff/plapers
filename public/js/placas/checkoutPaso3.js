/* =========================================================
   CHECKOUT PLAPERS - PASO 3
   Reutiliza funciones de visualizarCarrito.js sin modificarlo.
   ========================================================= */

(function () {
    'use strict';

    const URL_PROCESAR_COMPRA = `${BASE_URL.replace(/\/$/, '')}/carrito/procesar-compra`;

    // El carrito, sus precios (servidor) y las vistas previas los pinta
    // visualizarCarrito.js. Aquí solo se configura el botón de compra.
    // El tipo de envío y el método de pago vienen de la sesión (window.checkoutPaso3).
    function inicializarPaso3() {
        const boton = document.getElementById('btnProcesarCompra');
        boton?.addEventListener('click', procesarCompra);
    }

    async function procesarCompra() {
        const boton = document.getElementById('btnProcesarCompra');
        const config = window.checkoutPaso3 || {};
        const productos = typeof cargarCarrito === 'function' ? cargarCarrito() : [];

        if (!productos.length) {
            await Swal.fire('Carrito vacío', 'Agrega productos antes de continuar.', 'warning');
            return;
        }

        if (![1, 2].includes(Number(config.idTipoEnvio)) || ![1, 2].includes(Number(config.idTipoPago))) {
            await Swal.fire('Faltan datos de tu compra', 'Selecciona tu Tipo de envío y tu Método de pago en el carrito.', 'warning');
            window.location.href = `${BASE_URL.replace(/\/$/, '')}/carrito`;
            return;
        }
        if (!document.getElementById('autorizacion_compra')?.checked) {
            await Swal.fire('Confirma tu pedido', 'Debes aceptar la autorización antes de continuar.', 'warning');
            return;
        }

        if (boton) boton.disabled = true;

        try {
            const formData = new FormData();
            // Envío, pago, domicilios y factura los toma el servidor de la sesión.
            formData.set('productos', JSON.stringify(productos));
            formData.set('notas_adicionales', document.getElementById('notas_adicionales')?.value || '');
            formData.set('autorizacion_compra', '1');

            const headers = { 'X-Requested-With': 'XMLHttpRequest' };
            if (config.csrfName && config.csrfHash) headers['X-CSRF-TOKEN'] = config.csrfHash;

            const response = await fetch(URL_PROCESAR_COMPRA, {
                method: 'POST',
                body: formData,
                headers,
                credentials: 'same-origin'
            });

            const contentType = response.headers.get('content-type') || '';
            const result = contentType.includes('application/json')
                ? await response.json()
                : { Msg: await response.text() };

            if (!response.ok || result.Code === 0 || result.Code === '0' || result.Code === 400) {
                throw new Error(result.Msg || 'No fue posible procesar la compra.');
            }

            // El controlador compartido aún debe implementar la respuesta de éxito
            // y el flujo de pago antes de limpiar el carrito o redirigir.
            if (result.Code === undefined && result.success !== true) {
                throw new Error(result.Msg || 'El servidor no confirmó el registro de la orden.');
            }


            // ==========================================
            // PAGO PAYPAL
            // ==========================================

            if (Number(result.tipo_pago) === 1) {

                if (!result.paypal || !result.paypal.approve_url) {
                    throw new Error('No fue posible iniciar el pago con PayPal.');
                }

                // No limpiar el carrito todavía: el cobro se confirma al regresar de PayPal.
                // Las placas especiales ya quedaron registradas en su propia orden.
                if (result.orden_especial) {
                    const restantes = JSON.parse(localStorage.getItem('Carrito') || '[]')
                        .filter(item => !item.imagen_personalizada);
                    localStorage.setItem('Carrito', JSON.stringify(restantes));
                }

                window.location.href = result.paypal.approve_url;
                return;
            }

            // ==========================================
            // DEPÓSITO BANCARIO
            // ==========================================

            if (result.redirect) {
                window.location.href = result.redirect;
                return;
            }


            let titulo = '¡Compra realizada!';
            let mensaje = result.Msg || 'Tu pedido se registró correctamente.';

            if (result.solo_especiales) {
                titulo = '¡Solicitud enviada!';
                mensaje = `Recibimos tu diseño (pedido #${result.orden_especial}). Te enviaremos por correo el costo de tus placas especiales; también lo verás en Mis Compras.`;
            } else if (result.orden_especial) {
                mensaje = `Tu pedido #${result.Id} se registró y te enviamos los datos bancarios por correo. ` +
                    `Tus placas especiales quedaron en el pedido #${result.orden_especial}; te enviaremos su costo por correo.`;
            }

            await Swal.fire({
                title: titulo,
                text: mensaje,
                icon: 'success',
                confirmButtonText: 'Ver mis compras',
                allowOutsideClick: false,
                allowEscapeKey: false
            });

            // Limpiar información del carrito y checkout
            localStorage.removeItem('Carrito');
            localStorage.removeItem('checkoutPaso2Draft');

            // Limpiar también el borrador de sesión, si existe
            sessionStorage.removeItem('checkoutPaso2Draft');

            // Redireccionar al historial de compras
            window.location.href = result.redirect || `${BASE_URL.replace(/\/$/, '')}/mis-compras`;


        } catch (error) {
            console.error('Error al procesar compra:', error);
            await Swal.fire('No se pudo procesar', error.message || 'Ocurrió un error inesperado.', 'error');
        } finally {
            if (boton) boton.disabled = false;
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', inicializarPaso3, { once: true });
    } else {
        inicializarPaso3();
    }
})();
