<?php
/**
 * ============================================================
 * ANÁLISIS PRELIMINAR / REPORTE HIPOTÉTICO
 * ============================================================
 *
 * Página interna (no aparece en el menú de WordPress) que se abre
 * desde el botón del Backoffice.
 *
 * - Si la propiedad ya está en el CRM, se elige de una lista (solo las
 *   que están disponibles para una operación) y sus datos se precargan.
 *   El documento sale como "Análisis preliminar".
 * - Si no está en el CRM, todos los datos se capturan a mano y el
 *   documento sale como "Reporte hipotético".
 * - Cada reporte se guarda (historial) y se puede volver a abrir,
 *   corregir y exportar a PDF.
 * - Botones de búsqueda abren Lamudi, Inmuebles24, Spot2 y fuentes
 *   municipales ya filtradas por la zona, para capturar referencias.
 *
 * El documento para PDF está en crm-analisis-preliminar-documento.php.
 * ============================================================
 */

if (!defined('ABSPATH')) {
    exit;
}


/**
 * Datos de la inmobiliaria que aparecen en el documento.
 */
function crm_v3_analisis_empresa() {

    return apply_filters(
        'crm_v3_analisis_empresa',
        array(
            'nombre'   => 'CIBR Inmobiliaria',
            'lema'     => 'Centro Internacional de Bienes Raíces',
            'correo'   => 'joselromero6@cibr.com.mx',
            'telefono' => '33 1286 9601',
            'logo'     => CRM_V3_URL . 'includes/assets/img/cibr-logo.png',
        )
    );
}


/**
 * ============================================================
 * TIPO DE REGISTRO DONDE SE GUARDAN LOS REPORTES
 * ============================================================
 */
function crm_v3_analisis_registrar_tipo() {

    register_post_type(
        'crm_analisis',
        array(
            'label'               => 'Análisis preliminares',
            'public'              => false,
            'publicly_queryable'  => false,
            'exclude_from_search' => true,
            'show_ui'             => false,
            'show_in_rest'        => false,
            'rewrite'             => false,
            'query_var'           => false,
            'supports'            => array('title'),
        )
    );
}

add_action('init', 'crm_v3_analisis_registrar_tipo');


/**
 * ============================================================
 * CAMPOS DEL REPORTE
 * ============================================================
 */

/**
 * Textos de ejemplo que se proponen al crear un reporte.
 * Todos se pueden cambiar en el formulario.
 */
function crm_v3_analisis_valores_iniciales() {

    return array(
        'modo'                    => 'hipotetico',
        'propiedad_id'            => 0,
        'fecha'                   => wp_date('Y-m-d'),
        'propietario'             => '',
        'titulo_inmueble'         => '',
        'tipo_propiedad'          => '',
        'direccion'               => '',
        'colonia'                 => '',
        'municipio'               => '',
        'estado'                  => 'Jalisco',
        'superficie_terreno'      => '',
        'superficie_construccion' => '',
        'recamaras'               => '',
        'banos'                   => '',
        'cochera'                 => '',
        'estado_inmueble'         => '',
        'documentacion'           => '',
        'configuracion'           => '',
        'caracteristicas'         => '',
        'entorno'                 => '',
        'enfoque'                 => '',
        'descripcion'             => '',
        'valor_catastral'         => '',
        'incremento'              => '',
        'precio_solicitado'       => '',
        'lectura_comercial'       => '',
        'imagen_id'               => 0,
        'imagen_pie'              => 'Imagen de referencia del inmueble. Cualquier delimitación es ilustrativa y no sustituye un levantamiento topográfico.',
        'alternativas'            => array(
            array(
                'nombre'       => 'Comprador final',
                'presentacion' => 'Inmueble para habitar o construir, destacando espacio, privacidad y ubicación.',
                'comprobar'    => 'Superficie, uso de suelo, servicios, accesos y estado de la construcción.',
            ),
            array(
                'nombre'       => 'Propiedad de descanso',
                'presentacion' => 'Opción para descanso y convivencia, aprovechando áreas verdes y construcción existente.',
                'comprobar'    => 'Estado de la construcción, servicios, mantenimiento y atractivo del entorno.',
            ),
            array(
                'nombre'       => 'Inversionista o desarrollador',
                'presentacion' => 'Oportunidad para estudiar un proyecto de varias viviendas o una subdivisión, si la normativa lo permite.',
                'comprobar'    => 'Zonificación, densidad, subdivisión, infraestructura, permisos y rentabilidad.',
            ),
        ),
        'referencias'             => array(
            array('fuente' => '', 'indicador' => '', 'uso' => 'Referencia general de oferta; no equivale a precio de cierre.'),
            array('fuente' => '', 'indicador' => '', 'uso' => 'Indicador complementario; reúne inmuebles de características diversas.'),
            array('fuente' => '', 'indicador' => '', 'uso' => ''),
        ),
        'fuentes'                 => '',
        'recomendacion'           => 'Por ahora recomendamos mantener abiertas varias líneas de análisis y definir el posicionamiento comercial una vez comprobados el uso de suelo, la superficie real y la situación documental, porque esos datos pueden cambiar sustancialmente el valor y el tipo de comprador.',
        'siguiente_paso'          => 'Integrar la documentación básica del inmueble y realizar una visita de reconocimiento. Con ello podremos confirmar los datos físicos, identificar los trámites necesarios y preparar el estudio comparativo que permita establecer una estrategia y un precio de comercialización defendibles.',
    );
}


