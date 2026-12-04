<?php
/**
 * ============================================================
 * FICHA TÉCNICA DE PROPIEDAD
 * ============================================================
 *
 * Página interna (no aparece en el menú de WordPress) que se abre
 * desde el botón del Backoffice. Genera la ficha técnica de una
 * propiedad del CRM, lista para guardar como PDF.
 *
 * Dos versiones:
 * - Compradores: fotos, características, precio y avalúo. Sin datos
 *   internos. No muestra propiedades vendidas ni perdidas.
 * - Interna: además, propietario, adeudos, documentación, comisión y
 *   datos de la operación. Muestra todas las propiedades.
 *
 * El valor de avalúo se toma de la operación más reciente de la
 * propiedad si está en proceso o cerrada. Si no lo hay, se captura
 * a mano en el formulario.
 *
 * Las fichas no se guardan: se generan al momento con los datos
 * actuales del CRM.
 * ============================================================
 */

if (!defined('ABSPATH')) {
    exit;
}


/**
 * ============================================================
 * DATOS
 * ============================================================
 */

/**
 * ¿La propiedad está vendida o perdida? (no se ofrece a compradores)
 */
function crm_v3_ficha_no_disponible($propiedad_id) {

    return
        crm_v3_valor_normalizado(get_field('estado_comercial', $propiedad_id)) === 'vendida' ||
        crm_v3_valor_normalizado(get_field('estatus', $propiedad_id)) === 'perdida';
}


/**
 * Operación más reciente de una propiedad, con los datos que usa la ficha.
 * Devuelve null si la propiedad no tiene operación.
 */
function crm_v3_ficha_operacion($propiedad_id) {

    $operaciones = crm_v3_ordenar_por_fecha(
        get_posts(array(
            'post_type'      => 'operaciones',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        )),
        'fecha_de_operacion'
    );

    foreach ($operaciones as $operacion) {

        $id = $operacion->ID;

        if ((int) crm_v3_get_related_id(get_field('propiedad', $id)) !== (int) $propiedad_id) {
            continue;
        }

        $estatus      = crm_v3_valor_normalizado(get_field('estatus_de_operacion', $id));
        $valuador_id  = crm_v3_get_related_id(get_field('valuador', $id));
        $comprador_id = crm_v3_get_related_id(get_field('comprador', $id));
        $tipo_avaluo  = get_field('tipo_de_avaluo', $id);

        return array(
            'id'            => $id,
            'estatus'       => $estatus,
            'estatus_texto' => crm_v3_etiqueta_campo('estatus_de_operacion', $id, $estatus, ''),
            'valor_avaluo'  => get_field('valor_mercado', $id),
            'tipo_avaluo'   => $tipo_avaluo ? crm_v3_etiqueta_campo('tipo_de_avaluo', $id, $tipo_avaluo, '') : '',
            'valuador'      => $valuador_id ? crm_v3_titulo_plano($valuador_id) : '',
            'comprador'     => $comprador_id ? crm_v3_titulo_plano($comprador_id) : '',
            'fecha'         => crm_v3_format_date(get_field('fecha_de_operacion', $id), ''),
            'precio_cierre' => get_field('precio_de_cierre', $id),
        );
    }

    return null;
}


/**
 * Valor de avalúo que se puede usar (operación en proceso o cerrada).
 */
function crm_v3_ficha_avaluo_operacion($operacion) {

    if (
        $operacion &&
        in_array($operacion['estatus'], array('en_proceso', 'cerrada'), true) &&
        is_numeric($operacion['valor_avaluo']) &&
        (float) $operacion['valor_avaluo'] > 0
    ) {
        return (float) $operacion['valor_avaluo'];
    }

    return '';
}


/**
 * Fotos de la propiedad (galería; si no tiene, la imagen destacada).
 * Devuelve una lista de direcciones de imagen.
 */
function crm_v3_ficha_fotos($propiedad_id, $limite = 5) {

    $fotos    = array();
    $imagenes = get_field('imagenes', $propiedad_id);

    if (is_array($imagenes)) {

        foreach ($imagenes as $imagen) {

            $url = '';

            if (is_array($imagen)) {
                $id  = isset($imagen['ID']) ? $imagen['ID'] : (isset($imagen['id']) ? $imagen['id'] : 0);
                $url = $id ? wp_get_attachment_image_url($id, 'large') : (isset($imagen['url']) ? $imagen['url'] : '');
            } elseif (is_numeric($imagen)) {
                $url = wp_get_attachment_image_url($imagen, 'large');
            } elseif (is_string($imagen)) {
                $url = $imagen;
            }

            if ($url) {
                $fotos[] = $url;
            }
        }
    }

    if (empty($fotos) && has_post_thumbnail($propiedad_id)) {
        $fotos[] = get_the_post_thumbnail_url($propiedad_id, 'large');
    }

    return array_slice($fotos, 0, max(0, (int) $limite));
}


