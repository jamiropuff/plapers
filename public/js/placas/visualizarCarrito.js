/* =========================================================
   CARRITO PLAPERS - JAVASCRIPT PURO
   ========================================================= */

function escapar(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[c]);
}


/* =========================================================
   PRECIOS DEL CARRITO
   Los precios se calculan en el servidor (POST /carrito/cotizar) con la
   misma regla con la que se cobra la orden:
   - Tipo 1: precio_unitario del producto.
   - Tipo 2: precio_final del rango de plap_cat_descuentos según el total
     de placas del carrito (si no hay rango, precio_unitario).
   ========================================================= */

let ultimaCotizacion = null;

/* ---------- Placas especiales (precio por cotizar) ---------- */
function esEspecial(producto) {
    return !!(producto && producto.imagen_personalizada);
}

function productosNormales(productos = cargarCarrito()) {
    return productos.filter(producto => !esEspecial(producto));
}

function hayEspeciales(productos = cargarCarrito()) {
    return productos.some(esEspecial);
}

function soloEspeciales(productos = cargarCarrito()) {
    return productos.length > 0 && productos.every(esEspecial);
}

/** Cantidad de placas especiales (cuentan para los paquetes de envío). */
function cantidadEspeciales(productos = cargarCarrito()) {
    return productos
        .filter(esEspecial)
        .reduce((suma, producto) => suma + Math.max(0, parseInt(producto.cantidad, 10) || 0), 0);
}