/**
 * Datos de un reporte guardado (completados con los valores iniciales).
 */
function crm_v3_analisis_datos($analisis_id) {

    $datos = get_post_meta($analisis_id, '_crm_analisis_datos', true);

    return wp_parse_args(
        is_array($datos) ? $datos : array(),
        crm_v3_analisis_valores_iniciales()
    );
}


/**
 * Número capturado → número, o '' si está vacío.
 */
function crm_v3_analisis_numero($valor) {

    $valor = trim(str_replace(array('$', ',', ' ', '%'), '', (string) $valor));

    return ($valor !== '' && is_numeric($valor)) ? (float) $valor : '';
}


/**
 * Cálculos del escenario económico.
 */
function crm_v3_analisis_calculos($datos) {

    $catastral  = crm_v3_analisis_numero($datos['valor_catastral']);
    $incremento = crm_v3_analisis_numero($datos['incremento']);
    $superficie = crm_v3_analisis_numero($datos['superficie_terreno']);

    $valor_comercial = ($catastral !== '' && $incremento !== '')
        ? $catastral * (1 + $incremento / 100)
        : '';

    $por_m2 = ($valor_comercial !== '' && $superficie !== '' && $superficie > 0)
        ? $valor_comercial / $superficie
        : '';

    return array(
        'valor_comercial' => $valor_comercial,
        'por_m2'          => $por_m2,
    );
}


/**
 * ============================================================
 * PROPIEDADES DISPONIBLES PARA UNA OPERACIÓN
 * ============================================================
 *
 * Estatus "Para relacionar" y sin operación en proceso o cerrada.
 */
function crm_v3_analisis_propiedades_disponibles() {

    $estatus_operacion = crm_v3_estatus_ultima_operacion_por_propiedad();

    $disponibles = array();

    $propiedades = get_posts(array(
        'post_type'      => 'propiedades',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ));

    foreach ($propiedades as $propiedad) {

        if (crm_v3_valor_normalizado(get_field('estatus', $propiedad->ID)) !== 'para_relacionar') {
            continue;
        }

        if (isset($estatus_operacion[$propiedad->ID])) {

            $estatus = crm_v3_valor_normalizado($estatus_operacion[$propiedad->ID]);

            if (in_array($estatus, array('en_proceso', 'cerrada'), true)) {
                continue;
            }
        }

        $disponibles[$propiedad->ID] = crm_v3_titulo_plano($propiedad->ID);
    }

    return $disponibles;
}


/**
 * Datos de una propiedad del CRM, en el formato del reporte.
 */
function crm_v3_analisis_datos_propiedad($propiedad_id) {

    $termino = function ($campo, $taxonomia) use ($propiedad_id) {
        $nombre = crm_v3_nombres_terminos(get_field($campo, $propiedad_id), $taxonomia, '');
        return $nombre;
    };

    $numero = function ($campo) use ($propiedad_id) {
        $valor = get_field($campo, $propiedad_id);
        return ($valor === '' || $valor === null || $valor === false) ? '' : $valor;
    };

    $propietario_id = crm_v3_get_related_id(get_field('cliente_propietario', $propiedad_id));

    // Primera foto de la galería.
    $imagen_id = 0;
    $imagenes  = get_field('imagenes', $propiedad_id);

    if (is_array($imagenes) && !empty($imagenes)) {

        $primera = reset($imagenes);

        if (is_array($primera) && isset($primera['ID'])) {
            $imagen_id = (int) $primera['ID'];
        } elseif (is_array($primera) && isset($primera['id'])) {
            $imagen_id = (int) $primera['id'];
        } elseif (is_numeric($primera)) {
            $imagen_id = (int) $primera;
        }
    }

    $estado_inmueble = get_field('estado_del_inmueble', $propiedad_id);
    $documentacion   = get_field('documentacion', $propiedad_id);

    return array(
        'propiedad_id'            => $propiedad_id,
        'propietario'             => $propietario_id ? crm_v3_titulo_plano($propietario_id) : '',
        'titulo_inmueble'         => $termino('tipo_de_propiedad', 'tipo-de-propiedad'),
        'tipo_propiedad'          => $termino('tipo_de_propiedad', 'tipo-de-propiedad'),
        'direccion'               => (string) get_field('direccion', $propiedad_id),
        'colonia'                 => $termino('colonia_fraccionamiento', 'fraccionamiento-o-colonia'),
        'municipio'               => $termino('ciudad', 'ciudad'),
        'superficie_terreno'      => $numero('m2_terreno'),
        'superficie_construccion' => $numero('m2_construccion'),
        'recamaras'               => $numero('recamaras'),
        'banos'                   => $numero('banos'),
        'cochera'                 => $numero('cochera'),
        'estado_inmueble'         => $estado_inmueble ? crm_v3_etiqueta_campo('estado_del_inmueble', $propiedad_id, $estado_inmueble, '') : '',
        'documentacion'           => $documentacion ? crm_v3_etiqueta_campo('documentacion', $propiedad_id, $documentacion, '') : '',
        'valor_catastral'         => $numero('valor_catastral'),
        'precio_solicitado'       => $numero('precio_de_venta'),
        'imagen_id'               => $imagen_id,
    );
}


