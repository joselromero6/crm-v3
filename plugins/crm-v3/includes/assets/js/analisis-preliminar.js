/**
 * CRM CIBR — Análisis preliminar (formulario).
 */
document.addEventListener('DOMContentLoaded', function () {

    var form = document.getElementById('crm-ap-form');

    if (!form) {
        return;
    }

    var cambiosSinGuardar = false;

    form.addEventListener('input', function (evento) {
        // Elegir Sí/No o la propiedad no cuenta como cambio a guardar.
        if (evento.target.name === 'analisis[modo]' || evento.target.id === 'crm-ap-propiedad') {
            return;
        }
        cambiosSinGuardar = true;
    });
    form.addEventListener('submit', function () { cambiosSinGuardar = false; });

    function campo(nombre) {
        return form.querySelector('[data-campo="' + nombre + '"]');
    }

    function valor(nombre) {
        var el = campo(nombre);
        return el ? el.value.trim() : '';
    }

    /* ---------- ¿Está en el CRM? ---------- */

    var selector = form.querySelector('[data-mostrar-si="crm"]');

    function actualizarModo() {
        var elegido = form.querySelector('input[name="analisis[modo]"]:checked');
        if (selector) {
            selector.hidden = !(elegido && elegido.value === 'crm');
        }
    }

    form.querySelectorAll('input[name="analisis[modo]"]').forEach(function (radio) {
        radio.addEventListener('change', actualizarModo);
    });

    actualizarModo();

    /* ---------- Elegir propiedad: recargar con sus datos ---------- */

    var propiedad = document.getElementById('crm-ap-propiedad');

    if (propiedad) {
        propiedad.addEventListener('change', function () {

            var id = parseInt(propiedad.value, 10);

            if (!id) {
                return;
            }

            if (cambiosSinGuardar && !window.confirm('Se cargarán los datos de esta propiedad y se perderán los cambios que no has guardado. ¿Continuar?')) {
                return;
            }

            cambiosSinGuardar = false;
            window.location.href = propiedad.getAttribute('data-url') + '&propiedad_id=' + id;
        });
    }

    /* ---------- Imagen ---------- */

    var elegir   = document.getElementById('crm-ap-imagen-elegir');
    var quitar   = document.getElementById('crm-ap-imagen-quitar');
    var imagenId = document.getElementById('crm-ap-imagen-id');
    var vista    = document.getElementById('crm-ap-imagen-vista');
    var marco    = null;

    if (elegir && window.wp && wp.media) {

        elegir.addEventListener('click', function () {

            if (!marco) {
                marco = wp.media({
                    title: 'Imagen principal del reporte',
                    button: { text: 'Usar esta imagen' },
                    library: { type: 'image' },
                    multiple: false
                });

                marco.on('select', function () {
                    var adjunto = marco.state().get('selection').first().toJSON();
                    var url = (adjunto.sizes && adjunto.sizes.medium_large) ? adjunto.sizes.medium_large.url : adjunto.url;

                    imagenId.value = adjunto.id;
                    vista.innerHTML = '';

                    var img = document.createElement('img');
                    img.src = url;
                    vista.appendChild(img);

                    cambiosSinGuardar = true;
                });
            }

            marco.open();
        });
    }

    if (quitar) {
        quitar.addEventListener('click', function () {
            imagenId.value = '0';
            vista.innerHTML = '<span>Sin imagen</span>';
            cambiosSinGuardar = true;
        });
    }

    /* ---------- Cálculo en vivo ---------- */

    var formato = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function numero(nombre) {
        var n = parseFloat(valor(nombre).replace(/[$,%\s]/g, ''));
        return isNaN(n) ? null : n;
    }

    function recalcular() {

        var catastral  = numero('valor_catastral');
        var incremento = numero('incremento');
        var superficie = numero('superficie_terreno');

        var comercial = (catastral !== null && incremento !== null) ? catastral * (1 + incremento / 100) : null;
        var porM2     = (comercial !== null && superficie) ? comercial / superficie : null;

        document.getElementById('crm-ap-valor-comercial').textContent = comercial !== null ? '$' + formato.format(comercial) : '—';
        document.getElementById('crm-ap-por-m2').textContent = porM2 !== null ? '$' + formato.format(porM2) : '—';
    }

    ['valor_catastral', 'incremento', 'superficie_terreno'].forEach(function (nombre) {
        var el = campo(nombre);
        if (el) {
            el.addEventListener('input', recalcular);
        }
    });

    /* ---------- Búsquedas en internet ---------- */

    function armarBusquedas() {

        form.querySelectorAll('#crm-ap-busquedas a[data-plantilla]').forEach(function (enlace) {

            var texto = enlace.getAttribute('data-plantilla')
                .replace('{tipo}', valor('tipo_propiedad') || 'inmueble')
                .replace('{colonia}', valor('colonia'))
                .replace('{municipio}', valor('municipio'))
                .replace('{estado}', valor('estado'))
                .replace(/\s+/g, ' ')
                .trim();

            enlace.href = 'https://www.google.com/search?q=' + encodeURIComponent(texto);
        });
    }

    ['tipo_propiedad', 'colonia', 'municipio', 'estado'].forEach(function (nombre) {
        var el = campo(nombre);
        if (el) {
            el.addEventListener('input', armarBusquedas);
        }
    });

    armarBusquedas();

    /* ---------- Marcar campos vacíos ---------- */

    form.querySelectorAll('.crm-ap-campo input, .crm-ap-campo textarea').forEach(function (el) {
        el.addEventListener('input', function () {
            var contenedor = el.closest('.crm-ap-campo');
            if (contenedor) {
                contenedor.classList.toggle('is-vacio', el.value.trim() === '');
            }
        });
    });

    /* ---------- Aviso al salir sin guardar ---------- */

    window.addEventListener('beforeunload', function (evento) {
        if (cambiosSinGuardar) {
            evento.preventDefault();
            evento.returnValue = '';
        }
    });
});
