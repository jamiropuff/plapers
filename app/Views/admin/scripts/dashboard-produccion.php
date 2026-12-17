<?php
/**
 * Gráfica del dashboard de Producción (Chartist, cargado en el footer cuando menu = dashboard).
 * Recibe produccionPorMes y anio de Home::dashboard.
 */
?>
<script>
    (function () {
        const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        const ANIO = <?= (int) $anio ?>;
        const produccionPorMes = <?= json_encode($produccionPorMes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        const SELECTOR = '.grafica-produccion-mes';

        const placas = (n) => Number(n).toLocaleString('es-MX') + (Number(n) === 1 ? ' placa' : ' placas');
        const ordenes = (n) => Number(n).toLocaleString('es-MX') + (Number(n) === 1 ? ' orden' : ' órdenes');

        let grafica = null;

        function dibujarGrafica() {
            const contenedor = document.querySelector(SELECTOR);
            if (!contenedor) {
                return;
            }

            const serie = produccionPorMes.map((m) => ({
                value: m.placas,
                meta: MESES[m.mes - 1] + ' ' + ANIO + ' · ' + ordenes(m.ordenes)
            }));

            if (!serie.some((punto) => Number(punto.value) > 0)) {
                contenedor.innerHTML = `<p class="text-muted text-center pt-5">Sin placas producidas en ${ANIO}</p>`;
                return;
            }

            grafica = new Chartist.Bar(SELECTOR, { labels: MESES, series: [serie] }, {
                axisX: { showGrid: false },
                axisY: { onlyInteger: true },
                seriesBarDistance: 1,
                chartPadding: { top: 15, right: 15, bottom: 5, left: 10 },
                plugins: [Chartist.plugins.tooltip({ appendToBody: true, transformTooltipTextFnc: (valor) => placas(valor) })],
                width: '100%'
            }, [['screen and (max-width: 640px)', { axisX: { labelInterpolationFnc: (valor) => valor[0] } }]]);
        }

        // .page-wrapper empieza oculto (display: none) y custom.min.js lo muestra
        // al estar listo el DOM: Chartist debe medir el contenedor ya visible.
        $(function () {
            setTimeout(dibujarGrafica, 50);
        });

        $(window).on('load', function () {
            if (grafica) {
                grafica.update();
            }
        });
    })();
</script>