/**
 * ============================================================
 * BÚSQUEDAS EN INTERNET
 * ============================================================
 *
 * Abren una búsqueda en Google ya filtrada por sitio y zona.
 * Así funcionan aunque los portales cambien sus direcciones.
 */
function crm_v3_analisis_busquedas() {

    $anio = wp_date('Y');

    return array(
        'lamudi' => array(
            'nombre' => 'Lamudi',
            'q'      => 'site:lamudi.com.mx {tipo} en venta {colonia} {municipio}',
        ),
        'inmuebles24' => array(
            'nombre' => 'Inmuebles24',
            'q'      => 'site:inmuebles24.com {tipo} en venta {colonia} {municipio}',
        ),
        'spot2' => array(
            'nombre' => 'Spot2',
            'q'      => 'site:spot2.mx {tipo} venta {municipio}',
        ),
        'precio_m2' => array(
            'nombre' => 'Precio por m² en la zona',
            'q'      => 'precio por m2 {tipo} {colonia} {municipio} {estado} ' . $anio,
        ),
        'catastro' => array(
            'nombre' => 'Valores catastrales',
            'q'      => 'tabla de valores unitarios catastrales {municipio} {estado} ' . $anio,
        ),
        'uso_suelo' => array(
            'nombre' => 'Plan de desarrollo urbano',
            'q'      => 'plan parcial de desarrollo urbano {municipio} {estado} uso de suelo',
        ),
    );
}


/**
 * ============================================================
 * GUARDAR
 * ============================================================
 */
function crm_v3_analisis_guardar() {

    if (!current_user_can('manage_options')) {
        wp_die('No tienes permisos para esta acción.');
    }

    check_admin_referer('crm_v3_analisis_guardar', 'crm_v3_analisis_nonce');

    $entrada = isset($_POST['analisis']) && is_array($_POST['analisis'])
        ? wp_unslash($_POST['analisis'])
        : array();

    $iniciales = crm_v3_analisis_valores_iniciales();
    $datos     = array();

    $textos_largos = array(
        'configuracion', 'caracteristicas', 'entorno', 'enfoque',
        'descripcion', 'lectura_comercial', 'imagen_pie', 'fuentes',
        'recomendacion', 'siguiente_paso',
    );

    foreach ($iniciales as $campo => $inicial) {

        if (is_array($inicial)) {
            continue;
        }

        $valor = isset($entrada[$campo]) && is_scalar($entrada[$campo])
            ? (string) $entrada[$campo]
            : '';

        $datos[$campo] = in_array($campo, $textos_largos, true)
            ? sanitize_textarea_field($valor)
            : sanitize_text_field($valor);
    }

    $datos['modo']         = $datos['modo'] === 'crm' ? 'crm' : 'hipotetico';
    $datos['propiedad_id'] = $datos['modo'] === 'crm' ? absint($datos['propiedad_id']) : 0;
    $datos['imagen_id']    = absint($datos['imagen_id']);

    if ($datos['propiedad_id'] && get_post_type($datos['propiedad_id']) !== 'propiedades') {
        $datos['propiedad_id'] = 0;
    }

    if (!$datos['propiedad_id']) {
        $datos['modo'] = 'hipotetico';
    }

    // Tablas.
    $tablas = array(
        'alternativas' => array('nombre', 'presentacion', 'comprobar'),
        'referencias'  => array('fuente', 'indicador', 'uso'),
    );

    foreach ($tablas as $tabla => $columnas) {

        $datos[$tabla] = array();

        $filas = isset($entrada[$tabla]) && is_array($entrada[$tabla])
            ? $entrada[$tabla]
            : array();

        foreach ($filas as $fila) {

            if (!is_array($fila)) {
                continue;
            }

            $limpia = array();

            foreach ($columnas as $columna) {
                $limpia[$columna] = isset($fila[$columna]) && is_scalar($fila[$columna])
                    ? sanitize_text_field((string) $fila[$columna])
                    : '';
            }

            $datos[$tabla][] = $limpia;
        }
    }

    $analisis_id = isset($_POST['analisis_id']) ? absint($_POST['analisis_id']) : 0;

    if ($analisis_id && get_post_type($analisis_id) !== 'crm_analisis') {
        $analisis_id = 0;
    }

    $titulo = trim(
        ($datos['titulo_inmueble'] !== '' ? $datos['titulo_inmueble'] : 'Inmueble') .
        ($datos['municipio'] !== '' ? ' — ' . $datos['municipio'] : '')
    );

    $post = array(
        'post_type'   => 'crm_analisis',
        'post_status' => 'publish',
        'post_title'  => wp_slash($titulo),
    );

    if ($analisis_id) {
        $post['ID'] = $analisis_id;
        wp_update_post($post);
    } else {
        $analisis_id = wp_insert_post($post);
    }

    update_post_meta($analisis_id, '_crm_analisis_datos', wp_slash($datos));

    wp_safe_redirect(
        admin_url('admin.php?page=crm-analisis-preliminar&analisis=' . $analisis_id . '&guardado=1')
    );

    exit;
}