/** Aviso de precio por cotizar y método de pago forzado a depósito. */
function actualizarAvisoEspeciales() {
    const productos = cargarCarrito();
    const lista = document.getElementById('carrito-desktop');
    let aviso = document.getElementById('avisoEspeciales');

    if (!hayEspeciales(productos)) {
        aviso?.remove();
    } else if (lista) {
        if (!aviso) {
            aviso = document.createElement('div');
            aviso.id = 'avisoEspeciales';
            aviso.className = 'alert alert-warning my-3';
            lista.parentNode.insertBefore(aviso, lista);
        }

        aviso.innerHTML = soloEspeciales(productos)
            ? '<strong>Placas especiales:</strong> el precio se cotiza después de revisar tu diseño. ' +
              'Enviaremos tu solicitud y te mandaremos el costo por correo; también lo verás en Mis Compras. ' +
              'El pago será por depósito bancario.'
            : '<strong>Placas especiales:</strong> el total a pagar corresponde solo a las placas normales. ' +
              'El costo de las placas especiales se te enviará por correo y lo verás en Mis Compras ' +
              'una vez que nuestro personal lo asigne (pago por depósito bancario).';
    }

    const botonProcesar = document.getElementById('btnProcesarCompra');
    if (botonProcesar && !botonProcesar.disabled) {
        botonProcesar.textContent = soloEspeciales(productos) ? 'Enviar solicitud' : 'Procesar compra';
    }

    // Carrito solo con especiales: no hay cobro en línea.
    const paypal = document.querySelector('input[name="metodo_pago"][value="PAYPAL"]');
    const deposito = document.querySelector('input[name="metodo_pago"][value="DEPOSITO"]');

    if (paypal && deposito) {
        const bloquear = soloEspeciales(productos);
        paypal.disabled = bloquear;
        if (bloquear && !deposito.checked) {
            deposito.checked = true;
            deposito.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }
}

// ¿Estamos en el paso 3 (verificación de la orden)?
function esPaso3() {
    return typeof window.checkoutPaso3 === 'object' && window.checkoutPaso3 !== null;
}

// Tipo de envío para cotizar: 1 domicilio, 2 oficina, 0 sin definir.
function tipoEnvioCotizacion() {
    if (esPaso3()) {
        return Number(window.checkoutPaso3.idTipoEnvio) || 0;
    }

    const radio = document.querySelector('input[name="tipo_envio"]:checked');
    if (!radio) return 0;
    return radio.value === 'true' ? 1 : 2;
}

// Consultar precios y totales al servidor y actualizarlos en el carrito.
async function aplicarPreciosCarrito() {
    const todos = cargarCarrito();
    // Las placas especiales no se cotizan aquí (precio por cotizar).
    const productos = productosNormales(todos);

    if (!productos.length) {
        ultimaCotizacion = null;
        return true;
    }

    try {
        const formData = new FormData();
        formData.set('productos', JSON.stringify(productos.map(producto => ({
            id_producto: producto.id_producto,
            cantidad: producto.cantidad
        }))));
        formData.set('id_tipo_envio', String(tipoEnvioCotizacion()));
        formData.set('placas_especiales', String(cantidadEspeciales(todos)));

        const respuesta = await fetch(`${BASE_URL.replace(/\/$/, '')}/carrito/cotizar`, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.precios) {
            throw new Error(resultado.Msg || `Error HTTP ${respuesta.status}`);
        }

        // Actualizar el precio de cada partida con el del servidor.
        const actuales = cargarCarrito();
        let indiceNormal = 0;

        actuales.forEach(producto => {
            if (esEspecial(producto)) {
                producto.precio_unitario = 0;
                producto.precio = 0;
                return;
            }

            const precio = resultado.precios[indiceNormal++];
            if (!precio) return;

            producto.precio_unitario = Number(precio.precio_unitario);
            producto.precio = Number(precio.importe);
        });

        localStorage.setItem(CLAVE_CARRITO, JSON.stringify(actuales));

        ultimaCotizacion = resultado.totales;
        return true;

    } catch (error) {
        console.error('Error al cotizar el carrito:', error);
        ultimaCotizacion = null;
        return false;
    }
}

// Alias por compatibilidad con código existente.
async function cargarCatalogoDescuentos() {
    return aplicarPreciosCarrito();
}


function renderizarCarrito() {
    const productos = cargarCarrito();

    const escritorio = document.getElementById('carrito-desktop');
    const movil = document.getElementById('carrito-mobile');

    if (!escritorio || !movil) return;

    const moneda = new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN'
    });

    function generarProducto(producto, indice, esMovil = false) {
        const cantidad = Math.max(1, parseInt(producto.cantidad, 10) || 1);
        const precio = Math.max(0, Number(producto.precio_unitario) || 0);
        const total = precio * cantidad;
        const p = producto.personalizacion || {};

        const esUltimo = indice === productos.length - 1;
        const claseBordeInferior = esUltimo ? '' : 'bor-bottom';

        const lineas = [1, 2, 3]
            .filter(n => p['linea' + n]?.texto)
            .map(n => `<div>Línea ${n}: ${escapar(p['linea' + n].texto)}</div>`)
            .join('');

        const especial = esEspecial(producto);
        const textoPrecio = especial
            ? '<span class="especial-precio">Por cotizar</span>'
            : `<strong>${moneda.format(precio)}</strong>`;
        const textoTotal = especial
            ? '<span class="especial-precio">Por cotizar</span>'
            : `<strong>${moneda.format(total)}</strong>`;

        const fotoLista = especial ? (producto.imagen_url || producto.foto) : producto.foto;
        const imagen = fotoLista
            ? `<img src="${escapar(fotoLista)}"
                    alt="${escapar(producto.nom_producto)}"
                    style="width:85px;height:auto;object-fit:contain">`
            : '';



        // Los accesorios no llevan personalización: sin color, distribución ni acabado.
        const opcionesPlaca = producto.personalizacion ? `
                <div>Color: <div class="selector-color--item selector-color-${escapar(p.color ?? '')}" style="min-width:25px; min-height: 25px; vertical-align: middle;"></div></div>
                <div>Distribución: <img class="" src="${BASE_URL}/img/posiciones/p${escapar(p.posicion ?? '')}.png" style="width: 50px; border: 1px solid #ffffff; border-radius: 5px;"></div>
                <div>Acabado: ${escapar(p.acabado ?? '')}</div>` : '';

        const detalles = `
            <div>
                <h4>${escapar(producto.nom_producto)}</h4>
                <div class="text-white">${escapar(producto.nom_categoria)}</div>
                ${lineas}
                ${opcionesPlaca}
            </div>`;

        if (esMovil) {
            return `
                <div class="product p-4 bor-top ${claseBordeInferior}"
                     data-indice="${indice}">
                    <div class="product-details d-flex align-items-center gap-3">
                        ${imagen}${detalles}
                    </div>
                    <div class="mt-3">
                        Precio: ${textoPrecio}
                    </div>
                    <div class="mt-2">
                        Cantidad: ${cantidad}
                    </div>
                    <div class="mt-2">
                        Total: ${textoTotal}
                    </div>
                    ${esPaso3() ? '' : `<button type="button" class="remove-product mt-2 text-danger"
                            data-indice="${indice}">Eliminar ×</button>`}
                </div>`;
        }

        return `
            <div class="product p-4 bor-top ${claseBordeInferior} d-flex
                        justify-content-between align-items-center"
                 data-indice="${indice}">
                <div class="product-details d-flex align-items-center gap-3"
                     style="width:40%">
                    ${imagen}${detalles}
                </div>
                <div class="product-price text-center" style="width:15%">
                    ${textoPrecio}
                </div>
                <div class="product-quantity text-center" style="width:15%">
                    ${cantidad}
                </div>
                <div class="product-line-price text-center" style="width:15%">
                    ${textoTotal}
                </div>
                <div class="product-removal text-center" style="width:10%">
                    ${esPaso3() ? '' : `<button type="button" class="remove-product"
                            data-indice="${indice}" aria-label="Eliminar">
                        <i class="fa-solid fa-x heading-color"></i>
                    </button>`}
                </div>
            </div>`;
    }

    const vacio = `
        <div class="p-4 text-center">
            Tu carrito está vacío.
            <a href="${BASE_URL.replace(/\/$/, '')}/placas/tienda">Seguir comprando</a>
        </div>`;

    escritorio.innerHTML = productos.length
        ? productos.map((p, i) => generarProducto(p, i)).join('')
        : vacio;

    movil.innerHTML = productos.length
        ? productos.map((p, i) => generarProducto(p, i, true)).join('')
        : vacio;

    actualizarContadorCarrito();
    renderizarPlacasCarrito();
    actualizarAvisoEspeciales();
}