/**
 * ============================================================
 * PÁGINA (oculta del menú)
 * ============================================================
 */
function crm_v3_ficha_registrar_pagina() {

    add_submenu_page(
        '',
        'Ficha técnica',
        'Ficha técnica',
        'manage_options',
        'crm-ficha-tecnica',
        'crm_v3_ficha_pagina'
    );
}

add_action('admin_menu', 'crm_v3_ficha_registrar_pagina', 20);


function crm_v3_ficha_titulo_pagina() {

    global $title;

    $title = 'Ficha técnica';
}

add_action('load-admin_page_crm-ficha-tecnica', 'crm_v3_ficha_titulo_pagina');


function crm_v3_ficha_pagina() {

    if (!current_user_can('manage_options')) {
        wp_die('No tienes permisos para acceder a esta sección.');
    }

    $version = (isset($_GET['version']) && $_GET['version'] === 'interna') ? 'interna' : 'compradores';

    $propiedad_id = isset($_GET['propiedad_id']) ? absint($_GET['propiedad_id']) : 0;

    if ($propiedad_id && get_post_type($propiedad_id) !== 'propiedades') {
        $propiedad_id = 0;
    }

    $propiedades = get_posts(array(
        'post_type'      => 'propiedades',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ));

    $operacion = $propiedad_id ? crm_v3_ficha_operacion($propiedad_id) : null;
    $avaluo    = crm_v3_ficha_avaluo_operacion($operacion);
    $precio    = $propiedad_id ? get_field('precio_de_venta', $propiedad_id) : '';

    $base_url = admin_url('admin.php?page=crm-ficha-tecnica');

    ?>

    <div class="wrap crm-ap">

        <div class="crm-ap-header">
            <div>
                <h1>Ficha técnica</h1>
                <p>Elige la versión y la propiedad. Los datos se toman del CRM al momento de generar la ficha.</p>
            </div>
            <div class="crm-ap-header-acciones">
                <a class="crm-ap-btn" href="<?php echo esc_url(admin_url('admin.php?page=crm-v3-cibr')); ?>">← Backoffice</a>
            </div>
        </div>

        <form
            method="post"
            action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
            target="_blank"
            class="crm-ap-form"
            id="crm-ft-form"
            data-url="<?php echo esc_url($base_url); ?>"
        >

            <input type="hidden" name="action" value="crm_v3_ficha_documento">
            <?php wp_nonce_field('crm_v3_ficha_documento', 'crm_v3_ficha_nonce'); ?>

            <!-- 1. VERSIÓN -->
            <section class="crm-ap-panel">

                <h2><span>1</span> ¿Para quién es la ficha?</h2>

                <div class="crm-ap-modo">

                    <label class="crm-ap-opcion">
                        <input type="radio" name="version" value="compradores" <?php checked($version, 'compradores'); ?>>
                        <span>
                            <strong>Para compradores</strong>
                            <small>Fotos, características, precio y avalúo. Sin datos internos. No incluye propiedades vendidas ni perdidas.</small>
                        </span>
                    </label>

                    <label class="crm-ap-opcion">
                        <input type="radio" name="version" value="interna" <?php checked($version, 'interna'); ?>>
                        <span>
                            <strong>Uso interno</strong>
                            <small>Agrega propietario, adeudos, documentación, comisión y operación. Incluye todas las propiedades.</small>
                        </span>
                    </label>

                </div>

            </section>

            <!-- 2. PROPIEDAD -->
            <section class="crm-ap-panel">

                <h2><span>2</span> Propiedad</h2>

                <label class="crm-ap-campo">
                    <span class="crm-ap-campo-etiqueta">Propiedad del CRM</span>
                    <select name="propiedad_id" id="crm-ft-propiedad">
                        <option value="0">— Selecciona una propiedad —</option>
                        <?php foreach ($propiedades as $propiedad) : ?>
                            <option
                                value="<?php echo esc_attr($propiedad->ID); ?>"
                                data-no-compradores="<?php echo crm_v3_ficha_no_disponible($propiedad->ID) ? '1' : '0'; ?>"
                                <?php selected($propiedad_id, $propiedad->ID); ?>
                            >
                                <?php echo esc_html(crm_v3_titulo_plano($propiedad->ID)); ?>
                                <?php echo crm_v3_ficha_no_disponible($propiedad->ID) ? ' (vendida o perdida)' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small id="crm-ft-aviso-version">En la versión para compradores no aparecen las propiedades vendidas ni perdidas.</small>
                </label>

            </section>

            <?php if ($propiedad_id) : ?>

                <!-- 3. VALORES -->
                <section class="crm-ap-panel">

                    <h2><span>3</span> Valores</h2>

                    <div class="crm-ap-grid crm-ap-grid-2">

                        <label class="crm-ap-campo<?php echo $avaluo === '' ? ' is-vacio' : ''; ?>">
                            <span class="crm-ap-campo-etiqueta">Valor de avalúo</span>
                            <span class="crm-ap-entrada">
                                <em>$</em>
                                <input type="number" step="any" min="0" name="avaluo" value="<?php echo esc_attr($avaluo); ?>">
                            </span>
                            <small>
                                <?php if ($avaluo !== '') : ?>
                                    Tomado de la operación (<?php echo esc_html(mb_strtolower($operacion['estatus_texto'])); ?><?php echo $operacion['valuador'] ? ', valuador: ' . esc_html($operacion['valuador']) : ''; ?>). Puedes cambiarlo.
                                <?php elseif ($operacion && in_array($operacion['estatus'], array('en_proceso', 'cerrada'), true)) : ?>
                                    La operación todavía no tiene valor de avalúo. Captúralo si ya lo tienes.
                                <?php else : ?>
                                    La propiedad no tiene una operación en proceso o cerrada. Captura el avalúo si ya lo tienes.
                                <?php endif; ?>
                            </small>
                        </label>

                        <label class="crm-ap-campo<?php echo ($precio === '' || $precio === null) ? ' is-vacio' : ''; ?>">
                            <span class="crm-ap-campo-etiqueta">Precio de venta</span>
                            <span class="crm-ap-entrada">
                                <em>$</em>
                                <input type="number" step="any" min="0" name="precio" value="<?php echo esc_attr($precio); ?>">
                            </span>
                            <small>Tomado de la propiedad. Puedes cambiarlo solo para esta ficha.</small>
                        </label>

                    </div>

                </section>

                <!-- 4. EXTRAS -->
                <section class="crm-ap-panel">

                    <h2><span>4</span> Detalles de la ficha</h2>

                    <div class="crm-ap-grid crm-ap-grid-2">

                        <label class="crm-ap-campo">
                            <span class="crm-ap-campo-etiqueta">Notas adicionales (opcional)</span>
                            <textarea name="notas" rows="4" placeholder="Ej. Cerca de escuelas y centros comerciales; acepta crédito Infonavit."></textarea>
                            <small>Aparecen en la ficha después de la descripción.</small>
                        </label>

                        <label class="crm-ap-campo">
                            <span class="crm-ap-campo-etiqueta">Fotos en la ficha</span>
                            <select name="fotos">
                                <?php foreach (array(0, 1, 3, 5, 7) as $n) : ?>
                                    <option value="<?php echo esc_attr($n); ?>" <?php selected($n, 5); ?>>
                                        <?php echo $n === 0 ? 'Sin fotos' : esc_html($n . ($n === 1 ? ' foto' : ' fotos')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small>
                                <?php $total = count(crm_v3_ficha_fotos($propiedad_id, 99)); ?>
                                Esta propiedad tiene <?php echo esc_html($total); ?> <?php echo $total === 1 ? 'foto' : 'fotos'; ?>.
                            </small>
                        </label>

                    </div>

                </section>

                <div class="crm-ap-barra">
                    <span class="crm-ap-nota" style="margin:0">La ficha se abre en otra pestaña, lista para <strong>Guardar como PDF</strong>.</span>
                    <button type="submit" class="crm-ap-btn crm-ap-btn-primario">Generar ficha técnica</button>
                </div>

            <?php endif; ?>

        </form>

    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {

        var form     = document.getElementById('crm-ft-form');
        var selector = document.getElementById('crm-ft-propiedad');
        var aviso    = document.getElementById('crm-ft-aviso-version');

        function version() {
            var elegido = form.querySelector('input[name="version"]:checked');
            return elegido ? elegido.value : 'compradores';
        }

        // Para compradores se esconden las vendidas y perdidas.
        function filtrar() {

            var compradores = version() === 'compradores';

            selector.querySelectorAll('option[data-no-compradores="1"]').forEach(function (opcion) {
                opcion.hidden   = compradores;
                opcion.disabled = compradores;
            });

            aviso.hidden = !compradores;

            if (compradores && selector.selectedOptions[0] && selector.selectedOptions[0].disabled) {
                selector.value = '0';
                window.location.href = form.getAttribute('data-url') + '&version=compradores';
            }
        }

        function recargar() {
            var id = parseInt(selector.value, 10) || 0;
            var url = form.getAttribute('data-url') + '&version=' + version();
            if (id) {
                url += '&propiedad_id=' + id;
            }
            window.location.href = url;
        }

        form.querySelectorAll('input[name="version"]').forEach(function (radio) {
            radio.addEventListener('change', filtrar);
        });

        selector.addEventListener('change', recargar);

        filtrar();
    });
    </script>

    <?php
}