add_action('admin_post_crm_v3_analisis_guardar', 'crm_v3_analisis_guardar');


/**
 * Eliminar un reporte.
 */
function crm_v3_analisis_eliminar() {

    $analisis_id = isset($_GET['analisis']) ? absint($_GET['analisis']) : 0;

    if (!current_user_can('manage_options')) {
        wp_die('No tienes permisos para esta acción.');
    }

    check_admin_referer('crm_v3_analisis_eliminar_' . $analisis_id);

    if ($analisis_id && get_post_type($analisis_id) === 'crm_analisis') {
        wp_delete_post($analisis_id, true);
    }

    wp_safe_redirect(admin_url('admin.php?page=crm-analisis-preliminar&eliminado=1'));

    exit;
}

add_action('admin_post_crm_v3_analisis_eliminar', 'crm_v3_analisis_eliminar');


/**
 * ============================================================
 * PÁGINA (oculta del menú)
 * ============================================================
 */
function crm_v3_analisis_registrar_pagina() {

    add_submenu_page(
        '',
        'Análisis preliminar',
        'Análisis preliminar',
        'manage_options',
        'crm-analisis-preliminar',
        'crm_v3_analisis_pagina'
    );
}

add_action('admin_menu', 'crm_v3_analisis_registrar_pagina', 20);


function crm_v3_analisis_titulo_pagina() {

    global $title;

    $title = 'Análisis preliminar';

    // Selector de imágenes de WordPress.
    wp_enqueue_media();
}

add_action('load-admin_page_crm-analisis-preliminar', 'crm_v3_analisis_titulo_pagina');


function crm_v3_analisis_pagina() {

    if (!current_user_can('manage_options')) {
        wp_die('No tienes permisos para acceder a esta sección.');
    }

    if (isset($_GET['analisis'])) {
        crm_v3_analisis_editor();
        return;
    }

    crm_v3_analisis_listado();
}


/**
 * Lista de reportes guardados.
 */
function crm_v3_analisis_listado() {

    $reportes = get_posts(array(
        'post_type'      => 'crm_analisis',
        'post_status'    => 'publish',
        'posts_per_page' => 100,
        'orderby'        => 'modified',
        'order'          => 'DESC',
    ));

    ?>

    <div class="wrap crm-ap">

        <div class="crm-ap-header">
            <div>
                <h1>Análisis preliminar</h1>
                <p>Reportes de presentación de servicios para propietarios. Se guardan aquí para volver a abrirlos y exportarlos.</p>
            </div>

            <a class="crm-ap-btn crm-ap-btn-primario" href="<?php echo esc_url(admin_url('admin.php?page=crm-analisis-preliminar&analisis=nuevo')); ?>">
                + Nuevo análisis
            </a>
        </div>

        <?php if (isset($_GET['eliminado'])) : ?>
            <div class="crm-ap-aviso">El reporte se eliminó.</div>
        <?php endif; ?>

        <div class="crm-ap-panel">

            <?php if (empty($reportes)) : ?>

                <p class="crm-ap-vacio">Todavía no hay reportes. Pulsa <strong>+ Nuevo análisis</strong> para crear el primero.</p>

            <?php else : ?>

                <table class="crm-ap-tabla">
                    <thead>
                        <tr>
                            <th>Inmueble</th>
                            <th>Tipo de reporte</th>
                            <th>Para</th>
                            <th>Actualizado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reportes as $reporte) : ?>

                            <?php $datos = crm_v3_analisis_datos($reporte->ID); ?>

                            <tr>
                                <td>
                                    <a href="<?php echo esc_url(admin_url('admin.php?page=crm-analisis-preliminar&analisis=' . $reporte->ID)); ?>">
                                        <strong><?php echo esc_html(get_the_title($reporte)); ?></strong>
                                    </a>
                                </td>
                                <td>
                                    <span class="crm-ap-etiqueta crm-ap-etiqueta-<?php echo esc_attr($datos['modo']); ?>">
                                        <?php echo $datos['modo'] === 'crm' ? 'Análisis preliminar' : 'Reporte hipotético'; ?>
                                    </span>
                                </td>
                                <td><?php echo esc_html($datos['propietario'] !== '' ? $datos['propietario'] : '—'); ?></td>
                                <td><?php echo esc_html(get_the_modified_date('d/m/Y H:i', $reporte)); ?></td>
                                <td class="crm-ap-acciones">
                                    <a href="<?php echo esc_url(admin_url('admin.php?page=crm-analisis-preliminar&analisis=' . $reporte->ID)); ?>">Editar</a>
                                    <a href="<?php echo esc_url(admin_url('admin-post.php?action=crm_v3_analisis_documento&analisis=' . $reporte->ID)); ?>" target="_blank" rel="noopener">Ver / PDF</a>
                                    <a
                                        class="crm-ap-borrar"
                                        href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=crm_v3_analisis_eliminar&analisis=' . $reporte->ID), 'crm_v3_analisis_eliminar_' . $reporte->ID)); ?>"
                                        onclick="return confirm('¿Eliminar este reporte? No se puede deshacer.');"
                                    >Eliminar</a>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php endif; ?>

        </div>

        <p><a href="<?php echo esc_url(admin_url('admin.php?page=crm-v3-cibr')); ?>">← Regresar al Backoffice</a></p>

    </div>

    <?php
}


