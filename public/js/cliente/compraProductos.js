/* =========================================================
   Detalle del pedido (/compras/productos/{id}):
   estrellas de la reseña y validación de archivos.
   ========================================================= */
(function () {
    'use strict';

    function avisar(titulo, texto) {
        if (window.Swal) {
            Swal.fire(titulo, texto, 'warning');
        } else {
            alert(titulo + '\n' + texto);
        }
    }

    function pintarEstrellas(contenedor, valor, clase) {
        contenedor.querySelectorAll('.rating-estrellas__item').forEach(function (estrella) {
            estrella.classList.toggle(clase, Number(estrella.dataset.valor) <= valor);
        });
    }

    function inicializarResenas() {
        document.querySelectorAll('form.js-resena').forEach(function (form) {
            const contenedor = form.querySelector('.rating-estrellas');
            const input = form.querySelector('input[name="rating"]');

            contenedor.addEventListener('click', function (e) {
                const estrella = e.target.closest('.rating-estrellas__item');
                if (!estrella) return;
                input.value = estrella.dataset.valor;
                pintarEstrellas(contenedor, Number(input.value), 'activa');
            });

            contenedor.addEventListener('mouseover', function (e) {
                const estrella = e.target.closest('.rating-estrellas__item');
                if (estrella) pintarEstrellas(contenedor, Number(estrella.dataset.valor), 'hover');
            });

            contenedor.addEventListener('mouseleave', function () {
                pintarEstrellas(contenedor, 0, 'hover');
            });

            form.addEventListener('submit', function (e) {
                const valor = Number(input.value);
                if (!(valor >= 1 && valor <= 5)) {
                    e.preventDefault();
                    avisar('Califica tu placa', 'Selecciona de 1 a 5 estrellas.');
                }
            });
        });
    }

    function inicializarArchivos() {
        document.querySelectorAll('form.js-subir-archivo').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                const archivo = form.querySelector('input[type="file"]').files[0];
                const permitidas = (form.dataset.ext || '').split(',');
                const maximo = Number(form.dataset.max || 0);

                if (!archivo) {
                    e.preventDefault();
                    avisar('Selecciona un archivo', 'Elige el archivo que deseas subir.');
                    return;
                }

                const extension = archivo.name.split('.').pop().toLowerCase();
                if (!permitidas.includes(extension)) {
                    e.preventDefault();
                    avisar('Archivo no permitido', 'Solo se aceptan: ' + permitidas.join(', ') + '.');
                    return;
                }

                if (maximo && archivo.size > maximo) {
                    e.preventDefault();
                    avisar('Archivo muy grande', 'El archivo no debe pasar de 5 MB.');
                    return;
                }

                const boton = form.querySelector('button[type="submit"]');
                if (boton) {
                    boton.disabled = true;
                    boton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Subiendo...';
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        inicializarResenas();
        inicializarArchivos();
    });
})();
