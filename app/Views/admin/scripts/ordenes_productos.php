<?php
/**
 * Panel: productos de la orden. Costo de placas especiales y correo
 * (editable) con el total a pagar.
 */
$idOrdenScript = (int) ($Productos['Orden'][0]['id_orden'] ?? 0);
?>
<script src="<?= base_url() ?>/admin/assets/plugins/sweetalert2/sweetalert2.all.min.js"></script>
<script>
(function () {
    const ID_ORDEN = <?= $idOrdenScript ?>;
    const URL_PRECIO = '<?= base_url('panel/ordenes/especial/precio') ?>';
    const URL_CORREO = '<?= base_url('panel/ordenes/especial/correo') ?>';

    const moneda = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });

    function escapar(valor) {
        return String(valor ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[c]);
    }

    async function pedirJSON(url, opciones = {}) {
        const respuesta = await fetch(url, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            ...opciones
        });
        const datos = await respuesta.json().catch(() => ({ ok: false, msg: 'Respuesta inválida del servidor.' }));
        if (!respuesta.ok || !datos.ok) {
            throw new Error(datos.msg || 'Ocurrió un error, intenta de nuevo.');
        }
        return datos;
    }

    function pintarTotales(t) {
        const set = (id, texto) => { const el = document.getElementById(id); if (el) el.textContent = texto; };
        set('cotSubtotal', moneda.format(t.subtotal));
        set('cotIva', moneda.format(t.iva));
        set('cotEnvio', moneda.format(t.envio));
        set('cotTotal', t.total > 0 ? moneda.format(t.total) + ' MXN' : 'Por cotizar');
        set('cotPendientesNum', t.pendientes);

        document.getElementById('cotPendientes')?.classList.toggle('d-none', t.pendientes === 0);
        document.getElementById('cotCorreo')?.classList.toggle('d-none', t.pendientes > 0);
    }

    /** Modal editable (reutilizable): asunto + mensaje en texto plano. */
    async function abrirModalCorreo(correo) {
        const resultado = await Swal.fire({
            title: 'Correo con el total a pagar',
            width: 720,
            html: `
                <div class="text-start">
                    <div class="small text-muted mb-2">Para: ${escapar(correo.para || '')}</div>
                    <label class="form-label fw-bold" for="correoAsunto">Asunto</label>
                    <input id="correoAsunto" class="form-control mb-3" maxlength="200" value="${escapar(correo.asunto)}">
                    <label class="form-label fw-bold" for="correoMensaje">Mensaje</label>
                    <textarea id="correoMensaje" class="form-control" rows="12" maxlength="5000">${escapar(correo.mensaje)}</textarea>
                    <div class="small text-muted mt-2">
                        Al final del correo se agregan automáticamente el desglose de las placas,
                        el total, el botón para ver el pedido / pagar en línea y los datos bancarios.
                    </div>
                </div>`,
            showCancelButton: true,
            confirmButtonText: 'Enviar correo',
            cancelButtonText: 'Cerrar',
            showLoaderOnConfirm: true,
            allowOutsideClick: () => !Swal.isLoading(),
            preConfirm: async () => {
                const asunto = document.getElementById('correoAsunto').value.trim();
                const mensaje = document.getElementById('correoMensaje').value.trim();

                if (!asunto || !mensaje) {
                    Swal.showValidationMessage('El asunto y el mensaje son obligatorios.');
                    return false;
                }

                const datos = new FormData();
                datos.set('id_orden', ID_ORDEN);
                datos.set('asunto', asunto);
                datos.set('mensaje', mensaje);

                try {
                    return await pedirJSON(URL_CORREO, { method: 'POST', body: datos });
                } catch (error) {
                    Swal.showValidationMessage(error.message);
                    return false;
                }
            }
        });

        if (resultado.isConfirmed && resultado.value) {
            const ultimo = document.getElementById('cotUltimoEnvio');
            if (ultimo) ultimo.textContent = 'Último envío: ' + resultado.value.fecha;
            Swal.fire('Correo enviado', resultado.value.msg, 'success');
        }
    }

    // Guardar costo de una placa especial.
    document.querySelectorAll('.especial-costo').forEach(tarjeta => {
        const boton = tarjeta.querySelector('.especial-guardar');
        const input = tarjeta.querySelector('.especial-precio-input');

        input?.addEventListener('keydown', e => {
            if (e.key === 'Enter') { e.preventDefault(); boton.click(); }
        });

        boton?.addEventListener('click', async () => {
            const precio = parseFloat(input.value);
            if (!(precio > 0)) {
                Swal.fire('Precio no válido', 'Captura un precio mayor a 0.', 'warning');
                return;
            }

            const datos = new FormData();
            datos.set('id_orden', ID_ORDEN);
            datos.set('id_orden_producto', tarjeta.dataset.idOrdenProducto);
            datos.set('precio', precio.toFixed(2));

            const envioManual = document.getElementById('cotEnvioManual');
            if (envioManual) datos.set('envio', envioManual.value || '0');

            boton.disabled = true;
            try {
                const r = await pedirJSON(URL_PRECIO, { method: 'POST', body: datos });

                tarjeta.querySelector('.especial-importe').textContent = moneda.format(r.importe);
                pintarTotales(r.totales);

                if (r.abrir_correo && r.correo) {
                    await abrirModalCorreo(r.correo);
                } else {
                    Swal.fire({ icon: 'success', title: 'Costo guardado', timer: 1400, showConfirmButton: false });
                }
            } catch (error) {
                Swal.fire('No se pudo guardar', error.message, 'error');
            } finally {
                boton.disabled = false;
            }
        });
    });

    // Enviar / reenviar el correo con el total a pagar.
    document.getElementById('btnCorreoCotizacion')?.addEventListener('click', async () => {
        try {
            const r = await pedirJSON(URL_CORREO + '/' + ID_ORDEN);
            await abrirModalCorreo(r.correo);
        } catch (error) {
            Swal.fire('No disponible', error.message, 'warning');
        }
    });
})();
</script>
