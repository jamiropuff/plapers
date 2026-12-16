<script src="<?= base_url() ?>/admin/assets/plugins/sweetalert2/sweetalert2.all.min.js"></script>
<?php use Config\PanelAccesos; ?>
<script>
    const baseUrl = window.location.origin + '/';

    /** Permisos del rol en sesión (Config\PanelAccesos). */
    const PERMISOS = <?= json_encode([
        'ficha_pago'   => PanelAccesos::puede('ficha_pago'),
        'cambiar_pago' => PanelAccesos::puede('cambiar_pago'),
        'cambiar_pedido_historial' => PanelAccesos::puede('cambiar_pedido_historial'),
        'cotizar'      => PanelAccesos::puede('cotizar'),
        'ver_importes' => PanelAccesos::puede('ver_importes'),
    ]) ?>;

    /* ==========================================================
       Compra mixta: la orden especial se muestra como 1349(1348)
       y la normal lleva el aviso "+ especial #1349" (se envían juntas).
    ========================================================== */
    function folioOrden(idOrden, idLigada, idEspecial) {
        let html = Number(idLigada) > 0
            ? `${idOrden}<span class="text-muted" title="Ligada a la orden #${idLigada}: se envían juntas">(${idLigada})</span>`
            : `${idOrden}`;

        if (Number(idEspecial) > 0) {
            html += `<br><a href="/panel/ordenes/productos/${idEspecial}" class="badge bg-dark text-white text-decoration-none mt-1" title="Misma compra: placas especiales en la orden #${idEspecial}. Se envían juntas.">
                        <i class="fa-solid fa-link"></i> + especial #${idEspecial}
                     </a>`;
        }

        return html;
    }

    /* ==========================================================
       Estatus con color (mismos colores que ve el cliente)
    ========================================================== */
    const CLASES_PAGO = {
        1: 'bg-warning text-dark', // Sin pagar
        2: 'bg-success text-white',           // Pagado
        3: 'bg-danger'             // Cancelado
    };
    const CLASES_PEDIDO = {
        1: 'bg-secondary text-white', 5: 'bg-secondary text-white',       // Pendiente
        2: 'bg-primary text-white',   6: 'bg-primary text-white',         // En producción
        3: 'bg-info text-dark', 7: 'bg-info text-dark', // Fabricado
        4: 'bg-dark text-white',                               // Enviado
        8: 'bg-success text-white',   9: 'bg-success text-white'          // Finalizado
    };

    const badgePago = (id, texto) =>
        `<span class="estatus-badge ${CLASES_PAGO[id] || 'bg-secondary'}">${texto ?? ''}</span>`;

    const badgePedido = (id, texto) =>
        `<span class="estatus-badge ${CLASES_PEDIDO[id] || 'bg-secondary'}">${texto ?? ''}</span>`;
    //console.log(baseUrl);

    document.addEventListener('DOMContentLoaded', () => {
        const path = window.location.pathname;

        if (path === '/panel/ordenes/activas') {
            listarRegistro();
        }
        if (path === '/panel/ordenes/finalizadas') {
            listarRegistroFinalizadas();
        }
        if (path === '/panel/ordenes/canceladas') {
            listarRegistroCanceladas();
        }
    });

    const generarOpcionesEstatusPedido = (orden, sessionRol) => {
        let options = '<option value="0">Seleccionar</option>';

        for (const estatus of orden.Cat_Tipo_Envio) {

            // Roles diferentes a producción
            if (sessionRol != 5) {
                if (estatus.id_estatus_pedido != 3 && estatus.id_estatus_pedido != 7) {
                    options += `
                    <option value="${estatus.id_estatus_pedido}">
                        ${estatus.estatus_pedido}
                    </option>
                `;
                }
            }
            // Producción
            else {
                if (estatus.id_estatus_pedido == 3 || estatus.id_estatus_pedido == 7) {
                    options += `
                    <option value="${estatus.id_estatus_pedido}">
                        ${estatus.estatus_pedido}
                    </option>
                `;
                }
            }
        }

        return options;
    }

    const obtenerOrdenes = async () => {
        try {
            const response = await fetch('/panel/ordenes/lista_activas');
            if (!response.ok) {
                throw new Error('Error HTTP: ' + response.status);
            }

            return await response.json();
            // console.log('Clientes:', data);
        } catch (error) {
            console.error('Error:', error);
        }
    }

    /** Estatus actual de cada orden de la tabla activas. */
    const estadoOrdenes = {};
    let tablaActivas = null;

    const listarRegistro = async (cantidad = 50) => {
        // console.log("listarRegistro");

        const sessionRol = <?= $session->Rol ?>;

        let response = await obtenerOrdenes();
        // console.log(response);

        let divTable = document.getElementById("tblRegistros");
        divTable.innerHTML = "";

        let table = document.createElement("table");
        table.id = "tablaRegistros";
        table.setAttribute("class", "table table-bordered table-striped");
        divTable.append(table);

        var contenido = `  
      <thead class="bg-primary text-white">
        <tr>
          <th class="align-middle">#</th>
          <th class="align-middle">ORDEN</th>
          <th class="align-middle">USUARIO</th>
          <th class="align-middle">TIPO DE PAGO</th>
          <th class="align-middle">CONSTANCIA<br>SITUACIÓN<br>FISCAL</th>
          <th class="align-middle">ENVÍO A DOMICILIO</th>
		  <th class="align-middle">ESTATUS DE PAGO</th>
		  <th class="align-middle">ESTATUS PEDIDO</th>
          <th class="align-middle">FECHA PEDIDO</th>
          <th class="align-middle">FECHA ENTREGA PRODUCCIÓN</th>
		  <th class="align-middle">VER PEDIDO</th>
          <th class="align-middle">VER FICHA DE PAGO</th>
          <th class="align-middle">MODIFICAR PAGO</th>
          <th class="align-middle">MODIFICAR PEDIDO</th>
          <th class="align-middle">DESCARGAR EXCEL</th>
        </tr>
      </thead>
	  <tbody class="border border-primary">
      `;

        let i = 1;

        for (const orden of response.data.Ordenes) {

            // Tipo de Envío
            const envio_domicilio = orden.Id_Tipo_Envio == 1 ? 'SI' : 'NO';

            // Fecha de producción
            let fecha_produccion = '';
            let hora_produccion = '';
            if (orden.Fecha_Produccion) {
                [fecha_produccion, hora_produccion] = orden.Fecha_Produccion.split(" ");
            }

            // Comprobante de pago
            let modal = "";
            let comprobante_pago = "";
            let comprobante_pago_thumb = "";
            if (orden.Comprobante && PERMISOS.ver_importes) {
                comprobante_pago = `<img style="width: 50vw" class="img img-fluid" src="${baseUrl}uploads/comprobantes/${orden.Comprobante}"> `;
                comprobante_pago_thumb = `<img style="width: 60px; height: 80px; cursor:pointer" src="${baseUrl}uploads/comprobantes/${orden.Comprobante}" data-bs-toggle="modal" data-bs-target="#comprobanteModal_${orden.Id_Orden}"> `;

                modal = `
                <!-- Modal -->
                <div class="modal fade" id="comprobanteModal_${orden.Id_Orden}" tabindex="-1" aria-labelledby="comprobanteModalLabel_${orden.Id_Orden}" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="comprobanteModalLabel_${orden.Id_Orden}">Comprobante de Pago</h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                ${comprobante_pago}
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                            </div>
                        </div>
                    </div>
                </div>
                `;

            }

            // Constancia de Situación Fiscal desde el Panel del Usuario
            if (orden.Constancia) {
                situacion_fiscal = `<a href="${baseUrl}uploads/constancias/${orden.Constancia}" target="_blank"><i class="fa-solid fa-file-pdf fa-2x"></i></a>`;
            } else {
                situacion_fiscal = "";
            }

            let optionsEstatusPago = '<option value="0">Seleccionar</option>';

            for (const estatus of response.estatusPago) {
                optionsEstatusPago += `
                    <option value="${estatus.id_estatus_pago}">
                        ${estatus.estatus_pago}
                    </option>
                `;
            }

            const opcionesPedido = generarOpcionesEstatusPedido(orden, sessionRol);

            // Placas especiales: indicador de costo pendiente / asignado.
            let indicadorEspecial = '';
            if (Number(orden.Especiales) > 0) {
                const pendientes = Number(orden.Pendientes_Cotizar) || 0;
                indicadorEspecial = pendientes > 0 && !PERMISOS.cotizar
                    ? `<br><span class="badge bg-warning text-dark mt-1" title="Ventas debe asignar el costo">
                            <i class="fa-solid fa-star"></i> Especial · Por cotizar
                       </span>`
                    : pendientes > 0
                    ? `<br><a href="/panel/ordenes/productos/${orden.Id_Orden}" class="badge bg-warning text-dark text-decoration-none mt-1" title="Asignar costo a las placas especiales">
                            <i class="fa-solid fa-star"></i> Especial · Por cotizar (${pendientes})
                       </a>`
                    : `<br><span class="badge bg-info text-dark mt-1" title="Placas especiales con costo asignado">
                            <i class="fa-solid fa-star"></i> Especial · Cotizada
                       </span>`;
            }

            estadoOrdenes[orden.Id_Orden] = {
                pago: Number(orden.Id_Estatus_Pago),
                pedido: Number(orden.Id_Estatus_Pedido)
            };

            contenido += `
                <tr data-orden="${orden.Id_Orden}">
                    <td>${i++}</td>
                    <td>${folioOrden(orden.Id_Orden, orden.Id_Orden_Ligada, orden.Orden_Especial)}${indicadorEspecial}</td>
                    <td>${orden.Nombre} ${orden.Paterno} ${orden.Materno}</td>
                    <td class="text-center">${orden.Tipo_Pago}<br> ${comprobante_pago_thumb} ${modal}</td>
                    <td>${situacion_fiscal}</td>
                    <td>${envio_domicilio}</td>
                    <td class="text-center">
                        <div data-pago-orden="${orden.Id_Orden}">${badgePago(orden.Id_Estatus_Pago, orden.Estatus_Pago)}</div>
                    </td>
                    <td class="text-center">
                        <div data-pedido-orden="${orden.Id_Orden}">${badgePedido(orden.Id_Estatus_Pedido, orden.Estatus_Pedido)}</div>
                    </td>
                    <td class="text-center">${orden.Fecha_Pedido}</td>
                    <td class="text-center" data-produccion-orden="${orden.Id_Orden}">${fecha_produccion}</td>
                    <td class="text-center"><a href="/panel/ordenes/productos/${orden.Id_Orden}"><i class="fa-solid fa-eye fa-2x"></i></a></td>
                    <td class="text-center">${PERMISOS.ficha_pago ? `<a href="/panel/ordenes/orden/${orden.Id_Orden}"><i class="fa-regular fa-file-lines fa-2x"></i></a>` : ''}</td>

                    ${
                        PERMISOS.cambiar_pago
                        ? `
                            <td>
                                <select 
                                    class="form-select form-select-sm"
                                    onchange="cambiarEstatusPago(${orden.Id_Orden}, this)">
                                    ${optionsEstatusPago}
                                </select>
                            </td>
                        `
                        : '<td class="text-center text-muted">—</td>'
                    }

                    <td>
                        <select 
                            class="form-select form-select-sm"
                            onchange="cambiarEstatusPedido(${orden.Id_Orden}, this)">
                            ${opcionesPedido}
                        </select>
                    </td>

                    <td class="text-center">
                        <a href="/panel/ordenes/excel/${orden.Id_Orden}" title="Descargar Excel de la orden #${orden.Id_Orden}">
                            <i class="fa-solid fa-file-excel fa-2x text-success"></i>
                        </a>
                    </td>
                </tr>
            `;
        }

        contenido += `</tbody>`;


        $("#tablaRegistros").html(contenido);

        // 👇 CLONAR THEAD PARA FILTROS
        $('#tablaRegistros thead tr')
            .clone(true)
            .removeClass('bg-primary text-white')
            .addClass('filters')
            .appendTo('#tablaRegistros thead');

        var tablaRegistros = $("#tablaRegistros")
            .DataTable({
                dom: "Bfrtip",
                responsive: true,
                lengthMenu: [
                    [10, 25, 50, 100, -1],
                    [10, 25, 50, 100, "Todos"],
                ],
                lengthChange: false,
                autoWidth: false,
                scrollX: false,
                stateSave: false,
                pageLength: cantidad,
                order: [
                    [0, "asc"]
                ],
                language: {
                    processing: "Procesando...",
                    search: "Buscar:",
                    lengthMenu: "Mostrar _MENU_ registros",
                    info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                    infoEmpty: "Mostrando 0 a 0 de 0 registros",
                    infoFiltered: "(filtrado de _MAX_ registros totales)",
                    infoPostFix: "",
                    loadingRecords: "Cargando...",
                    zeroRecords: "No se encontraron resultados",
                    emptyTable: "No hay datos disponibles en la tabla",
                    paginate: {
                        first: "Primero",
                        previous: "Anterior",
                        next: "Siguiente",
                        last: "Último"
                    },
                    buttons: {
                        pageLength: {
                            _: "Mostrar %d filas",
                            "-1": "Mostrar todos"
                        }
                    }
                },
                buttons: [{
                        extend: "pageLength",
                    },
                    {
                        extend: "excel",
                        text: "Excel",
                        className: "btn-dark",
                        exportOptions: {
                            columns: [1, 2, 3, 4, 5, 6, 7, 8, 9],
                        },
                    },
                    {
                        extend: "pdfHtml5",
                        text: "PDF",
                        header: true,
                        title: "PDF",
                        duplicate: true,
                        className: "btn-dark",
                        pageOrientation: "landscape",
                        pageSize: "A4",
                        pageMargins: [5, 5, 5, 5],
                        exportOptions: {
                            columns: [1, 2, 3, 4, 5, 6, 7, 8, 9],
                            alignment: "center",
                            stripHtml: false,
                        },
                        pageBreak: "after",
                    },
                    {
                        extend: "print",
                        text: "Imprimir",
                        className: "btn-dark",
                        pageSize: "A4",
                        orientation: "landscape",
                        exportOptions: {
                            columns: [1, 2, 3, 4, 5, 6, 7, 8, 9],
                        },
                    },
                    {
                        extend: "colvis",
                        text: "Columnas",
                        className: "btn-dark",
                    },
                ],
                select: {
                    rows: {
                        _: "%d filas seleccionadas",
                        1: "1 fila seleccionada"
                    }
                },
                columnDefs: [{
                        targets: 0,
                        orderable: false
                    }, // #
                    {
                        targets: [11, 12, 13, 14],
                        orderable: false
                    }, // icono y select
                    {
                        targets: [11, 12, 13, 14],
                        searchable: false
                    } // no filtrar
                ],
                select: true,
                orderCellsTop: true,
                fixedHeader: true,
                initComplete: function() {
                    var api = this.api();

                    api.columns().eq(0).each(function(colIdx) {

                        // ❌ NO filtrar las últimas 2 columnas
                        if (colIdx < 1 || colIdx >= 10) {
                            $('.filters th').eq(colIdx).html('');
                            return;
                        }

                        var cell = $('.filters th').eq(colIdx);

                        $(cell).html('<input type="text" class="form-control form-control-sm" placeholder="Buscar" />');

                        $('input', cell)
                            .off('keyup change')
                            .on('keyup change', function(e) {
                                e.stopPropagation();
                                api.column(colIdx).search(this.value).draw();
                            });
                    });
                }
            })
            .buttons()
            .container()
            .appendTo("#tablaRegistros_wrapper .col-md-6:eq(0)");

        tablaActivas = $("#tablaRegistros").DataTable();

        // Columnas que este rol no usa: Ver ficha de pago (11) y Modificar pago (12).
        if (!PERMISOS.ficha_pago) tablaActivas.column(11).visible(false);
        if (!PERMISOS.cambiar_pago) tablaActivas.column(12).visible(false);
    };

    /** Celda "Modificar pedido" de finalizadas/canceladas (solo Administrador, como en plapers_prod). */
    const celdaModificarPedidoHistorial = (orden) => {
        estadoOrdenes[orden.id_orden] = {
            pago: Number(orden.id_estatus_pago),
            pedido: Number(orden.id_estatus_pedido)
        };
        if (!PERMISOS.cambiar_pedido_historial) {
            return '<td class="text-center text-muted">—</td>';
        }
        const opciones = generarOpcionesEstatusPedido({ Cat_Tipo_Envio: orden.cat_tipo_envio || [] }, <?= (int) $session->Rol ?>);
        return `
            <td>
                <select class="form-select form-select-sm" onchange="cambiarEstatusPedido(${orden.id_orden}, this)">
                    ${opciones}
                </select>
            </td>`;
    };

    /** Oculta en finalizadas/canceladas las columnas que el rol no usa. */
    const ocultarColumnasHistorial = () => {
        const tabla = $("#tablaRegistros").DataTable();
        if (!PERMISOS.ficha_pago) tabla.column(11).visible(false);
        if (!PERMISOS.cambiar_pedido_historial) tabla.column(12).visible(false);
    };

    const obtenerOrdenesFinalizadas = async (rangoFechaInicio, rangoFechaFin) => {
        const formData = new FormData();
        formData.append('rango_fecha_inicio', rangoFechaInicio);
        formData.append('rango_fecha_fin', rangoFechaFin);
        try {
            const response = await fetch(`/panel/ordenes/lista_finalizadas`,{
                method: 'POST',
                body: formData
            });
            if (!response.ok) {
                throw new Error('Error HTTP: ' + response.status);
            }
            return await response.json();
        } catch (error) {
            console.error('Error:', error);
        }
    }

    const listarRegistroFinalizadas = async (cantidad = 50) => {
        const rangoFechaInicio = document.getElementById("fecha_inicio").value;
        const rangoFechaFin = document.getElementById("fecha_fin").value;
        
        let divTable = document.getElementById("tblRegistros");
            divTable.innerHTML = `
            <div class="d-flex justify-content-center my-5">
                <div class="spinner-border text-success" role="status">
                    <span class="visually-hidden">Cargando...</span>
                </div>
            </div>
        `;

        let response = await obtenerOrdenesFinalizadas(rangoFechaInicio, rangoFechaFin);
        const ordenes = response.data;
        
        var contenido = `
        <table id="tablaRegistros" class="table table-bordered table-striped">  
        <thead class="bg-success text-white">
            <tr>
                <th class="text-center">#</th>
                <th class="text-center">ORDEN</th>
                <th class="text-center">USUARIO</th>
                <th class="text-center">TIPO DE PAGO</th>
                <th class="text-center">CONSTANCIA<br>SITUACIÓN<br>FISCAL</th>
                <th class="text-center">ENVÍO A DOMICILIO</th>
                <th class="text-center">ESTATUS DE PAGO</th>
                <th class="text-center">ESTATUS PEDIDO</th>
                <th class="text-center">FECHA PEDIDO</th>
                <th class="text-center">FECHA ENTREGA PRODUCCIÓN</th>
                <th class="text-center">VER PEDIDO</th>
                <th class="text-center">VER FICHA DE PAGO</th>
                <th class="text-center">MODIFICAR PEDIDO</th>
                <th class="text-center">DESCARGAR EXCEL</th>
            </tr>
        </thead>
	    <tbody class="border border-primary">
        
        ${ordenes.map((orden, index) => `
            <tr>
                <td>${index + 1}</td>
                <td>${folioOrden(orden.id_orden, orden.id_orden_ligada, orden.orden_especial)}</td>
                <td>${orden.nombres} ${orden.paterno} ${orden.materno}</td>
                <td class="text-center">${orden.tipo_pago}</td>
                <td class="text-center"><i class="fa-solid fa-file-pdf fa-2x"></i></td>
                <td class="text-center">${orden.id_tipo_envio == 1 ? 'SI' : 'NO'}</td>
                <td class="text-center text-white">${badgePago(orden.id_estatus_pago, orden.estatus_pago)}</td>
                <td class="text-center text-white">${badgePedido(orden.id_estatus_pedido, orden.estatus_pedido)}</td>
                <td class="text-center">${orden.fecha_pedido}</td>
                <td class="text-center">${orden.fecha_produccion}</td>
                <td class="text-center"><a href="/panel/ordenes/productos/${orden.id_orden}"><i class="fa-solid fa-eye fa-2x"></i></a></td>
                <td class="text-center">${PERMISOS.ficha_pago ? `<a href="/panel/ordenes/orden/${orden.id_orden}"><i class="fa-regular fa-file-lines fa-2x"></i></a>` : ''}</td>
                ${celdaModificarPedidoHistorial(orden)}
                <td class="text-center">
                    <a href="/panel/ordenes/excel/${orden.id_orden}" title="Descargar Excel de la orden #${orden.id_orden}">
                        <i class="fa-solid fa-file-excel fa-2x text-success"></i>
                    </a>
                </td>
            </tr>
        `).join('')}
        </tbody>
        </table>
      `;
    
      $("#tblRegistros").html(contenido);

        // 👇 CLONAR THEAD PARA FILTROS
        $('#tablaRegistros thead tr')
            .clone(true)
            .removeClass('bg-primary text-white')
            .addClass('filters')
            .appendTo('#tablaRegistros thead');

        var tablaRegistros = $("#tablaRegistros")
            .DataTable({
                dom: "Bfrtip",
                responsive: true, 
                lengthMenu: [
                    [10, 25, 50, 100, -1],
                    [10, 25, 50, 100, "Todos"],
                ],
                lengthChange: false,
                autoWidth: false,
                scrollX: false,
                stateSave: false,
                pageLength: cantidad,
                order: [
                    [0, "asc"]
                ],
                language: {
                    processing: "Procesando...",
                    search: "Buscar:",
                    lengthMenu: "Mostrar _MENU_ registros",
                    info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                    infoEmpty: "Mostrando 0 a 0 de 0 registros",
                    infoFiltered: "(filtrado de _MAX_ registros totales)",
                    infoPostFix: "",
                    loadingRecords: "Cargando...",
                    zeroRecords: "No se encontraron resultados",
                    emptyTable: "No hay datos disponibles en la tabla",
                    paginate: {
                        first: "Primero",
                        previous: "Anterior",
                        next: "Siguiente",
                        last: "Último"
                    },
                    buttons: {
                        pageLength: {
                            _: "Mostrar %d filas",
                            "-1": "Mostrar todos"
                        }
                    }
                },
                buttons: [{
                        extend: "pageLength",
                    },
                    {
                        extend: "excel",
                        text: "Excel",
                        className: "btn-dark",
                        exportOptions: {
                            columns: [1, 2, 3, 4, 5, 6, 7, 8, 9],
                        },
                    },
                    {
                        extend: "pdfHtml5",
                        text: "PDF",
                        header: true,
                        title: "PDF",
                        duplicate: true,
                        className: "btn-dark",
                        pageOrientation: "landscape",
                        pageSize: "A4",
                        pageMargins: [5, 5, 5, 5],
                        exportOptions: {
                            columns: [1, 2, 3, 4, 5, 6, 7, 8, 9],
                            alignment: "center",
                            stripHtml: false,
                        },
                        pageBreak: "after",
                    },
                    {
                        extend: "print",
                        text: "Imprimir",
                        className: "btn-dark",
                        pageSize: "A4",
                        orientation: "landscape",
                        exportOptions: {
                            columns: [1, 2, 3, 4, 5, 6, 7, 8, 9],
                        },
                    },
                    {
                        extend: "colvis",
                        text: "Columnas",
                        className: "btn-dark",
                    },
                ],
                select: {
                    rows: {
                        _: "%d filas seleccionadas",
                        1: "1 fila seleccionada"
                    }
                },
                columnDefs: [{
                        targets: 0,
                        orderable: false
                    }, // #
                    {
                        targets: [11, 12, 13],
                        orderable: false
                    }, // icono y select
                    {
                        targets: [11, 12, 13],
                        searchable: false
                    } // no filtrar
                ],
                select: true,
                orderCellsTop: true,
                fixedHeader: true,
                initComplete: function() {
                    var api = this.api();

                    api.columns().eq(0).each(function(colIdx) {

                        // ❌ NO filtrar las últimas 2 columnas
                        if (colIdx < 1 || colIdx >= 10) {
                            $('.filters th').eq(colIdx).html('');
                            return;
                        }

                        var cell = $('.filters th').eq(colIdx);

                        $(cell).html('<input type="text" class="form-control form-control-sm" placeholder="Buscar" />');

                        $('input', cell)
                            .off('keyup change')
                            .on('keyup change', function(e) {
                                e.stopPropagation();
                                api.column(colIdx).search(this.value).draw();
                            });
                    });
                }
            })
            .buttons()
            .container()
            .appendTo("#tablaRegistros_wrapper .col-md-6:eq(0)");

        ocultarColumnasHistorial();
       
    };

    const obtenerOrdenesCanceladas = async (fecha_inicio = null, fecha_fin = null) => {
        const formData = new FormData();
        formData.append("fecha_inicio", fecha_inicio);
        formData.append("fecha_fin", fecha_fin);
        try {
            const response = await fetch('/panel/ordenes/lista_canceladas', {
                method: "POST",
                body: formData
            });
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            const data = await response.json();
            return data;
            
        } catch (error) {
            console.error('Error al obtener las ordenes canceladas:', error);
        }
    };

    const listarRegistroCanceladas = async (cantidad = 50 ) => {

        let fecha_inicio = document.getElementById("fecha_inicio").value;
        let fecha_fin = document.getElementById("fecha_fin").value;
        let divTable = document.getElementById("tblRegistros");
        divTable.innerHTML = `
        <div class="d-flex justify-content-center my-5">
            <div class="spinner-border text-success" role="status">
                <span class="visually-hidden">Cargando...</span>
            </div>
        </div>
        `;

        let response = await obtenerOrdenesCanceladas(fecha_inicio, fecha_fin);
        const ordenes = response.data;
        var contenido = `
        <table id="tablaRegistros" class="table table-bordered table-striped">
        <thead class="bg-danger text-white">
            <tr>
                <th class="text-center">#</th>
                <th class="text-center">ORDEN</th>
                <th class="text-center">USUARIO</th>
                <th class="text-center">TIPO DE PAGO</th>
                <th class="text-center">CONSTANCIA<br>SITUACIÓN<br>FISCAL</th>
                <th class="text-center">ENVÍO A DOMICILIO</th>
                <th class="text-center">ESTATUS DE PAGO</th>
                <th class="text-center">ESTATUS PEDIDO</th>
                <th class="text-center">FECHA PEDIDO</th>
                <th class="text-center">FECHA ENTREGA PRODUCCIÓN</th>
                <th class="text-center">VER PEDIDO</th>
                <th class="text-center">VER FICHA DE PAGO</th>
                <th class="text-center">MODIFICAR PEDIDO</th>
                <th class="text-center">DESCARGAR EXCEL</th>
            </tr>
        </thead>
	    <tbody class="border border-primary">

        ${ordenes.map((orden, index) => `
            <tr>
                <td>${index + 1}</td>
                <td>${folioOrden(orden.id_orden, orden.id_orden_ligada, orden.orden_especial)}</td>
                <td>${orden.nombres} ${orden.paterno} ${orden.materno}</td>
                <td class="text-center">${orden.tipo_pago}</td>
                <td class="text-center"><i class="fa-solid fa-file-pdf fa-2x"></i></td>
                <td class="text-center">${orden.id_tipo_envio == 1 ? 'SI' : 'NO'}</td>
                <td class="text-center text-white">${badgePago(orden.id_estatus_pago, orden.estatus_pago)}</td>
                <td class="text-center text-white">${badgePedido(orden.id_estatus_pedido, orden.estatus_pedido)}</td>
                <td class="text-center">${orden.fecha_pedido}</td>
                <td class="text-center">${orden.fecha_produccion || ''}</td>
                <td class="text-center"><a href="/panel/ordenes/productos/${orden.id_orden}"><i class="fa-solid fa-eye fa-2x"></i></a></td>
                <td class="text-center">${PERMISOS.ficha_pago ? `<a href="/panel/ordenes/orden/${orden.id_orden}"><i class="fa-regular fa-file-lines fa-2x"></i></a>` : ''}</td>
                ${celdaModificarPedidoHistorial(orden)}
                <td class="text-center">
                    <a href="/panel/ordenes/excel/${orden.id_orden}" title="Descargar Excel de la orden #${orden.id_orden}">
                        <i class="fa-solid fa-file-excel fa-2x text-success"></i>
                    </a>
                </td>
            </tr>
        `).join('')}
        </tbody>
        </table>
      `;

      $("#tblRegistros").html(contenido);

      // 👇 CLONAR THEAD PARA FILTROS
      $('#tablaRegistros thead tr')
        .clone(true)
        .removeClass('bg-primary text-white')
        .addClass('filters')
        .appendTo('#tablaRegistros thead');

        var tablaRegistros = $("#tablaRegistros")
        .DataTable({
          dom: "Bfrtip",
          responsive: true, 
          lengthMenu: [
            [10, 25, 50, 100, -1],
            [10, 25, 50, 100, "Todos"],
          ],
          lengthChange: false,
          autoWidth: false,
          scrollX: false,
          stateSave: false,
          pageLength: cantidad,
          order: [
            [0, "desc"]
          ],
          language: {
            processing: "Procesando...",
            search: "Buscar:",
            lengthMenu: "Mostrar _MENU_ registros",
            info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
            infoEmpty: "Mostrando 0 a 0 de 0 registros",
            infoFiltered: "(filtrado de _MAX_ registros totales)",
            infoPostFix: "",
            loadingRecords: "Cargando...",
            zeroRecords: "No se encontraron resultados",
            emptyTable: "No hay datos disponibles en la tabla",
            paginate: {
              first: "Primero",
              previous: "Anterior",
              next: "Siguiente",
              last: "Último"
            },
            buttons: {
              pageLength: {
                _: "Mostrar %d filas",
                "-1": "Mostrar todos"
              }
            }
          },
          buttons: [{
            extend: "pageLength",
          },
          {
            extend: "excel",
            text: "Excel",
            className: "btn-dark",
            exportOptions: {
              columns: [1, 2, 3, 4, 5, 6, 7, 8, 9],
            },
          },
          {
            extend: "pdfHtml5",
            text: "PDF",
            header: true,
            title: "PDF",
            duplicate: true,
            className: "btn-dark",
            pageOrientation: "landscape",
            pageSize: "A4",
            pageMargins: [5, 5, 5, 5],
            exportOptions: {
              columns: [1, 2, 3, 4, 5, 6, 7, 8, 9],
              alignment: "center",
              stripHtml: false,
            },
            pageBreak: "after",
          },
          {
            extend: "print",
            text: "Imprimir",
            className: "btn-dark",
            pageSize: "A4",
            orientation: "landscape",
            exportOptions: {
              columns: [1, 2, 3, 4, 5, 6, 7, 8, 9],
            },
          },
          {
            extend: "colvis",
            text: "Columnas",
            className: "btn-dark",
          },
        ],
        select: {
          rows: {
            _: "%d filas seleccionadas",
            1: "1 fila seleccionada"
          }
        },
        columnDefs: [{
          targets: 0,
          orderable: false
        }, // #
        {
          targets: [11, 12, 13],
          orderable: false
        }, // icono y select
        {
          targets: [11, 12, 13],
          searchable: false
        } // no filtrar
        ],
        select: true,
        orderCellsTop: true,
        fixedHeader: true,
        initComplete: function() {
          var api = this.api();

          api.columns().eq(0).each(function(colIdx) {

            // ❌ NO filtrar las últimas 2 columnas
            if (colIdx < 1 || colIdx >= 10) {
              $('.filters th').eq(colIdx).html('');
              return;
            }

            var cell = $('.filters th').eq(colIdx);

            $(cell).html('<input type="text" class="form-control form-control-sm" placeholder="Buscar" />');

            $('input', cell)
              .off('keyup change')
              .on('keyup change', function(e) {
                e.stopPropagation();
                api.column(colIdx).search(this.value).draw();
              });
          });
        }
      })
      .buttons()
      .container()
      .appendTo("#tablaRegistros_wrapper .col-md-6:eq(0)");

      ocultarColumnasHistorial();
    };

    /* ==========================================================
       CAMBIO DE ESTATUS (pago / pedido) en órdenes activas
    ========================================================== */
    const ESTATUS_PRODUCCION = [2, 6];
    const ESTATUS_FABRICADO = [3, 7];
    const ESTATUS_PENDIENTE = [1, 5];
    const ESTATUS_ENVIADO = 4;

    const escaparHtml = (valor) => String(valor ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[c]);

    const fechaLocal = (dias = 0) => {
        const d = new Date();
        d.setDate(d.getDate() + dias);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };

    const pedirJSON = async (url, opciones = {}) => {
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
    };

    const borradorCorreo = async (tipo, idOrden, idEstatus) => {
        const params = new URLSearchParams({ tipo, id_orden: idOrden, id_estatus: idEstatus });
        const r = await pedirJSON('/panel/ordenes/estatus/correo?' + params.toString());
        return r.correo;
    };

    /**
     * Modal para confirmar el cambio. Si hay correo, muestra asunto y mensaje
     * editables y la casilla "Enviar correo al cliente".
     * enviar(datos: FormData) hace el POST; regresa la respuesta o lanza error.
     */
    const modalCambioEstatus = async ({ titulo, descripcion, correo, conFecha = false, conGuia = false, icono = 'question', enviar }) => {
        let html = `<div class="text-start">`;
        if (descripcion) {
            html += `<p class="mb-3">${descripcion}</p>`;
        }
        if (conFecha) {
            html += `
                <label class="form-label fw-bold" for="estFechaEntrega">Fecha de entrega por parte de producción</label>
                <input type="date" id="estFechaEntrega" class="form-control mb-3" min="${fechaLocal(1)}">`;
        }
        if (correo) {
            html += `
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="estEnviarCorreo" checked>
                    <label class="form-check-label fw-bold" for="estEnviarCorreo">Enviar correo al cliente</label>
                    <span class="small text-muted ms-1">${escaparHtml(correo.para || '')}</span>
                </div>`;
            if (conGuia) {
                html += `
                    <label class="form-label fw-bold" for="estGuia">Número(s) de guía</label>
                    <input id="estGuia" class="form-control mb-3" maxlength="200" placeholder="Se agrega al mensaje automáticamente">
                    <label class="form-label fw-bold" for="estLink">Link para rastrearlo</label>
                    <input id="estLink" type="url" class="form-control mb-3" maxlength="300" placeholder="Link de la paquetería (se agrega al mensaje automáticamente)">`;
            }
            html += `
                <label class="form-label fw-bold" for="estAsunto">Asunto</label>
                <input id="estAsunto" class="form-control mb-3" maxlength="200" value="${escaparHtml(correo.asunto)}">
                <label class="form-label fw-bold" for="estMensaje">Mensaje</label>
                <textarea id="estMensaje" class="form-control" rows="10" maxlength="5000">${escaparHtml(correo.mensaje)}</textarea>`;
        }
        html += `</div>`;

        const resultado = await Swal.fire({
            title: titulo,
            icon: correo ? undefined : icono,
            width: correo ? 720 : undefined,
            html,
            showCancelButton: true,
            confirmButtonText: 'Guardar',
            cancelButtonText: 'Cerrar',
            showLoaderOnConfirm: true,
            allowOutsideClick: () => !Swal.isLoading(),
            didOpen: () => {
                const guia = document.getElementById('estGuia');
                const mensaje = document.getElementById('estMensaje');
                const enviarCorreo = document.getElementById('estEnviarCorreo');

                // La guía se escribe en la línea "Número(s) de guía:" del mensaje.
                if (guia && mensaje) {
                    const patron = /(N[úu]mero\(s\) de gu[íi]a:)[^\n]*/i;
                    if (!patron.test(mensaje.value)) {
                        mensaje.value = 'Número(s) de guía: \n\n' + mensaje.value;
                    }
                    guia.addEventListener('input', () => {
                        mensaje.value = mensaje.value.replace(patron, (_, etiqueta) => `${etiqueta} ${guia.value.trim()}`);
                    });
                }

                // El link de rastreo se escribe en la línea "Link para rastrearlo:" del mensaje.
                const link = document.getElementById('estLink');
                if (link && mensaje) {
                    const patronLink = /(Link para rastrearlo:)[^\n]*/i;
                    if (!patronLink.test(mensaje.value)) {
                        const patronGuia = /(N[úu]mero\(s\) de gu[íi]a:[^\n]*)/i;
                        mensaje.value = patronGuia.test(mensaje.value)
                            ? mensaje.value.replace(patronGuia, '$1\n\nLink para rastrearlo: ')
                            : 'Link para rastrearlo: \n\n' + mensaje.value;
                    }
                    link.addEventListener('input', () => {
                        mensaje.value = mensaje.value.replace(patronLink, (_, etiqueta) => `${etiqueta} ${link.value.trim()}`);
                    });
                }

                // Sin correo, el asunto, la guía y el link no hacen falta.
                enviarCorreo?.addEventListener('change', () => {
                    ['estAsunto', 'estGuia', 'estLink'].forEach(id => {
                        const campo = document.getElementById(id);
                        if (campo) campo.disabled = !enviarCorreo.checked;
                    });
                });
            },
            preConfirm: async () => {
                const datos = new FormData();

                if (conFecha) {
                    const fecha = document.getElementById('estFechaEntrega').value;
                    if (!fecha) {
                        Swal.showValidationMessage('Captura la fecha de entrega de producción.');
                        return false;
                    }
                    if (fecha <= fechaLocal()) {
                        Swal.showValidationMessage('La fecha de entrega debe ser posterior a hoy.');
                        return false;
                    }
                    datos.set('fecha_entrega', fecha);
                }

                if (correo) {
                    const enviarCorreo = document.getElementById('estEnviarCorreo').checked;
                    const asunto = document.getElementById('estAsunto').value.trim();
                    const mensaje = document.getElementById('estMensaje').value.trim();
                    const guia = document.getElementById('estGuia');

                    if (enviarCorreo && (!asunto || !mensaje)) {
                        Swal.showValidationMessage('El asunto y el mensaje son obligatorios para enviar el correo.');
                        return false;
                    }
                    if (enviarCorreo && guia && !guia.value.trim()) {
                        Swal.showValidationMessage('Captura el número de guía del envío.');
                        return false;
                    }

                    datos.set('enviar_correo', enviarCorreo ? '1' : '0');
                    datos.set('asunto', asunto);
                    datos.set('mensaje', mensaje);
                }

                try {
                    return await enviar(datos);
                } catch (error) {
                    Swal.showValidationMessage(error.message);
                    return false;
                }
            }
        });

        return resultado.isConfirmed ? resultado.value : null;
    };

    /** Mensaje final, con el resultado del correo si se envió. */
    const avisoResultado = (r) => {
        if (r.correo && Number(r.correo.Status) !== 1) {
            Swal.fire('Estatus actualizado', `${r.msg}<br><br><strong>Correo:</strong> ${escaparHtml(r.correo.Msg)}`, 'warning');
            return;
        }
        Swal.fire({
            icon: 'success',
            title: 'Estatus actualizado',
            html: r.msg + (r.correo ? `<br><small>${escaparHtml(r.correo.Msg)}</small>` : ''),
            timer: r.correo ? 2600 : 1600,
            showConfirmButton: false
        });
    };

    const pintarEnFilas = (selector, html) => {
        document.querySelectorAll(selector).forEach(el => { el.innerHTML = html; });
    };

    const quitarFila = (idOrden) => {
        const fila = document.querySelector(`#tablaRegistros tbody tr[data-orden="${idOrden}"]`);
        if (fila && tablaActivas) {
            tablaActivas.row(fila).remove().draw(false);
        }
        delete estadoOrdenes[idOrden];
    };

    const refrescarFila = (idOrden) => {
        const fila = document.querySelector(`#tablaRegistros tbody tr[data-orden="${idOrden}"]`);
        if (fila && tablaActivas) {
            tablaActivas.row(fila).invalidate('dom');
        }
    };

    async function cambiarEstatusPago(idOrden, select) {
        const idEstatus = Number(select.value);
        const nombre = select.options[select.selectedIndex]?.text.trim() || '';
        select.value = '0';
        if (!idEstatus) return;

        const estado = estadoOrdenes[idOrden] || {};
        if (estado.pago === idEstatus) {
            Swal.fire('Sin cambios', `La orden #${idOrden} ya está como "${nombre}".`, 'info');
            return;
        }

        let correo = null;
        try {
            correo = await borradorCorreo('pago', idOrden, idEstatus);
        } catch (error) {
            Swal.fire('No disponible', error.message, 'error');
            return;
        }

        const descripciones = {
            1: `La orden #${idOrden} quedará como <strong>Sin pagar</strong>.`,
            2: `La orden #${idOrden} quedará como <strong>Pagada</strong>.`,
            3: `La orden #${idOrden} quedará <strong>Cancelada</strong> y pasará a Órdenes Canceladas.`
        };

        const r = await modalCambioEstatus({
            titulo: `Estatus de pago: ${nombre}`,
            descripcion: descripciones[idEstatus],
            correo,
            icono: idEstatus === 3 ? 'warning' : 'question',
            enviar: (datos) => {
                datos.set('id_orden', idOrden);
                datos.set('id_estatus_pago', idEstatus);
                return pedirJSON('/panel/ordenes/estatus/pago', { method: 'POST', body: datos });
            }
        });
        if (!r) return;

        if (r.sale_de_activas) {
            quitarFila(idOrden);
        } else {
            estadoOrdenes[idOrden] = { ...estado, pago: Number(r.id_estatus_pago) };
            pintarEnFilas(`[data-pago-orden="${idOrden}"]`, badgePago(r.id_estatus_pago, r.estatus_pago));
            refrescarFila(idOrden);
        }
        avisoResultado(r);
    }

    async function cambiarEstatusPedido(idOrden, select) {
        const idEstatus = Number(select.value);
        const nombre = select.options[select.selectedIndex]?.text.trim() || '';
        select.value = '0';
        if (!idEstatus) return;

        const estado = estadoOrdenes[idOrden] || {};
        const esPendiente = ESTATUS_PENDIENTE.includes(idEstatus);
        const reactivaCancelada = esPendiente && estado.pago === 3;
        // "Pendiente" se permite sin pago (como en plapers_prod).
        if (!esPendiente && estado.pago !== 2) {
            Swal.fire('Orden sin pagar', 'La orden debe estar PAGADA para modificar el estatus del pedido.', 'warning');
            return;
        }
        if (estado.pedido === idEstatus && !reactivaCancelada) {
            Swal.fire('Sin cambios', `El pedido #${idOrden} ya está como "${nombre}".`, 'info');
            return;
        }

        const sinCorreo = ESTATUS_FABRICADO.includes(idEstatus) || ESTATUS_PENDIENTE.includes(idEstatus);
        let correo = null;
        if (!sinCorreo) {
            try {
                correo = await borradorCorreo('pedido', idOrden, idEstatus);
            } catch (error) {
                Swal.fire('No disponible', error.message, 'error');
                return;
            }
        }

        const titulos = {
            2: 'Modificar pedido a En Producción',
            6: 'Modificar pedido a En Producción',
            4: 'Pedido enviado: número de guía y correo',
            8: 'Pedido finalizado',
            9: 'Pedido finalizado'
        };

        const r = await modalCambioEstatus({
            titulo: titulos[idEstatus] || `Estatus del pedido: ${nombre}`,
            descripcion: reactivaCancelada
                ? `La orden #${idOrden} se reactivará: el pedido quedará como <strong>${escaparHtml(nombre)}</strong>, el pago como <strong>Sin pagar</strong> y regresará a Órdenes Activas.`
                : sinCorreo ? `El pedido #${idOrden} quedará como <strong>${escaparHtml(nombre)}</strong>.` : '',
            correo,
            conFecha: ESTATUS_PRODUCCION.includes(idEstatus),
            conGuia: idEstatus === ESTATUS_ENVIADO,
            enviar: (datos) => {
                datos.set('id_orden', idOrden);
                datos.set('id_estatus_pedido', idEstatus);
                return pedirJSON('/panel/ordenes/estatus/pedido', { method: 'POST', body: datos });
            }
        });
        if (!r) return;

        // Finalizadas / canceladas: se recarga la lista (la orden sale si ya no le corresponde).
        if (!tablaActivas) {
            const path = window.location.pathname;
            if (path === '/panel/ordenes/finalizadas') listarRegistroFinalizadas();
            if (path === '/panel/ordenes/canceladas') listarRegistroCanceladas();
            avisoResultado(r);
            return;
        }

        if (r.sale_de_activas) {
            quitarFila(idOrden);
        } else {
            estadoOrdenes[idOrden] = { ...estado, pago: Number(r.id_estatus_pago), pedido: Number(r.id_estatus_pedido) };
            pintarEnFilas(`[data-pedido-orden="${idOrden}"]`, badgePedido(r.id_estatus_pedido, r.estatus_pedido));
            if (r.fecha_produccion) {
                pintarEnFilas(`[data-produccion-orden="${idOrden}"]`, r.fecha_produccion);
            }
            refrescarFila(idOrden);
        }
        avisoResultado(r);
    }

</script>