/**
 * Campo de texto del formulario.
 */
function crm_v3_analisis_campo($datos, $campo, $etiqueta, $args = array()) {

    $args = wp_parse_args($args, array(
        'tipo'        => 'text',
        'ayuda'       => '',
        'placeholder' => '',
        'clase'       => '',
        'filas'       => 3,
        'prefijo'     => '',
        'sufijo'      => '',
    ));

    $valor  = isset($datos[$campo]) ? $datos[$campo] : '';
    $nombre = 'analisis[' . $campo . ']';
    $vacio  = ($valor === '' || $valor === null) ? ' is-vacio' : '';

    ?>

    <label class="crm-ap-campo <?php echo esc_attr($args['clase'] . $vacio); ?>">

        <span class="crm-ap-campo-etiqueta"><?php echo esc_html($etiqueta); ?></span>

        <?php if ($args['tipo'] === 'textarea') : ?>

            <textarea
                name="<?php echo esc_attr($nombre); ?>"
                rows="<?php echo esc_attr($args['filas']); ?>"
                placeholder="<?php echo esc_attr($args['placeholder']); ?>"
                data-campo="<?php echo esc_attr($campo); ?>"
            ><?php echo esc_textarea($valor); ?></textarea>

        <?php else : ?>

            <span class="crm-ap-entrada">
                <?php if ($args['prefijo']) : ?><em><?php echo esc_html($args['prefijo']); ?></em><?php endif; ?>
                <input
                    type="<?php echo esc_attr($args['tipo']); ?>"
                    name="<?php echo esc_attr($nombre); ?>"
                    value="<?php echo esc_attr($valor); ?>"
                    placeholder="<?php echo esc_attr($args['placeholder']); ?>"
                    data-campo="<?php echo esc_attr($campo); ?>"
                    <?php echo $args['tipo'] === 'number' ? 'step="any" min="0"' : ''; ?>
                >
                <?php if ($args['sufijo']) : ?><em><?php echo esc_html($args['sufijo']); ?></em><?php endif; ?>
            </span>

        <?php endif; ?>

        <?php if ($args['ayuda']) : ?>
            <small><?php echo esc_html($args['ayuda']); ?></small>
        <?php endif; ?>

    </label>

    <?php
}


/**
 * Formulario del reporte.
 */
