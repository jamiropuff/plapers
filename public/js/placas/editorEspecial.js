/* =========================================================
   Editor de placas especiales (JS puro, sin dependencias).
   - Seleccionar archivo, Zoom +/-, rueda del mouse,
     arrastre (mouse/touch) y pellizco.
   - La imagen siempre cubre toda la placa (sin huecos).
   - "Generar imagen final" recorta el área visible en un
     canvas de alta resolución y la pone de fondo en #placa.
   API: window.EditorEspecial.lista(), .blob()
   ========================================================= */
(function () {
    'use strict';

    const ANCHO_FINAL = 2400;
    const PROPORCION = 1787 / 902; // misma que fotos/3/AME_3.png
    const ALTO_FINAL = Math.round(ANCHO_FINAL / PROPORCION);
    const ZOOM_MAX = 8;
    const PASO_ZOOM = 1.15;
    const TIPOS = ['image/jpeg', 'image/png', 'image/webp'];

    const estado = {
        imagen: null,   // HTMLImageElement cargada
        zoom: 1,        // 1 = cubre exacto la placa
        cx: 0,          // centro del visor en coordenadas de la imagen
        cy: 0,
        blob: null,     // recorte generado
        urlFondo: null,
        generada: false
    };

    let visor, imgVisor, vacio, inputArchivo, mensaje, fondo, barrenos, placa;

    function avisar(titulo, texto, icono) {
        if (window.Swal) {
            Swal.fire({ title: titulo, text: texto, icon: icono || 'warning', confirmButtonColor: '#ef393e' });
        } else {
            alert(titulo + '\n' + texto);
        }
    }

    function medidasVisor() {
        return { w: visor.clientWidth, h: visor.clientHeight };
    }

    function escalaMinima() {
        const v = medidasVisor();
        return Math.max(v.w / estado.imagen.naturalWidth, v.h / estado.imagen.naturalHeight);
    }

    function escala() {
        return escalaMinima() * estado.zoom;
    }

    /** Mantiene el centro dentro de la imagen para que no queden huecos. */
    function limitar() {
        const v = medidasVisor();
        const s = escala();
        const medioW = v.w / (2 * s);
        const medioH = v.h / (2 * s);
        const iw = estado.imagen.naturalWidth;
        const ih = estado.imagen.naturalHeight;

        estado.cx = Math.min(Math.max(estado.cx, medioW), iw - medioW);
        estado.cy = Math.min(Math.max(estado.cy, medioH), ih - medioH);
    }

    function pintar() {
        if (!estado.imagen) return;
        limitar();

        const v = medidasVisor();
        const s = escala();
        const tx = v.w / 2 - estado.cx * s;
        const ty = v.h / 2 - estado.cy * s;

        imgVisor.style.transform = 'translate(' + tx + 'px,' + ty + 'px) scale(' + s + ')';
    }

    function marcarCambio() {
        if (estado.generada) {
            estado.generada = false;
            mostrarEstado('Hiciste cambios: vuelve a presionar "Generar imagen final".', false);
        }
        actualizarBotonCarrito();
    }

    function mostrarEstado(texto, listo) {
        mensaje.textContent = texto;
        mensaje.classList.toggle('listo', !!listo);
    }

    function actualizarBotonCarrito() {
        const boton = document.getElementById('btnAgregarCarrito');
        if (!boton) return;
        boton.disabled = !estado.generada;
        boton.title = estado.generada ? '' : 'Primero genera la imagen final de tu placa';
    }

    /** Zoom manteniendo fijo el punto (px, py) del visor. */
    function aplicarZoom(factor, px, py) {
        if (!estado.imagen) return;

        const v = medidasVisor();
        const antes = escala();
        const nuevoZoom = Math.min(Math.max(estado.zoom * factor, 1), ZOOM_MAX);
        if (nuevoZoom === estado.zoom) return;

        if (px === undefined) { px = v.w / 2; py = v.h / 2; }

        // Punto de la imagen bajo el cursor
        const ix = estado.cx + (px - v.w / 2) / antes;
        const iy = estado.cy + (py - v.h / 2) / antes;

        estado.zoom = nuevoZoom;
        const despues = escala();

        estado.cx = ix - (px - v.w / 2) / despues;
        estado.cy = iy - (py - v.h / 2) / despues;

        pintar();
        marcarCambio();
    }

    function cargarArchivo(archivo) {
        if (!archivo) return;

        if (!TIPOS.includes(archivo.type)) {
            avisar('Archivo no permitido', 'Solo se aceptan imágenes JPG, PNG o WEBP.');
            return;
        }

        const url = URL.createObjectURL(archivo);
        const img = new Image();

        img.onload = function () {
            if (estado.imagen && estado.imagen.src.startsWith('blob:')) {
                URL.revokeObjectURL(estado.imagen.src);
            }

            estado.imagen = img;
            estado.zoom = 1;
            estado.cx = img.naturalWidth / 2;
            estado.cy = img.naturalHeight / 2;

            imgVisor.src = url;
            imgVisor.hidden = false;
            vacio.hidden = true;

            pintar();
            estado.generada = false;
            mostrarEstado('Encuadra tu imagen y presiona "Generar imagen final".', false);
            actualizarBotonCarrito();
        };

        img.onerror = function () {
            URL.revokeObjectURL(url);
            avisar('Imagen no válida', 'No se pudo leer la imagen seleccionada.');
        };

        img.src = url;
    }

    function generar() {
        if (!estado.imagen) {
            avisar('Selecciona una imagen', 'Primero elige la imagen para tu placa.');
            return;
        }

        limitar();

        const v = medidasVisor();
        const s = escala();
        const sw = v.w / s;
        const sh = v.h / s;
        const sx = estado.cx - sw / 2;
        const sy = estado.cy - sh / 2;

        const canvas = document.createElement('canvas');
        canvas.width = ANCHO_FINAL;
        canvas.height = ALTO_FINAL;

        const ctx = canvas.getContext('2d');
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(estado.imagen, sx, sy, sw, sh, 0, 0, ANCHO_FINAL, ALTO_FINAL);

        canvas.toBlob(function (blob) {
            if (!blob) {
                avisar('Error', 'No se pudo generar la imagen. Intenta de nuevo.', 'error');
                return;
            }

            if (estado.urlFondo) URL.revokeObjectURL(estado.urlFondo);

            estado.blob = blob;
            estado.urlFondo = URL.createObjectURL(blob);
            estado.generada = true;

            fondo.src = estado.urlFondo;
            fondo.hidden = false;
            barrenos.hidden = false;
            placa.classList.add('placa-especial');

            mostrarEstado('Imagen generada. Ya puedes configurar el texto y agregar al carrito.', true);
            actualizarBotonCarrito();
        }, 'image/png');
    }

    function inicializarArrastre() {
        const punteros = new Map();
        let distanciaInicial = 0;

        function distancia() {
            const p = Array.from(punteros.values());
            return Math.hypot(p[0].x - p[1].x, p[0].y - p[1].y);
        }

        visor.addEventListener('pointerdown', function (e) {
            if (!estado.imagen) return;
            visor.setPointerCapture(e.pointerId);
            punteros.set(e.pointerId, { x: e.clientX, y: e.clientY });
            visor.classList.add('arrastrando');
            if (punteros.size === 2) distanciaInicial = distancia();
        });

        visor.addEventListener('pointermove', function (e) {
            if (!punteros.has(e.pointerId)) return;

            const anterior = punteros.get(e.pointerId);
            const actual = { x: e.clientX, y: e.clientY };
            punteros.set(e.pointerId, actual);

            if (punteros.size === 1) {
                const s = escala();
                estado.cx -= (actual.x - anterior.x) / s;
                estado.cy -= (actual.y - anterior.y) / s;
                pintar();
                marcarCambio();
            } else if (punteros.size === 2 && distanciaInicial > 0) {
                const d = distancia();
                const rect = visor.getBoundingClientRect();
                const p = Array.from(punteros.values());
                aplicarZoom(
                    d / distanciaInicial,
                    (p[0].x + p[1].x) / 2 - rect.left,
                    (p[0].y + p[1].y) / 2 - rect.top
                );
                distanciaInicial = d;
            }
        });

        function soltar(e) {
            punteros.delete(e.pointerId);
            if (punteros.size < 2) distanciaInicial = 0;
            if (punteros.size === 0) visor.classList.remove('arrastrando');
        }

        visor.addEventListener('pointerup', soltar);
        visor.addEventListener('pointercancel', soltar);

        visor.addEventListener('wheel', function (e) {
            if (!estado.imagen) return;
            e.preventDefault();
            const rect = visor.getBoundingClientRect();
            aplicarZoom(e.deltaY < 0 ? PASO_ZOOM : 1 / PASO_ZOOM, e.clientX - rect.left, e.clientY - rect.top);
        }, { passive: false });
    }

    document.addEventListener('DOMContentLoaded', function () {
        visor = document.getElementById('editorEspecialVisor');
        if (!visor) return;

        imgVisor = document.getElementById('editorEspecialImagen');
        vacio = document.getElementById('editorEspecialVacio');
        inputArchivo = document.getElementById('editorEspecialArchivo');
        mensaje = document.getElementById('editorEspecialEstado');
        fondo = document.getElementById('fondoEspecial');
        barrenos = document.getElementById('barrenosEspecial');
        placa = document.getElementById('placa');

        document.getElementById('btnEspecialArchivo').addEventListener('click', function () {
            inputArchivo.click();
        });

        inputArchivo.addEventListener('change', function () {
            cargarArchivo(inputArchivo.files[0]);
            inputArchivo.value = '';
        });

        document.getElementById('btnEspecialZoomMas').addEventListener('click', function () { aplicarZoom(PASO_ZOOM); });
        document.getElementById('btnEspecialZoomMenos').addEventListener('click', function () { aplicarZoom(1 / PASO_ZOOM); });
        document.getElementById('btnEspecialGenerar').addEventListener('click', generar);

        inicializarArrastre();
        window.addEventListener('resize', pintar);
        actualizarBotonCarrito();
    });

    window.EditorEspecial = {
        lista: function () { return estado.generada && !!estado.blob; },
        blob: function () { return estado.blob; }
    };
})();