/**
 * Actualiza los detalles de pago del paso 1.
 * Los importes definitivos deberán calcularse en el backend.
 */

function actualizarResumenPago() {

    // Paso 1: valor del radio. Paso 3: valor guardado en la sesión del servidor.
    const quiereEnvio = tipoEnvioCotizacion() === 1;

    // Solo las placas normales se cobran; las especiales se cotizan después.
    const productos = productosNormales();
    const totales = calcularTotales(productos);

    const moneda = new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN'
    });

    // Las especiales no se cobran aquí, pero sí cuentan para los paquetes de envío.
    const cantidadProductos = totales.totalProductos + cantidadEspeciales();

    // El precio de los productos ya incluye IVA.
    const totalProductosConIVA = totales.totalCompra;

    // Separar subtotal e IVA de los productos.
    const subtotal = totalProductosConIVA / 1.16;
    const iva = totalProductosConIVA - subtotal;

    // Envío: $192 por cada bloque de hasta 20 placas.
    const PLACAS_POR_ENVIO = 20;
    const PRECIO_POR_ENVIO = 192;

    const numeroEnvios = quiereEnvio
        ? Math.ceil(cantidadProductos / PLACAS_POR_ENVIO)
        : 0;

    const precioEnvio = numeroEnvios * PRECIO_POR_ENVIO;

    // El envío no genera IVA.
    const totalPagar = totalProductosConIVA + precioEnvio;

    // Cantidad de productos y explicación de envíos.
    const elementoCantidad = document.getElementById('tcantidad');

    if (elementoCantidad) {
        elementoCantidad.childNodes[0].textContent =
            `${cantidadProductos} `;

        const explicacion = document.getElementById('texplicacion');
        const trEnvio = document.getElementById('trEnvio');

        if (explicacion) {
            explicacion.textContent = quiereEnvio
                ? `(${numeroEnvios} ${numeroEnvios === 1 ? 'envío' : 'envíos'})`
                : '';

            explicacion.classList.toggle('d-none', !quiereEnvio);
        }

        trEnvio?.classList.toggle('d-none', !quiereEnvio);
    }

    // Importes.
    const elementoSubtotal = document.getElementById('tsubtotal');
    const elementoEnvio = document.getElementById('tenvio');
    const elementoIVA = document.getElementById('tiva');
    const elementoTotal = document.getElementById('ttotal');
    
    if (elementoSubtotal) {
        elementoSubtotal.textContent = moneda.format(subtotal);
    }

    if (elementoEnvio) {
        elementoEnvio.textContent = moneda.format(precioEnvio);
    }

    if (elementoIVA) {
        elementoIVA.textContent = moneda.format(iva);
    }

    if (elementoTotal) {
        elementoTotal.textContent = moneda.format(totalPagar);
    }

    return {
        cantidadProductos,
        subtotal,
        precioEnvio,
        iva,
        totalPagar,
        numeroEnvios
    };
}


