<?php
/**
 * Gráficas del dashboard (Chartist, cargado en el footer cuando menu = dashboard).
 * Recibe ventasPorMes, mejorClientePorMes, anio y verImportes de Home::dashboard.
 */
?>
<script>
    (function () {
        const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        const ANIO = <?= (int) $anio ?>;
        const VER_IMPORTES = <?= !empty($verImportes) ? 'true' : 'false' ?>;
        const ventasPorMes = <?= json_encode($ventasPorMes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        const mejorCliente = <?= json_encode($mejorClientePorMes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

        const pesos = (valor) => '$' + Number(valor || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const placas = (n) => Number(n).toLocaleString('es-MX') + (Number(n) === 1 ? ' placa' : ' placas');

        const opciones = {
            axisX: { showGrid: false },
            axisY: { onlyInteger: true },
            seriesBarDistance: 1,
            chartPadding: { top: 15, right: 15, bottom: 5, left: 10 },
            plugins: [Chartist.plugins.tooltip({ appendToBody: true, transformTooltipTextFnc: (valor) => placas(valor) })],
            width: '100%'
        };
        const responsivo = [['screen and (max-width: 640px)', { axisX: { labelInterpolationFnc: (valor) => valor[0] } }]];

        function sinDatos(selector) {
            const contenedor = document.querySelector(selector);
            if (contenedor) {
                contenedor.innerHTML = `<p class="text-muted text-center pt-5">Sin ventas en ${ANIO}</p>`;
            }
        }

        const graficas = [];

        function dibujar(selector, serie) {
            if (!document.querySelector(selector)) {
                return;
            }
            if (!serie.some((punto) => Number(punto.value) > 0)) {
                sinDatos(selector);
                return;
            }
            graficas.push(new Chartist.Bar(selector, { labels: MESES, series: [serie] }, opciones, responsivo));
        }

        function dibujarGraficas() {
            // Total de ventas por mes: placas vendidas (tooltip con el $ del mes).
            dibujar('.grafica-ventas-mes', ventasPorMes.map((m) => ({
                value: m.placas,
                meta: MESES[m.mes - 1] + ' ' + ANIO + (VER_IMPORTES ? ' · ' + pesos(m.ventas) : '')
            })));

            // Cliente que más compró por mes: placas de ese cliente (tooltip con nombre y $).
            dibujar('.grafica-mejor-cliente', mejorCliente.map((m) => ({
                value: m.placas,
                meta: m.cliente
                    ? MESES[m.mes - 1] + ': ' + m.cliente + (VER_IMPORTES ? ' · ' + pesos(m.importe) : '')
                    : MESES[m.mes - 1] + ': sin ventas'
            })));
        }

        // .page-wrapper empieza oculto (display: none) y custom.min.js lo muestra
        // al estar listo el DOM: Chartist debe medir el contenedor ya visible.
        $(function () {
            setTimeout(dibujarGraficas, 50);
        });

        // Por si el ancho cambia al terminar de cargar (fuentes, menú lateral).
        $(window).on('load', function () {
            graficas.forEach((grafica) => grafica.update());
        });
    })();
</script>