function crm_v3_analisis_editor() {

    $clave       = sanitize_key(wp_unslash($_GET['analisis']));
    $analisis_id = ($clave === 'nuevo') ? 0 : absint($clave);

    if ($analisis_id && get_post_type($analisis_id) !== 'crm_analisis') {
        echo '<div class="wrap"><p>Este reporte no existe.</p></div>';
        return;
    }

    $datos = $analisis_id
        ? crm_v3_analisis_datos($analisis_id)
        : crm_v3_analisis_valores_iniciales();

    // Al elegir una propiedad (reporte nuevo) se precargan sus datos.
    $propiedad_elegida = isset($_GET['propiedad_id']) ? absint($_GET['propiedad_id']) : 0;

    if ($propiedad_elegida && get_post_type($propiedad_elegida) === 'propiedades') {

        $datos = array_merge(
            $datos,
            array_filter(
                crm_v3_analisis_datos_propiedad($propiedad_elegida),
                function ($valor) { return $valor !== '' && $valor !== 0; }
            )
        );

        $datos['modo']         = 'crm';
        $datos['propiedad_id'] = $propiedad_elegida;

    } elseif (isset($_GET['modo']) && $_GET['modo'] === 'crm' && !$analisis_id) {

        $datos['modo'] = 'crm';
    }

    $disponibles = crm_v3_analisis_propiedades_disponibles();

    // Una propiedad ya guardada en el reporte se sigue mostrando aunque
    // hoy ya no esté disponible.
    if ($datos['propiedad_id'] && !isset($disponibles[$datos['propiedad_id']])) {
        $disponibles[$datos['propiedad_id']] = crm_v3_titulo_plano($datos['propiedad_id']) . ' (ya no disponible)';
    }

    $calculos = crm_v3_analisis_calculos($datos);
    $imagen   = $datos['imagen_id'] ? wp_get_attachment_image_url($datos['imagen_id'], 'medium_large') : '';

    $base_url = admin_url('admin.php?page=crm-analisis-preliminar&analisis=' . ($analisis_id ? $analisis_id : 'nuevo'));

    ?>

    <div class="wrap crm-ap">

        <div class="crm-ap-header">
            <div>
                <h1><?php echo $analisis_id ? 'Editar análisis' : 'Nuevo análisis'; ?></h1>
                <p>Completa lo que tengas. Lo que quede vacío aparecerá en el documento como <em>"Por confirmar"</em>.</p>
            </div>

            <div class="crm-ap-header-acciones">
                <a class="crm-ap-btn" href="<?php echo esc_url(admin_url('admin.php?page=crm-analisis-preliminar')); ?>">Reportes guardados</a>
                <?php if ($analisis_id) : ?>
                    <a class="crm-ap-btn crm-ap-btn-primario" target="_blank" rel="noopener" href="<?php echo esc_url(admin_url('admin-post.php?action=crm_v3_analisis_documento&analisis=' . $analisis_id)); ?>">Ver / exportar PDF</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (isset($_GET['guardado'])) : ?>
            <div class="crm-ap-aviso">Reporte guardado. Usa <strong>Ver / exportar PDF</strong> para ver el documento y guardarlo como PDF.</div>
        <?php endif; ?>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="crm-ap-form" id="crm-ap-form">

            <input type="hidden" name="action" value="crm_v3_analisis_guardar">
            <input type="hidden" name="analisis_id" value="<?php echo esc_attr($analisis_id); ?>">
            <?php wp_nonce_field('crm_v3_analisis_guardar', 'crm_v3_analisis_nonce'); ?>

            <!-- 1. ORIGEN DE LOS DATOS -->
            <section class="crm-ap-panel">

                <h2><span>1</span> ¿La propiedad ya está cargada en el CRM?</h2>

                <div class="crm-ap-modo">

                    <label class="crm-ap-opcion">
                        <input type="radio" name="analisis[modo]" value="crm" <?php checked($datos['modo'], 'crm'); ?>>
                        <span>
                            <strong>Sí, está en el CRM</strong>
                            <small>Se precargan sus datos. El documento sale como <b>Análisis preliminar</b>.</small>
                        </span>
                    </label>

                    <label class="crm-ap-opcion">
                        <input type="radio" name="analisis[modo]" value="hipotetico" <?php checked($datos['modo'], 'hipotetico'); ?>>
                        <span>
                            <strong>No, la capturo a mano</strong>
                            <small>El documento sale como <b>Reporte hipotético</b>.</small>
                        </span>
                    </label>

                </div>

                <div class="crm-ap-selector" data-mostrar-si="crm">

                    <label class="crm-ap-campo">
                        <span class="crm-ap-campo-etiqueta">Propiedad disponible para operación</span>
                        <select name="analisis[propiedad_id]" id="crm-ap-propiedad" data-url="<?php echo esc_url($base_url); ?>">
                            <option value="0">— Selecciona una propiedad —</option>
                            <?php foreach ($disponibles as $id => $nombre) : ?>
                                <option value="<?php echo esc_attr($id); ?>" <?php selected((int) $datos['propiedad_id'], (int) $id); ?>>
                                    <?php echo esc_html($nombre); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>
                            Solo aparecen propiedades con estatus "Para relacionar" que no están en una operación en proceso o cerrada.
                            Al elegir una, sus datos se cargan en el formulario.
                        </small>
                    </label>

                    <?php if (empty($disponibles)) : ?>
                        <p class="crm-ap-nota">No hay propiedades disponibles en este momento.</p>
                    <?php endif; ?>

                </div>

            </section>

            <!-- 2. DATOS DEL INMUEBLE -->
            <section class="crm-ap-panel">

                <h2><span>2</span> Datos del inmueble</h2>

                <div class="crm-ap-grid crm-ap-grid-3">
                    <?php
                    crm_v3_analisis_campo($datos, 'titulo_inmueble', 'Título del inmueble', array('placeholder' => 'Ej. Terreno con construcción existente', 'clase' => 'crm-ap-span-2'));
                    crm_v3_analisis_campo($datos, 'tipo_propiedad', 'Tipo de propiedad', array('placeholder' => 'Ej. Terreno, Casa'));
                    crm_v3_analisis_campo($datos, 'propietario', 'Presentación para (propietario)', array('placeholder' => 'Nombre del propietario'));
                    crm_v3_analisis_campo($datos, 'fecha', 'Fecha del documento', array('tipo' => 'date'));
                    crm_v3_analisis_campo($datos, 'direccion', 'Dirección o referencia vial', array('placeholder' => 'Ej. Calle Juárez'));
                    crm_v3_analisis_campo($datos, 'colonia', 'Colonia / fraccionamiento');
                    crm_v3_analisis_campo($datos, 'municipio', 'Municipio');
                    crm_v3_analisis_campo($datos, 'estado', 'Estado');
                    crm_v3_analisis_campo($datos, 'superficie_terreno', 'Superficie de terreno', array('tipo' => 'number', 'sufijo' => 'm²'));
                    crm_v3_analisis_campo($datos, 'superficie_construccion', 'Superficie de construcción', array('tipo' => 'number', 'sufijo' => 'm²'));
                    crm_v3_analisis_campo($datos, 'estado_inmueble', 'Estado del inmueble', array('placeholder' => 'Ej. Bueno, Regular'));
                    crm_v3_analisis_campo($datos, 'recamaras', 'Recámaras', array('tipo' => 'number'));
                    crm_v3_analisis_campo($datos, 'banos', 'Baños', array('tipo' => 'number'));
                    crm_v3_analisis_campo($datos, 'cochera', 'Cochera', array('tipo' => 'number'));
                    crm_v3_analisis_campo($datos, 'documentacion', 'Documentación', array('placeholder' => 'Ej. Completa'));
                    ?>
                </div>

                <div class="crm-ap-grid crm-ap-grid-2">
                    <?php
                    crm_v3_analisis_campo($datos, 'configuracion', 'Configuración', array('tipo' => 'textarea', 'filas' => 2, 'placeholder' => 'Ej. Polígono irregular, según la imagen satelital.'));
                    crm_v3_analisis_campo($datos, 'caracteristicas', 'Características visibles', array('tipo' => 'textarea', 'filas' => 2, 'placeholder' => 'Ej. Vegetación y arbolado; una construcción existente.'));
                    crm_v3_analisis_campo($datos, 'entorno', 'Entorno', array('tipo' => 'textarea', 'filas' => 2, 'placeholder' => 'Ej. Viviendas y vialidades en las inmediaciones.'));
                    crm_v3_analisis_campo($datos, 'enfoque', 'Enfoque solicitado por el propietario', array('tipo' => 'textarea', 'filas' => 2, 'placeholder' => 'Ej. Evaluar su comercialización principalmente como terreno.'));
                    ?>
                </div>

                <?php
                crm_v3_analisis_campo($datos, 'descripcion', 'Descripción para el apartado "¿Qué estamos analizando?" (opcional)', array('tipo' => 'textarea', 'filas' => 3, 'ayuda' => 'Si lo dejas vacío, el documento arma una descripción con los datos capturados.'));
                ?>

            </section>

            <!-- 3. IMAGEN -->
            <section class="crm-ap-panel">

                <h2><span>3</span> Imagen principal</h2>

                <div class="crm-ap-imagen">

                    <div class="crm-ap-imagen-vista" id="crm-ap-imagen-vista">
                        <?php if ($imagen) : ?>
                            <img src="<?php echo esc_url($imagen); ?>" alt="">
                        <?php else : ?>
                            <span>Sin imagen</span>
                        <?php endif; ?>
                    </div>

                    <div class="crm-ap-imagen-controles">
                        <input type="hidden" name="analisis[imagen_id]" id="crm-ap-imagen-id" value="<?php echo esc_attr($datos['imagen_id']); ?>">
                        <p>
                            <button type="button" class="crm-ap-btn" id="crm-ap-imagen-elegir">Subir o elegir imagen</button>
                            <button type="button" class="crm-ap-btn crm-ap-btn-texto" id="crm-ap-imagen-quitar">Quitar</button>
                        </p>
                        <small>Puede ser la captura satelital u otra foto. Si la propiedad viene del CRM, se propone su primera foto.</small>
                        <?php crm_v3_analisis_campo($datos, 'imagen_pie', 'Pie de imagen', array('tipo' => 'textarea', 'filas' => 2)); ?>
                    </div>

                </div>

            </section>

            <!-- 4. REFERENCIA ECONÓMICA -->
            <section class="crm-ap-panel">

                <h2><span>4</span> Referencia económica inicial</h2>

                <div class="crm-ap-grid crm-ap-grid-3">
                    <?php
                    crm_v3_analisis_campo($datos, 'valor_catastral', 'Valor catastral', array('tipo' => 'number', 'prefijo' => '$'));
                    crm_v3_analisis_campo($datos, 'incremento', 'Incremento supuesto sobre el catastral', array('tipo' => 'number', 'sufijo' => '%', 'ayuda' => 'Referencia: el valor de mercado suele estar entre 43% y 150% sobre el catastral.'));
                    crm_v3_analisis_campo($datos, 'precio_solicitado', 'Precio que espera el propietario (opcional)', array('tipo' => 'number', 'prefijo' => '$'));
                    ?>
                </div>

                <div class="crm-ap-resultado">
                    <div>
                        <span>Valor comercial resultante</span>
                        <strong id="crm-ap-valor-comercial"><?php echo $calculos['valor_comercial'] !== '' ? esc_html(crm_v3_format_money($calculos['valor_comercial'])) : '—'; ?></strong>
                    </div>
                    <div>
                        <span>Equivalente por m² de terreno</span>
                        <strong id="crm-ap-por-m2"><?php echo $calculos['por_m2'] !== '' ? esc_html(crm_v3_format_money($calculos['por_m2'])) : '—'; ?></strong>
                    </div>
                </div>

                <?php crm_v3_analisis_campo($datos, 'lectura_comercial', 'Lectura comercial (opcional)', array('tipo' => 'textarea', 'filas' => 3, 'ayuda' => 'Si lo dejas vacío, el documento incluye una explicación estándar de que el cálculo es una referencia de trabajo.')); ?>

            </section>

            <!-- 5. MERCADO -->
            <section class="crm-ap-panel">

                <h2><span>5</span> Referencias de mercado</h2>

                <p class="crm-ap-nota">
                    Abre una búsqueda ya filtrada por la zona, revisa los resultados y captura abajo lo que encuentres.
                    Si no hay datos de la zona exacta, usa propiedades parecidas como referencia.
                </p>

                <div class="crm-ap-busquedas" id="crm-ap-busquedas">
                    <?php foreach (crm_v3_analisis_busquedas() as $clave => $busqueda) : ?>
                        <a class="crm-ap-btn" href="#" target="_blank" rel="noopener" data-plantilla="<?php echo esc_attr($busqueda['q']); ?>">
                            <span class="dashicons dashicons-search"></span>
                            <?php echo esc_html($busqueda['nombre']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <table class="crm-ap-filas">
                    <thead>
                        <tr>
                            <th>Fuente y fecha</th>
                            <th>Indicador encontrado</th>
                            <th>Cómo lo utilizaremos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_pad($datos['referencias'], 3, array('fuente' => '', 'indicador' => '', 'uso' => '')) as $i => $fila) : ?>
                            <tr>
                                <td><input type="text" name="analisis[referencias][<?php echo (int) $i; ?>][fuente]" value="<?php echo esc_attr($fila['fuente']); ?>" placeholder="Ej. Lamudi, noviembre 2026"></td>
                                <td><input type="text" name="analisis[referencias][<?php echo (int) $i; ?>][indicador]" value="<?php echo esc_attr($fila['indicador']); ?>" placeholder="Ej. $1,200 MXN/m² en el municipio"></td>
                                <td><input type="text" name="analisis[referencias][<?php echo (int) $i; ?>][uso]" value="<?php echo esc_attr($fila['uso']); ?>"></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php crm_v3_analisis_campo($datos, 'fuentes', 'Fuentes consultadas (una por línea: nombre — dirección web)', array('tipo' => 'textarea', 'filas' => 4, 'placeholder' => "Lamudi – Terrenos en venta en el municipio — https://…\nAyuntamiento – Plan parcial de desarrollo urbano — https://…")); ?>

            </section>

            <!-- 6. ALTERNATIVAS -->
            <section class="crm-ap-panel">

                <h2><span>6</span> Primera lectura de la oportunidad</h2>

                <table class="crm-ap-filas">
                    <thead>
                        <tr>
                            <th>Alternativa de mercado</th>
                            <th>Cómo se podría presentar</th>
                            <th>Qué debemos comprobar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_pad($datos['alternativas'], 3, array('nombre' => '', 'presentacion' => '', 'comprobar' => '')) as $i => $fila) : ?>
                            <tr>
                                <td><input type="text" name="analisis[alternativas][<?php echo (int) $i; ?>][nombre]" value="<?php echo esc_attr($fila['nombre']); ?>"></td>
                                <td><input type="text" name="analisis[alternativas][<?php echo (int) $i; ?>][presentacion]" value="<?php echo esc_attr($fila['presentacion']); ?>"></td>
                                <td><input type="text" name="analisis[alternativas][<?php echo (int) $i; ?>][comprobar]" value="<?php echo esc_attr($fila['comprobar']); ?>"></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <p class="crm-ap-nota">Una fila sin nombre no aparece en el documento.</p>

            </section>

            <!-- 7. CIERRE -->
            <section class="crm-ap-panel">

                <h2><span>7</span> Recomendación y siguiente paso</h2>

                <div class="crm-ap-grid crm-ap-grid-2">
                    <?php
                    crm_v3_analisis_campo($datos, 'recomendacion', 'Nuestra recomendación inicial', array('tipo' => 'textarea', 'filas' => 5));
                    crm_v3_analisis_campo($datos, 'siguiente_paso', 'Siguiente paso propuesto', array('tipo' => 'textarea', 'filas' => 5));
                    ?>
                </div>

                <p class="crm-ap-nota">
                    Los apartados de servicios, verificaciones indispensables y entregables son textos fijos del documento.
                </p>

            </section>

            <div class="crm-ap-barra">
                <a href="<?php echo esc_url(admin_url('admin.php?page=crm-analisis-preliminar')); ?>">Cancelar</a>
                <button type="submit" class="crm-ap-btn crm-ap-btn-primario">Guardar reporte</button>
            </div>

        </form>

    </div>

    <?php
}