function generarVistaPlaca(producto) {
    const p = producto.personalizacion || {};

    const idProducto = producto.id_producto;
    const idCategoria = producto.id_categoria || 1;
    const idSubcategoria = producto.id_subcategoria || 0;
    const acabado = Number(p.acabado ?? 1);
    const color = p.color ?? 1;

    // La fotografía guardada en el carrito ya corresponde
    // al acabado seleccionado en detail.php.
    const foto = producto.foto || '';

    function generarLinea(numero) {
        const linea = p['linea' + numero] || {};
        const texto = linea.texto || '';
        const caracteres = Number(linea.caracteres ?? 0);

        if (numero > 1 && (!texto || caracteres <= 0)) {
            return '';
        }

        const clase = linea.clase ||
            `linea-${numero}`;

        const visibilidad = numero === 1
            ? ''
            : 'display:block;';

        return `
            <div class="${escapar(clase)}"
                 style="text-transform:uppercase;${visibilidad}">
                ${escapar(texto)}
            </div>
        `;
    }

    // Mismas reglas de acabados que detail.php.
    let imagenAcabado = '';

    if (acabado === 1) {
        // Tipo cordón
        imagenAcabado = `
            <img
                class="placa--img placa-overlay"
                src="${BASE_URL}/acabado/${encodeURIComponent(idCategoria)}/acabado-${encodeURIComponent(color)}.png"
                alt=""
            >
        `;
    } else if (acabado === 2 && Number(idSubcategoria) === 3) {
        // Tipo charola para subcategoría 3
        imagenAcabado = `
            <img
                class="placa--img placa-overlay"
                src="${BASE_URL}/acabado/${encodeURIComponent(idCategoria)}/acabado-ch-${encodeURIComponent(idProducto)}.png"
                alt=""
            >
        `;
    } else if (
        acabado === 2 &&
        [4, 5].includes(Number(idSubcategoria))
    ) {
        // Tipo charola para subcategorías 4 y 5
        imagenAcabado = `
            <img
                class="placa--img placa-overlay"
                src="${BASE_URL}/acabado/${encodeURIComponent(idCategoria)}/acabado-ch.png"
                alt=""
            >
        `;
    } else {
        // Tipo plano
        imagenAcabado = `
            <img
                class="placa--img placa-overlay"
                src="${BASE_URL}/acabado/${encodeURIComponent(idCategoria)}/acabado-pl.png"
                alt=""
            >
        `;
    }

    // Placa especial: placa blanca + imagen del cliente recortada + barrenos.
    const capaEspecial = esEspecial(producto)
        ? `<img class="placa-especial-fondo"
                src="${escapar(producto.imagen_url || '')}" alt="" loading="lazy">
           <div class="placa-especial-barrenos"><span></span><span></span><span></span><span></span></div>`
        : '';

    // El acabado charola SC3 es opaco: va detrás de la imagen del cliente para no taparla.
    const acabadoDetras = acabado === 2 && Number(idSubcategoria) === 3;

    return `
        <div class="placa-preview categoria-${escapar(idCategoria)}${esEspecial(producto) ? ' placa-preview--especial' : ''}">

            ${generarLinea(1)}
            ${generarLinea(2)}
            ${generarLinea(3)}

            <div class="imgs-zoom-area" style="position:relative">
                <img
                    class="placa--img placa-base"
                    src="${escapar(foto)}"
                    alt="${escapar(producto.nom_producto || 'Placa personalizada')}"
                    loading="lazy"
                >
                ${acabadoDetras ? imagenAcabado : ''}
                ${capaEspecial}

                ${acabadoDetras ? '' : imagenAcabado}
            </div>

        </div>
    `;
}