/**
 * ============================================================
 * DOCUMENTO
 * ============================================================
 */
function crm_v3_ficha_documento() {

    if (!current_user_can('manage_options')) {
        wp_die('No tienes permisos para ver este documento.');
    }

    check_admin_referer('crm_v3_ficha_documento', 'crm_v3_ficha_nonce');

    $propiedad_id = isset($_POST['propiedad_id']) ? absint($_POST['propiedad_id']) : 0;

    if (!$propiedad_id || get_post_type($propiedad_id) !== 'propiedades') {
        wp_die('Elige una propiedad para generar la ficha.');
    }

    $interna = isset($_POST['version']) && $_POST['version'] === 'interna';

    if (!$interna && crm_v3_ficha_no_disponible($propiedad_id)) {
        wp_die('Esta propiedad está vendida o perdida: su ficha solo se puede generar en la versión interna.');
    }

    $numero = function ($valor) {
        return crm_v3_analisis_numero(is_scalar($valor) ? wp_unslash($valor) : '');
    };

    $avaluo = isset($_POST['avaluo']) ? $numero($_POST['avaluo']) : '';
    $precio = isset($_POST['precio']) ? $numero($_POST['precio']) : '';
    $notas  = isset($_POST['notas']) && is_string($_POST['notas']) ? sanitize_textarea_field(wp_unslash($_POST['notas'])) : '';
    $n_fotos = isset($_POST['fotos']) ? min(7, absint($_POST['fotos'])) : 5;

    $empresa   = crm_v3_analisis_empresa();
    $operacion = crm_v3_ficha_operacion($propiedad_id);
    $fotos     = crm_v3_ficha_fotos($propiedad_id, $n_fotos);

    $campo = function ($nombre) use ($propiedad_id) {
        $valor = get_field($nombre, $propiedad_id);
        return ($valor === null || $valor === false) ? '' : $valor;
    };

    $etiqueta = function ($nombre) use ($propiedad_id, $campo) {
        $valor = $campo($nombre);
        return $valor !== '' ? crm_v3_etiqueta_campo($nombre, $propiedad_id, $valor, '') : '';
    };

    $termino = function ($nombre, $taxonomia) use ($propiedad_id) {
        return crm_v3_nombres_terminos(get_field($nombre, $propiedad_id), $taxonomia, '');
    };

    $titulo    = crm_v3_titulo_plano($propiedad_id);
    $tipo      = $termino('tipo_de_propiedad', 'tipo-de-propiedad');
    $colonia   = $termino('colonia_fraccionamiento', 'fraccionamiento-o-colonia');
    $ciudad    = $termino('ciudad', 'ciudad');
    $direccion = (string) $campo('direccion');

    $ubicacion = implode(', ', array_filter(array($direccion, $colonia, $ciudad)));
    $mapa      = $ubicacion !== '' ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($ubicacion . ', Jalisco, México') : '';

    $terreno = $numero($campo('m2_terreno'));
    $constr  = $numero($campo('m2_construccion'));

    $documentacion_clave = crm_v3_valor_normalizado($campo('documentacion'));

    // Características (solo las que tienen dato).
    $caracteristicas = array_filter(array(
        'Tipo'               => $tipo,
        'Terreno'            => $terreno !== '' ? number_format($terreno) . ' m²' : '',
        'Construcción'       => $constr !== '' ? number_format($constr) . ' m²' : '',
        'Recámaras'          => $campo('recamaras'),
        'Baños'              => $campo('banos'),
        'Cochera'            => $campo('cochera') !== '' ? $campo('cochera') . ' auto(s)' : '',
        'Estado'             => $etiqueta('estado_del_inmueble'),
        // A compradores solo se les muestra la documentación cuando está completa.
        'Documentación'      => ($interna || $documentacion_clave === 'completa') ? $etiqueta('documentacion') : '',
    ), function ($valor) {
        return $valor !== '' && $valor !== null;
    });

    $descripcion = trim(wp_strip_all_tags(get_post_field('post_content', $propiedad_id)));

    $dinero = function ($valor) {
        return $valor === '' ? '<span class="pc">Por confirmar</span>' : esc_html('$' . number_format((float) $valor, 2) . ' MXN');
    };

    $tipo_doc       = $interna ? 'Ficha técnica · uso interno' : 'Ficha técnica';
    $nombre_archivo = 'Ficha técnica - ' . $titulo . ($interna ? ' (interna)' : '');

    $meses = array(1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre');
    $fecha = (int) wp_date('j') . ' de ' . $meses[(int) wp_date('n')] . ' de ' . wp_date('Y');

    $css = '
.ficha-portada { display: grid; grid-template-columns: 1.35fr 1fr; gap: 18px; align-items: stretch; margin-bottom: 12px; }
.ficha-portada.sin-foto { grid-template-columns: 1fr; }
.ficha-foto { width: 100%; height: 88mm; object-fit: cover; border-radius: 6px; display: block; }
.ficha-titulo .eyebrow { color: var(--oro); font-size: 8.5pt; font-weight: 700; letter-spacing: .22em; text-transform: uppercase; }
.ficha-titulo h1 { margin: 6px 0 4px; color: var(--marino); font-family: "Cormorant Garamond", Georgia, serif; font-size: 24pt; line-height: 1.05; }
.ficha-titulo .lugar { margin: 0 0 12px; color: var(--gris); }
.precio { padding: 12px 14px; border-radius: 6px; background: var(--marino); color: #fff; }
.precio span { display: block; color: #e6cf9f; font-size: 8pt; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; }
.precio strong { display: block; font-family: "Cormorant Garamond", Georgia, serif; font-size: 22pt; line-height: 1.1; }
.avaluo { margin-top: 8px; padding: 9px 14px; border-radius: 6px; background: var(--oro-claro); }
.avaluo span { display: block; color: var(--oro); font-size: 8pt; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
.avaluo strong { color: var(--marino); font-size: 13pt; }
.miniaturas { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin: 0 0 14px; }
.miniaturas img { width: 100%; height: 34mm; object-fit: cover; border-radius: 5px; display: block; }
.tiles { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 8px 0 12px; }
.tile { padding: 9px 10px; border: 1px solid var(--linea); border-radius: 6px; break-inside: avoid; }
.tile span { display: block; color: var(--gris); font-size: 7.5pt; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
.tile strong { color: var(--marino); font-size: 11pt; }
.dos-columnas { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: start; }
.dos-columnas h2 { margin-top: 10px; }
.interna { border-left-color: #a33a2f; background: #fbeeec; }
.interna b { color: #a33a2f; }
';

    nocache_headers();
    header('Content-Type: text/html; charset=utf-8');

    ?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html($nombre_archivo); ?></title>
<?php crm_v3_documento_cabeza_estilos($css); ?>
</head>
<body>

<div class="barra">
    <span>
        <strong><?php echo esc_html($tipo_doc); ?></strong>
        <small> · En el cuadro de impresión elige <b>Guardar como PDF</b>, tamaño Carta, y activa "Gráficos de fondo".</small>
    </span>
    <span>
        <button type="button" onclick="window.print()">Guardar como PDF</button>
    </span>
</div>

<div class="hoja">
<table class="marco">

<thead><tr><td>
    <div class="cabecera">
        <img src="<?php echo esc_url($empresa['logo']); ?>" alt="<?php echo esc_attr($empresa['nombre']); ?>">
        <div class="cabecera-texto">
            <b><?php echo esc_html($empresa['nombre'] . ' · ' . $tipo_doc); ?></b>
            <span><?php echo esc_html($empresa['correo'] . ' · ' . $empresa['telefono']); ?></span>
        </div>
    </div>
</td></tr></thead>

<tfoot><tr><td>
    <div class="pie">
        <span><?php echo esc_html($titulo . ' · ' . $fecha); ?></span>
        <span><?php echo esc_html($empresa['nombre'] . ' · ' . $empresa['telefono']); ?></span>
    </div>
</td></tr></tfoot>

<tbody><tr><td>

    <?php if ($interna) : ?>
        <div class="alcance interna">
            <b>Documento de uso interno</b>
            Contiene datos del propietario y de la operación. No compartir con compradores.
        </div>
    <?php endif; ?>

    <div class="ficha-portada<?php echo empty($fotos) ? ' sin-foto' : ''; ?>">

        <?php if (!empty($fotos)) : ?>
            <img class="ficha-foto" src="<?php echo esc_url($fotos[0]); ?>" alt="">
        <?php endif; ?>

        <div class="ficha-titulo">
            <div class="eyebrow">Ficha técnica<?php echo $tipo !== '' ? ' · ' . esc_html($tipo) : ''; ?></div>
            <h1><?php echo esc_html($titulo); ?></h1>
            <p class="lugar"><?php echo esc_html($ubicacion !== '' ? $ubicacion : 'Ubicación por confirmar'); ?></p>

            <div class="precio">
                <span>Precio de venta</span>
                <strong><?php echo $precio === '' ? '<span class="pc" style="color:#c9d3dc">Por confirmar</span>' : esc_html('$' . number_format($precio, 2)); ?></strong>
            </div>

            <div class="avaluo">
                <span>Valor de avalúo</span>
                <strong><?php echo $dinero($avaluo); ?></strong>
            </div>
        </div>

    </div>

    <?php if (count($fotos) > 1) : ?>
        <div class="miniaturas">
            <?php foreach (array_slice($fotos, 1) as $foto) : ?>
                <img src="<?php echo esc_url($foto); ?>" alt="">
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($caracteristicas)) : ?>
        <div class="bloque">
            <h2><span>01</span> Características</h2>
            <div class="tiles">
                <?php foreach ($caracteristicas as $nombre => $valor) : ?>
                    <div class="tile">
                        <span><?php echo esc_html($nombre); ?></span>
                        <strong><?php echo esc_html($valor); ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="dos-columnas">

    <div class="bloque">
        <h2><span>02</span> Valores</h2>
        <table class="datos">
            <thead><tr><th style="width:45%">Concepto</th><th>Valor</th></tr></thead>
            <tbody>
                <tr class="total"><td>Precio de venta</td><td><?php echo $dinero($precio); ?></td></tr>
                <tr><td>Valor de avalúo<?php echo ($interna && $operacion && $operacion['tipo_avaluo']) ? ' (' . esc_html(mb_strtolower($operacion['tipo_avaluo'])) . ')' : ''; ?></td><td><?php echo $dinero($avaluo); ?></td></tr>
                <?php if ($precio !== '' && $constr !== '' && $constr > 0) : ?>
                    <tr><td>Precio por m² de construcción</td><td><?php echo $dinero($precio / $constr); ?></td></tr>
                <?php endif; ?>
                <?php if ($precio !== '' && $terreno !== '' && $terreno > 0) : ?>
                    <tr><td>Precio por m² de terreno</td><td><?php echo $dinero($precio / $terreno); ?></td></tr>
                <?php endif; ?>
                <?php if ($interna) : ?>
                    <tr><td>Valor catastral</td><td><?php echo $dinero($numero($campo('valor_catastral'))); ?></td></tr>
                    <?php if ($interna && $operacion && $operacion['valuador']) : ?>
                        <tr><td>Valuador</td><td><?php echo esc_html($operacion['valuador']); ?></td></tr>
                    <?php endif; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="bloque">
        <h2><span>03</span> Ubicación</h2>
        <table class="datos">
            <tbody>
                <tr><td style="width:38%">Dirección</td><td><?php echo crm_v3_doc_valor($direccion); ?></td></tr>
                <tr><td>Colonia / fraccionamiento</td><td><?php echo crm_v3_doc_valor($colonia); ?></td></tr>
                <tr><td>Municipio</td><td><?php echo crm_v3_doc_valor($ciudad); ?></td></tr>
                <?php if ($mapa) : ?>
                    <tr><td>Mapa</td><td><a href="<?php echo esc_url($mapa); ?>">Ver en Google Maps</a></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    </div>

    <?php if ($descripcion !== '' || $notas !== '') : ?>
        <div class="bloque">
            <h2><span>04</span> Descripción</h2>
            <?php if ($descripcion !== '') : ?>
                <p><?php echo nl2br(esc_html($descripcion)); ?></p>
            <?php endif; ?>
            <?php if ($notas !== '') : ?>
                <div class="destacado"><?php echo nl2br(esc_html($notas)); ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($interna) : ?>

        <?php
        $propietario_id = crm_v3_get_related_id(get_field('cliente_propietario', $propiedad_id));
        $adeudo_predial = crm_v3_get_adeudo_predial($propiedad_id);
        ?>

        <div class="bloque">
            <h2><span>05</span> Información interna</h2>
            <table class="datos">
                <tbody>
                    <tr><td style="width:40%">Propietario</td><td><?php echo crm_v3_doc_valor($propietario_id ? crm_v3_titulo_plano($propietario_id) : ''); ?></td></tr>
                    <tr><td>Fecha de captación</td><td><?php echo crm_v3_doc_valor(crm_v3_format_date($campo('fecha_captacion'), '')); ?></td></tr>
                    <tr><td>Estatus</td><td><?php echo crm_v3_doc_valor($etiqueta('estatus')); ?></td></tr>
                    <tr><td>Estado comercial</td><td><?php echo crm_v3_doc_valor($etiqueta('estado_comercial')); ?></td></tr>
                    <tr><td>Tipo de operación</td><td><?php echo crm_v3_doc_valor($etiqueta('tipo_de_operacion')); ?></td></tr>
                    <tr><td>Documentación</td><td><?php echo crm_v3_doc_valor($etiqueta('documentacion')); ?></td></tr>
                    <tr><td>Adeudo de agua</td><td><?php echo $dinero($numero($campo('adeudo_agua')) === '' ? 0 : $numero($campo('adeudo_agua'))); ?></td></tr>
                    <tr><td>Adeudo de predial</td><td><?php echo $dinero(is_numeric($adeudo_predial) ? $adeudo_predial : 0); ?></td></tr>
                    <tr><td>Costo de rehabilitación</td><td><?php echo $dinero($numero($campo('costo_rehabilitacion')) === '' ? 0 : $numero($campo('costo_rehabilitacion'))); ?></td></tr>
                    <tr><td>Comisión</td><td><?php echo $dinero($numero($campo('comision'))); ?></td></tr>
                </tbody>
            </table>
        </div>

        <div class="bloque">
            <h2><span>06</span> Operación</h2>
            <?php if ($operacion) : ?>
                <table class="datos">
                    <tbody>
                        <tr><td style="width:40%">Estatus</td><td><?php echo crm_v3_doc_valor($operacion['estatus_texto']); ?></td></tr>
                        <tr><td>Fecha de operación</td><td><?php echo crm_v3_doc_valor($operacion['fecha']); ?></td></tr>
                        <tr><td>Comprador</td><td><?php echo crm_v3_doc_valor($operacion['comprador']); ?></td></tr>
                        <tr><td>Precio de cierre</td><td><?php echo $dinero($numero($operacion['precio_cierre'])); ?></td></tr>
                    </tbody>
                </table>
            <?php else : ?>
                <p>La propiedad todavía no tiene operación.</p>
            <?php endif; ?>
        </div>

    <?php endif; ?>

    <div class="contacto">
        <img src="<?php echo esc_url($empresa['logo']); ?>" alt="">
        <div>
            <b><?php echo esc_html($empresa['nombre']); ?></b>
            <span><?php echo esc_html($empresa['lema']); ?></span>
            <span><?php echo esc_html($empresa['correo']); ?> · <?php echo esc_html($empresa['telefono']); ?></span>
        </div>
    </div>

    <p class="nota">
        La información de esta ficha es de carácter informativo, está sujeta a verificación y puede cambiar sin previo aviso. No constituye una oferta vinculante. Los precios están expresados en pesos mexicanos.
    </p>

</td></tr></tbody>
</table>
</div>

</body>
</html>
    <?php

    exit;
}

add_action('admin_post_crm_v3_ficha_documento', 'crm_v3_ficha_documento');