function renderizarPlacasCarrito() {
    const contenedor = document.getElementById('placas');

    if (!contenedor) return;

    const productos = cargarCarrito();

    contenedor.innerHTML = '';

    productos.forEach((producto, indice) => {
        if (!producto.personalizacion) return;

        const placa = document.createElement('div');
        placa.className = 'mb-4';

        placa.innerHTML = generarVistaPlaca(producto, indice);

        contenedor.appendChild(placa);
    });
}


function validarPaso1() {
    const checkbox = document.getElementById('disclamer');
    const boton = document.getElementById('btn-siguiente-paso');

    if (!checkbox || !boton) return;

    const productos = cargarCarrito();

    const totalProductos = productos.reduce((total, producto) => {
        return total + (parseInt(producto.cantidad, 10) || 0);
    }, 0);

    const tipoEnvio = document.querySelector(
        'input[name="tipo_envio"]:checked'
    );

    const metodoPago = document.querySelector(
        'input[name="metodo_pago"]:checked'
    );

    const valido =
        checkbox.checked &&
        totalProductos > 0 &&
        tipoEnvio !== null &&
        metodoPago !== null;

    boton.disabled = !valido;

    boton.classList.toggle('btn-secondary', !valido);
    boton.classList.toggle('btn-primary', valido);
}


// Mostrar alertas al cambiar las opciones.
document.addEventListener('change', function (event) {
    const esDisclaimer = event.target.matches('#disclamer');

    const esEnvio = event.target.matches(
        'input[name="tipo_envio"]'
    );

    const esPago = event.target.matches(
        'input[name="metodo_pago"]'
    );

    if (!esDisclaimer && !esEnvio && !esPago) return;

    validarPaso1();

    // Solo mostrar la alerta al cambiar el disclaimer.
    if (esDisclaimer && event.target.checked) {
        const pendientes = [];

        if (cargarCarrito().reduce(
            (total, producto) =>
                total + (parseInt(producto.cantidad, 10) || 0),
            0
        ) === 0) {
            pendientes.push('Agregar al menos un producto al carrito.');
        }

        if (!document.querySelector(
            'input[name="tipo_envio"]:checked'
        )) {
            pendientes.push('Seleccionar el tipo de envío.');
        }

        if (!document.querySelector(
            'input[name="metodo_pago"]:checked'
        )) {
            pendientes.push('Seleccionar el método de pago.');
        }

        if (pendientes.length > 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Completa los datos de tu compra',
                html: `
                    <p>Antes de continuar, necesitas:</p>
                    <ul style="text-align:left;">
                        ${pendientes.map(item => `<li>${item}</li>`).join('')}
                    </ul>
                `,
                confirmButtonText: 'Entendido',
                confirmButtonColor: '#ef4938'
            });
        }
    }
});



/* =========================================================
   EVENTOS DEL CARRITO
   ========================================================= */

// Cambiar cantidades desde cualquiera de las dos vistas.
document.addEventListener('change', function (event) {
    if (!event.target.matches('.carrito-cantidad')) return;

    const indice = Number(event.target.dataset.indice);
    const cantidad = Number(event.target.value);

    if (!Number.isInteger(cantidad) || cantidad < 1) {
        renderizarCarrito();
        return;
    }

    try {
        // Dispara "carrito:actualizado", que recalcula precios con el servidor.
        actualizarCantidadCarrito(indice, cantidad);
    } catch (error) {
        console.error('Error al actualizar cantidad:', error);
        renderizarCarrito();
    }
});


// Eliminar una partida.
document.addEventListener('click', function (event) {
    const boton = event.target.closest('.remove-product');
    if (!boton) return;

    // Dispara "carrito:actualizado", que recalcula precios con el servidor.
    removerProductoCarrito(Number(boton.dataset.indice));
});


// Recalcular precios en el servidor y volver a pintar el carrito y el resumen.
let cotizacionEnCurso = Promise.resolve();

function refrescarCarrito() {
    cotizacionEnCurso = cotizacionEnCurso
        .catch(() => {})
        .then(async () => {
            await aplicarPreciosCarrito();
            renderizarCarrito();
            actualizarResumenPago();
            validarPaso1();
        });

    return cotizacionEnCurso;
}


// Inicializar el carrito con los precios del servidor.
async function inicializarCarrito() {
    // Restaurar primero las opciones guardadas (definen si hay envío).
    restaurarBorradorCheckout();

    await refrescarCarrito();
}


// Cargar al entrar o refrescar la página.
if (document.readyState === 'loading') {
    document.addEventListener(
        'DOMContentLoaded',
        inicializarCarrito,
        { once: true }
    );
} else {
    inicializarCarrito();
}


// Actualizar la vista cuando el carrito cambie desde otro componente.
window.addEventListener('carrito:actualizado', function () {
    refrescarCarrito();
});


// Actualizar el resumen cuando cambie el tipo de envío.
document.addEventListener('change', function (event) {
    if (event.target.matches('input[name="tipo_envio"]')) {
        actualizarResumenPago();
        validarPaso1();
    }
});


/***********************************************************/

const CHECKOUT_DRAFT_KEY = 'checkoutPaso2Draft';

function obtenerBorradorCheckout() {
    try {
        return JSON.parse(
            localStorage.getItem(CHECKOUT_DRAFT_KEY)
        ) || {};
    } catch (error) {
        console.error('Error al recuperar el checkout:', error);
        return {};
    }
}

function guardarBorradorCheckout() {
    const tipoEnvio = document.querySelector(
        'input[name="tipo_envio"]:checked'
    );

    const metodoPago = document.querySelector(
        'input[name="metodo_pago"]:checked'
    );

    const disclaimer = document.getElementById('disclamer');

    const borrador = obtenerBorradorCheckout();

    borrador.tipo_envio = tipoEnvio?.value ?? null;
    borrador.metodo_pago = metodoPago?.value ?? null;
    borrador.disclaimer = disclaimer?.checked ?? false;

    localStorage.setItem(
        CHECKOUT_DRAFT_KEY,
        JSON.stringify(borrador)
    );
}

function restaurarBorradorCheckout() {
    const borrador = obtenerBorradorCheckout();

    if (borrador.tipo_envio !== null &&
        borrador.tipo_envio !== undefined) {

        document.querySelectorAll(
            'input[name="tipo_envio"]'
        ).forEach(input => {
            input.checked = input.value === borrador.tipo_envio;
        });
    }

    if (borrador.metodo_pago !== null &&
        borrador.metodo_pago !== undefined) {

        document.querySelectorAll(
            'input[name="metodo_pago"]'
        ).forEach(input => {
            input.checked = input.value === borrador.metodo_pago;
        });
    }

    const disclaimer = document.getElementById('disclamer');

    if (disclaimer &&
        typeof borrador.disclaimer === 'boolean') {
        disclaimer.checked = borrador.disclaimer;
    }

    validarPaso1();
    actualizarResumenPago();
}

// Guardar en la sesión del servidor el tipo de envío y método de pago,
// para que el paso 3 y la orden usen siempre lo que el cliente eligió.
async function sincronizarOpcionesCheckout() {
    const borrador = obtenerBorradorCheckout();

    try {
        const formData = new FormData();
        formData.set('tipo_envio', borrador.tipo_envio ?? '');
        formData.set('metodo_pago', borrador.metodo_pago ?? '');

        await fetch(`${BASE_URL.replace(/\/$/, '')}/carrito/opciones`, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });
    } catch (error) {
        console.error('No se pudieron sincronizar las opciones del checkout:', error);
    }
}

// Guardar cada cambio automáticamente.
document.addEventListener('change', function (event) {
    if (
        event.target.matches('input[name="tipo_envio"]') ||
        event.target.matches('input[name="metodo_pago"]') ||
        event.target.matches('#disclamer')
    ) {
        guardarBorradorCheckout();

        if (!event.target.matches('#disclamer')) {
            sincronizarOpcionesCheckout();
        }
    }
});
