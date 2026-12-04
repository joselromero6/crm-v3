<?php
/**
 * ============================================================
 * ANÁLISIS PRELIMINAR — DOCUMENTO PARA PDF
 * ============================================================
 *
 * Página independiente (sin el menú de WordPress) con el documento
 * listo para imprimir. El botón "Guardar como PDF" abre el cuadro de
 * impresión del navegador, donde se elige "Guardar como PDF".
 *
 * El encabezado y el pie se repiten en cada hoja.
 * ============================================================
 */

if (!defined('ABSPATH')) {
    exit;
}


/**
 * Valor para el documento, o "Por confirmar" si está vacío.
 */
function crm_v3_doc_valor($valor, $formato = 'texto') {

    if ($valor === '' || $valor === null) {
        return '<span class="pc">Por confirmar</span>';
    }

    switch ($formato) {

        case 'dinero':
            $valor = crm_v3_analisis_numero($valor);
            return $valor === ''
                ? '<span class="pc">Por confirmar</span>'
                : esc_html('$' . number_format($valor, 2) . ' MXN');

        case 'm2':
            $valor = crm_v3_analisis_numero($valor);
            return $valor === ''
                ? '<span class="pc">Por confirmar</span>'
                : esc_html(number_format($valor, $valor == floor($valor) ? 0 : 2) . ' m²');

        case 'porcentaje':
            $valor = crm_v3_analisis_numero($valor);
            return $valor === ''
                ? '<span class="pc">Por confirmar</span>'
                : esc_html(rtrim(rtrim(number_format($valor, 2), '0'), '.') . '%');
    }

    return nl2br(esc_html($valor));
}


/**
 * Texto con enlaces (para la lista de fuentes).
 */
function crm_v3_doc_enlazar($texto) {

    return make_clickable(esc_html($texto));
}


function crm_v3_analisis_documento() {

    if (!current_user_can('manage_options')) {
        wp_die('No tienes permisos para ver este documento.');
    }

    $analisis_id = isset($_GET['analisis']) ? absint($_GET['analisis']) : 0;

    if (!$analisis_id || get_post_type($analisis_id) !== 'crm_analisis') {
        wp_die('Este reporte no existe.');
    }

    $d        = crm_v3_analisis_datos($analisis_id);
    $calculos = crm_v3_analisis_calculos($d);
    $empresa  = crm_v3_analisis_empresa();

    $hipotetico = $d['modo'] !== 'crm';

    $tipo_doc = $hipotetico ? 'Reporte hipotético' : 'Análisis preliminar';

    $ubicacion = implode(', ', array_filter(array($d['colonia'], $d['municipio'], $d['estado'])));

    $titulo_inmueble = $d['titulo_inmueble'] !== '' ? $d['titulo_inmueble'] : 'Inmueble en análisis';

    $fecha = $d['fecha'] !== '' ? $d['fecha'] : wp_date('Y-m-d');
    $meses = array(1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre');
    $marca = strtotime($fecha . ' 12:00:00');
    $fecha_larga = $marca
        ? (int) date('j', $marca) . ' de ' . $meses[(int) date('n', $marca)] . ' de ' . date('Y', $marca)
        : '';

    $imagen = $d['imagen_id'] ? wp_get_attachment_image_url($d['imagen_id'], 'large') : '';

    // Descripción del apartado 1.
    $descripcion = trim($d['descripcion']);

    if ($descripcion === '') {

        $partes = 'Estamos analizando ' . ($d['tipo_propiedad'] !== '' ? 'un inmueble de tipo ' . mb_strtolower($d['tipo_propiedad']) : 'un inmueble');

        if ($ubicacion !== '') {
            $partes .= ' ubicado en ' . $ubicacion;
        }

        $terreno = crm_v3_analisis_numero($d['superficie_terreno']);
        $constr  = crm_v3_analisis_numero($d['superficie_construccion']);

        if ($terreno !== '') {
            $partes .= ', con una superficie de terreno aproximada de ' . number_format($terreno) . ' m²';
        }

        if ($constr !== '') {
            $partes .= ($terreno !== '' ? ' y ' : ', con ') . number_format($constr) . ' m² de construcción';
        }

        $descripcion = $partes . '. Con la información inicial, consideramos conveniente estudiar más de una forma de comercialización antes de definir cómo presentarlo al mercado.';
    }

    // Datos preliminares (apartado 1).
    $filas_datos = array(
        'Ubicación'   => trim($ubicacion . ($d['direccion'] !== '' ? '. Referencia: ' . $d['direccion'] : '')),
        'Tipo de inmueble' => $d['tipo_propiedad'],
        'Superficie de terreno' => array($d['superficie_terreno'], 'm2'),
        'Superficie de construcción' => array($d['superficie_construccion'], 'm2'),
    );

    foreach (array('recamaras' => 'Recámaras', 'banos' => 'Baños', 'cochera' => 'Cochera') as $campo => $nombre) {
        if ($d[$campo] !== '' && $d[$campo] !== null) {
            $filas_datos[$nombre] = $d[$campo];
        }
    }

    $filas_datos += array(
        'Estado del inmueble'   => $d['estado_inmueble'],
        'Documentación'         => $d['documentacion'],
        'Configuración'         => $d['configuracion'],
        'Características visibles' => $d['caracteristicas'],
        'Entorno'               => $d['entorno'],
        'Enfoque solicitado por el propietario' => $d['enfoque'],
    );

    $alternativas = array_filter($d['alternativas'], function ($fila) {
        return trim($fila['nombre']) !== '';
    });

    $referencias = array_filter($d['referencias'], function ($fila) {
        return trim($fila['fuente']) !== '' || trim($fila['indicador']) !== '';
    });

    $fuentes = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $d['fuentes'])));

    $lectura = trim($d['lectura_comercial']);

    if ($lectura === '') {

        $lectura = ($calculos['valor_comercial'] !== ''
            ? 'El cálculo de $' . number_format($calculos['valor_comercial'], 2) . ' MXN es una referencia de trabajo derivada de los datos recibidos. '
            : 'El escenario económico es una referencia de trabajo derivada de los datos recibidos. ')
            . 'No confirma el valor de mercado ni representa un precio recomendado de salida. Antes de proponer un precio será necesario comprobar si el valor catastral incluye terreno y construcción, medir la superficie y contrastar el inmueble con propiedades comparables.';
    }

    $servicios = array(
        array('Diagnóstico del inmueble', 'Revisión documental inicial, ubicación, superficie, construcción, accesos, servicios y características físicas.', 'Descripción confiable de lo que se ofrece y detección de pendientes.'),
        array('Análisis jurídico y urbano', 'Revisión del régimen de propiedad y gestión de información sobre uso de suelo, densidad, restricciones y posibilidades de subdivisión.', 'Identificación de usos que pueden promoverse y de los que requieren autorización.'),
        array('Estudio de mercado y precio', 'Búsqueda de comparables, análisis de oferta, atributos, competencia y escenarios de precio.', 'Rango de valor sustentado y recomendación de precio de salida y negociación.'),
        array('Definición del producto inmobiliario', 'Evaluación de los distintos enfoques de comercialización del inmueble.', 'Selección del posicionamiento comercial más conveniente, o de estrategias paralelas.'),
        array('Preparación comercial', 'Integración de ficha definitiva, fotografías, material de presentación, descripción y documentación para interesados.', 'Presentación profesional y consistente del inmueble.'),
        array('Comercialización y seguimiento', 'Difusión dirigida, atención a prospectos, precalificación, visitas, retroalimentación y seguimiento de negociación.', 'Proceso ordenado para acercar la propiedad a compradores potenciales.'),
    );

    $verificaciones = array(
        'Escritura y confirmación del régimen de propiedad; revisión de gravámenes y situación jurídica.',
        'Cuenta predial, valor catastral actualizado y desglose de terreno y construcción, si está disponible.',
        'Levantamiento topográfico para confirmar superficie, medidas, colindancias, frente y accesos.',
        'Ubicación exacta y correspondencia entre la imagen de referencia y el predio documentado.',
        'Dictamen o certificación municipal de trazo, usos y destinos específicos del suelo.',
        'Densidad, COS, CUS, restricciones, servidumbres y posibilidad legal de subdivisión o régimen en condominio.',
        'Factibilidad y disponibilidad de agua, drenaje, electricidad y demás infraestructura.',
        'Revisión de la construcción existente, arbolado, pendientes, escurrimientos y posibles restricciones ambientales.',
        'Investigación de comparables específicos y, cuando sea posible, referencias de operaciones efectivamente cerradas.',
    );

    $entregables = array(
        'Ficha técnica definitiva con datos verificados.',
        'Análisis comparativo de mercado y rango de valor sustentado.',
        'Recomendación de precio de salida y margen de negociación.',
        'Evaluación de los perfiles de comprador y estrategia de posicionamiento.',
        'Análisis preliminar de aprovechamiento para inversionistas, sujeto a la normativa aplicable.',
        'Material comercial para presentar el inmueble y dar seguimiento a interesados.',
    );

    $nombre_archivo = $tipo_doc . ' - ' . $titulo_inmueble . ($d['municipio'] !== '' ? ' - ' . $d['municipio'] : '');

    nocache_headers();
    header('Content-Type: text/html; charset=utf-8');

    ?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html($nombre_archivo); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
<style>
:root {
    --tinta: #1c2733;
    --marino: #16324a;
    --marino-2: #24506f;
    --oro: #a8864f;
    --oro-claro: #f6f0e4;
    --gris: #5d6b78;
    --linea: #d9e0e6;
    --fondo: #f4f6f8;
    --ambar: #fff6e0;
    --ambar-borde: #e2c06d;
}

* { box-sizing: border-box; }

html { background: #e9edf1; }

body {
    margin: 0;
    color: var(--tinta);
    font-family: "Source Sans 3", "Segoe UI", Arial, sans-serif;
    font-size: 10pt;
    line-height: 1.45;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

/* ---------- Barra (solo pantalla) ---------- */
.barra {
    position: sticky;
    top: 0;
    z-index: 10;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 20px;
    background: var(--marino);
    color: #fff;
    font-size: 13px;
}
.barra a { color: #fff; }
.barra button {
    padding: 8px 16px;
    border: 0;
    border-radius: 6px;
    background: var(--oro);
    color: #fff;
    font: 600 13px "Source Sans 3", Arial, sans-serif;
    cursor: pointer;
}
.barra small { opacity: .8; }

/* ---------- Hoja ---------- */
.hoja {
    width: 216mm;
    margin: 24px auto;
    padding: 14mm 17mm;
    background: #fff;
    box-shadow: 0 6px 30px rgba(20, 40, 60, .15);
}

.marco { width: 100%; border-collapse: collapse; }
.marco > thead > tr > td,
.marco > tfoot > tr > td { padding: 0; }

/* Encabezado que se repite */
.cabecera {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 8px;
    margin-bottom: 18px;
    border-bottom: 1.5px solid var(--oro);
}
.cabecera img { height: 15mm; }
.cabecera-texto { text-align: right; line-height: 1.3; }
.cabecera-texto b {
    display: block;
    color: var(--marino);
    font-size: 8.5pt;
    letter-spacing: .14em;
    text-transform: uppercase;
}
.cabecera-texto span { color: var(--gris); font-size: 8pt; }

/* Pie que se repite */
.pie {
    display: flex;
    justify-content: space-between;
    margin-top: 16px;
    padding-top: 7px;
    border-top: 1px solid var(--linea);
    color: var(--gris);
    font-size: 7.5pt;
}

/* ---------- Portada ---------- */
.portada { text-align: center; margin: 6px 0 18px; }
.portada .eyebrow {
    color: var(--oro);
    font-size: 8.5pt;
    font-weight: 700;
    letter-spacing: .22em;
    text-transform: uppercase;
}
.portada h1 {
    margin: 8px 0 6px;
    color: var(--marino);
    font-family: "Cormorant Garamond", Georgia, serif;
    font-size: 27pt;
    font-weight: 700;
    line-height: 1.08;
}
.portada .inmueble {
    margin: 0;
    color: var(--marino-2);
    font-size: 13pt;
    font-weight: 600;
}
.portada .lugar { margin: 2px 0 0; color: var(--gris); }
.portada .para {
    display: inline-block;
    margin-top: 10px;
    padding: 4px 14px;
    border: 1px solid var(--linea);
    border-radius: 20px;
    color: var(--gris);
    font-size: 9pt;
}

/* ---------- Avisos ---------- */
.alcance {
    margin: 14px 0 16px;
    padding: 11px 14px;
    border-left: 4px solid var(--ambar-borde);
    background: var(--ambar);
    font-size: 9.5pt;
}
.alcance b {
    display: block;
    margin-bottom: 3px;
    color: #8a6100;
    font-size: 8.5pt;
    letter-spacing: .08em;
    text-transform: uppercase;
}
.alcance.crm { border-left-color: var(--marino-2); background: #eef4f8; }
.alcance.crm b { color: var(--marino-2); }

.destacado {
    margin: 12px 0;
    padding: 12px 15px;
    border-radius: 6px;
    background: var(--oro-claro);
    font-size: 9.5pt;
}
.destacado b {
    display: block;
    margin-bottom: 3px;
    color: var(--oro);
    font-size: 8.5pt;
    letter-spacing: .1em;
    text-transform: uppercase;
}

.siguiente {
    margin: 16px 0;
    padding: 16px 18px;
    border-radius: 8px;
    background: var(--marino);
    color: #fff;
}
.siguiente b {
    display: block;
    margin-bottom: 4px;
    color: #e6cf9f;
    font-size: 8.5pt;
    letter-spacing: .14em;
    text-transform: uppercase;
}

/* ---------- Imagen ---------- */
figure { margin: 0 0 16px; text-align: center; }
figure img {
    display: block;
    width: 100%;
    max-height: 95mm;
    object-fit: cover;
    border-radius: 6px;
}
figcaption { margin-top: 5px; color: var(--gris); font-size: 8pt; font-style: italic; }

/* ---------- Títulos ---------- */
h2 {
    display: flex;
    align-items: baseline;
    gap: 10px;
    margin: 16px 0 7px;
    color: var(--marino);
    font-family: "Cormorant Garamond", Georgia, serif;
    font-size: 17pt;
    font-weight: 700;
    line-height: 1.15;
    break-after: avoid;
    page-break-after: avoid;
}
h2 span {
    color: var(--oro);
    font-family: "Source Sans 3", Arial, sans-serif;
    font-size: 10pt;
    font-weight: 700;
    letter-spacing: .08em;
}
p { margin: 0 0 8px; }

/* ---------- Tablas ---------- */
table.datos {
    width: 100%;
    margin: 8px 0 10px;
    border-collapse: collapse;
    font-size: 9pt;
}
table.datos th {
    padding: 7px 9px;
    background: var(--marino);
    color: #fff;
    font-weight: 600;
    text-align: left;
}
table.datos td {
    padding: 5px 9px;
    border-bottom: 1px solid var(--linea);
    vertical-align: top;
}
table.datos tr:nth-child(even) td { background: var(--fondo); }
table.datos td:first-child { color: var(--marino); font-weight: 600; }
table.datos tr.total td { background: var(--oro-claro); font-weight: 700; }
table.datos tr { break-inside: avoid; page-break-inside: avoid; }

.pc { color: #9aa6b2; font-style: italic; }

ul.lista { margin: 4px 0 10px; padding-left: 18px; }
ul.lista li { margin-bottom: 2px; }
ul.lista li::marker { color: var(--oro); }

.fuentes { font-size: 8.5pt; word-break: break-word; }
.fuentes a { color: var(--marino-2); }

.nota {
    margin-top: 12px;
    padding-top: 8px;
    border-top: 1px solid var(--linea);
    color: var(--gris);
    font-size: 8pt;
}

.contacto {
    display: flex;
    align-items: center;
    gap: 18px;
    margin-top: 18px;
    padding: 14px 18px;
    border: 1px solid var(--linea);
    border-radius: 8px;
    break-inside: avoid;
    page-break-inside: avoid;
}
.contacto img { height: 18mm; }
.contacto b { display: block; color: var(--marino); font-size: 11pt; }
.contacto span { display: block; color: var(--gris); font-size: 9pt; }

.bloque { break-inside: avoid; page-break-inside: avoid; }

/* ---------- Impresión ---------- */
@page { size: letter; margin: 12mm 15mm; }

@media print {
    html, body { background: #fff; }
    .barra { display: none; }
    .hoja { width: auto; margin: 0; padding: 0; box-shadow: none; }
    a { color: inherit; text-decoration: none; }
}
</style>
</head>
<body>

<div class="barra">
    <span>
        <strong><?php echo esc_html($tipo_doc); ?></strong>
        <small> · En el cuadro de impresión elige <b>Guardar como PDF</b>, tamaño Carta, y activa "Gráficos de fondo".</small>
    </span>
    <span>
        <a href="<?php echo esc_url(admin_url('admin.php?page=crm-analisis-preliminar&analisis=' . $analisis_id)); ?>">Editar</a>
        &nbsp;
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
        <span><?php echo esc_html($tipo_doc . ' para el propietario · ' . $fecha_larga); ?></span>
        <span><?php echo esc_html($empresa['nombre'] . ' · ' . $empresa['telefono']); ?></span>
    </div>
</td></tr></tfoot>

<tbody><tr><td>

    <!-- PORTADA -->
    <div class="portada">
        <div class="eyebrow"><?php echo esc_html($tipo_doc); ?></div>
        <h1>Propuesta de análisis<br>y comercialización inmobiliaria</h1>
        <p class="inmueble"><?php echo esc_html($titulo_inmueble); ?></p>
        <?php if ($ubicacion !== '') : ?>
            <p class="lugar"><?php echo esc_html($ubicacion); ?></p>
        <?php endif; ?>
        <?php if ($d['propietario'] !== '') : ?>
            <span class="para">Preparado para <?php echo esc_html($d['propietario']); ?> · <?php echo esc_html($fecha_larga); ?></span>
        <?php else : ?>
            <span class="para"><?php echo esc_html($fecha_larga); ?></span>
        <?php endif; ?>
    </div>

    <?php if ($hipotetico) : ?>
        <div class="alcance">
            <b>Alcance de esta presentación — información hipotética</b>
            Este documento presenta una primera lectura comercial elaborada con los datos preliminares proporcionados por el propietario y la información disponible. Las superficies, valores, características y referencias aún no han sido comprobados. Se utilizan únicamente para mostrar el enfoque de análisis y la estrategia de comercialización que se propone desarrollar.
        </div>
    <?php else : ?>
        <div class="alcance crm">
            <b>Alcance de este análisis — datos preliminares</b>
            Este documento presenta una primera lectura comercial elaborada con la información registrada del inmueble. Los datos deberán verificarse documental y físicamente antes de utilizarse en publicidad o negociación.
        </div>
    <?php endif; ?>

    <?php if ($imagen) : ?>
        <figure>
            <img src="<?php echo esc_url($imagen); ?>" alt="">
            <?php if ($d['imagen_pie'] !== '') : ?>
                <figcaption><?php echo esc_html($d['imagen_pie']); ?></figcaption>
            <?php endif; ?>
        </figure>
    <?php endif; ?>

    <!-- 1 -->
    <h2><span>01</span> ¿Qué estamos analizando?</h2>
    <p><?php echo nl2br(esc_html($descripcion)); ?></p>

    <table class="datos">
        <thead><tr><th style="width:34%">Dato preliminar</th><th>Información recibida / observada</th></tr></thead>
        <tbody>
            <?php foreach ($filas_datos as $nombre => $valor) : ?>
                <?php $formato = is_array($valor) ? $valor[1] : 'texto'; $valor = is_array($valor) ? $valor[0] : $valor; ?>
                <tr>
                    <td><?php echo esc_html($nombre); ?></td>
                    <td><?php echo crm_v3_doc_valor($valor, $formato); // phpcs:ignore -- ya escapado ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- 2 -->
    <?php if (!empty($alternativas)) : ?>
        <div class="bloque">
            <h2><span>02</span> Primera lectura de la oportunidad</h2>
            <p>No partimos de la idea de que exista una sola forma correcta de venderlo: primero analizaremos qué uso puede darle mayor atractivo comercial y qué condiciones reales tiene el inmueble.</p>

        <table class="datos">
            <thead><tr><th style="width:24%">Alternativa de mercado</th><th>Cómo se podría presentar</th><th>Qué debemos comprobar</th></tr></thead>
            <tbody>
                <?php foreach ($alternativas as $fila) : ?>
                    <tr>
                        <td><?php echo esc_html($fila['nombre']); ?></td>
                        <td><?php echo crm_v3_doc_valor($fila['presentacion']); ?></td>
                        <td><?php echo crm_v3_doc_valor($fila['comprobar']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>

    <?php endif; ?>

    <!-- 3 -->
    <div class="bloque">
        <h2><span>03</span> Referencia económica inicial</h2>
        <p>
            <?php if ($hipotetico) : ?>
                Utilizamos la información recibida para construir un primer escenario de análisis, no como una conclusión de valuación.
            <?php else : ?>
                Con los valores registrados construimos un primer escenario de análisis, que no sustituye un avalúo.
            <?php endif; ?>
        </p>

        <table class="datos">
            <thead><tr><th style="width:50%">Concepto</th><th>Escenario <?php echo $hipotetico ? 'hipotético' : 'preliminar'; ?></th></tr></thead>
            <tbody>
                <tr><td>Valor catastral</td><td><?php echo crm_v3_doc_valor($d['valor_catastral'], 'dinero'); ?></td></tr>
                <tr><td>Incremento supuesto sobre el catastral</td><td><?php echo crm_v3_doc_valor($d['incremento'], 'porcentaje'); ?></td></tr>
                <tr class="total"><td>Valor comercial resultante del cálculo</td><td><?php echo crm_v3_doc_valor($calculos['valor_comercial'], 'dinero'); ?></td></tr>
                <tr><td>Superficie de terreno considerada</td><td><?php echo crm_v3_doc_valor($d['superficie_terreno'], 'm2'); ?></td></tr>
                <tr><td>Equivalente por m² de terreno</td><td><?php echo crm_v3_doc_valor($calculos['por_m2'], 'dinero'); ?></td></tr>
                <?php if ($d['precio_solicitado'] !== '') : ?>
                    <tr><td>Precio que espera el propietario</td><td><?php echo crm_v3_doc_valor($d['precio_solicitado'], 'dinero'); ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="destacado">
            <b>Lectura comercial</b>
            <?php echo nl2br(esc_html($lectura)); ?>
        </div>
    </div>

    <!-- 4 -->
    <div class="bloque">
        <h2><span>04</span> Qué estamos investigando del mercado</h2>
        <p>Como primera aproximación revisamos indicadores públicos de oferta. Las publicaciones y estadísticas suelen mostrar diferencias importantes, por lo que no basta con aplicar un promedio general: es necesario comparar inmuebles semejantes por ubicación, superficie, régimen de propiedad, servicios y uso permitido.</p>

    <table class="datos">
        <thead><tr><th style="width:26%">Referencia pública</th><th>Indicador publicado</th><th>Cómo lo utilizaremos</th></tr></thead>
        <tbody>
            <?php if (empty($referencias)) : ?>
                <tr><td><span class="pc">Por confirmar</span></td><td><span class="pc">Por confirmar</span></td><td>Se integrarán referencias de oferta comparables de la zona.</td></tr>
            <?php else : ?>
                <?php foreach ($referencias as $fila) : ?>
                    <tr>
                        <td><?php echo crm_v3_doc_valor($fila['fuente']); ?></td>
                        <td><?php echo crm_v3_doc_valor($fila['indicador']); ?></td>
                        <td><?php echo crm_v3_doc_valor($fila['uso']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <p style="font-size:9pt"><b>Importante:</b> estos indicadores son generales y no necesariamente corresponden a la microzona del inmueble. No se consideran comparables directos ni permiten concluir que el inmueble vale más o menos que el escenario <?php echo $hipotetico ? 'hipotético' : 'preliminar'; ?>.</p>
    </div>

    <!-- 5 -->
    <div class="bloque">
        <h2><span>05</span> Servicios y trabajo que proponemos desarrollar</h2>
        <p>El servicio consiste en preparar la propiedad para salir al mercado con una estrategia sustentada, identificando sus atributos, limitaciones, compradores adecuados y precio de comercialización.</p>

    <table class="datos">
        <thead><tr><th style="width:24%">Etapa</th><th>Trabajo a realizar</th><th style="width:32%">Resultado para el propietario</th></tr></thead>
        <tbody>
            <?php foreach ($servicios as $i => $fila) : ?>
                <tr>
                    <td><?php echo esc_html(($i + 1) . '. ' . $fila[0]); ?></td>
                    <td><?php echo esc_html($fila[1]); ?></td>
                    <td><?php echo esc_html($fila[2]); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <!-- 6 -->
    <div class="bloque">
        <h2><span>06</span> Verificaciones indispensables antes de fijar precio</h2>
        <ul class="lista">
            <?php foreach ($verificaciones as $linea) : ?>
                <li><?php echo esc_html($linea); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- 7 -->
    <div class="bloque">
        <h2><span>07</span> Qué recibirá el propietario</h2>
        <ul class="lista">
            <?php foreach ($entregables as $linea) : ?>
                <li><?php echo esc_html($linea); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- 8 -->
    <div class="bloque">
        <h2><span>08</span> Nuestra recomendación inicial</h2>
        <p><?php echo nl2br(esc_html($d['recomendacion'])); ?></p>
    </div>

    <div class="siguiente bloque">
        <b>Siguiente paso propuesto</b>
        <?php echo nl2br(esc_html($d['siguiente_paso'])); ?>
    </div>

    <?php if (!empty($fuentes)) : ?>
        <div class="bloque">
            <h2><span>—</span> Fuentes públicas de consulta</h2>
            <ul class="lista fuentes">
                <?php foreach ($fuentes as $linea) : ?>
                    <li><?php echo crm_v3_doc_enlazar($linea); ?></li>
                <?php endforeach; ?>
            </ul>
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
        <b>Nota de alcance.</b> Esta presentación describe un enfoque de trabajo y una evaluación preliminar. No constituye avalúo, dictamen de uso de suelo, opinión jurídica, autorización de construcción ni garantía de venta. Los datos <?php echo $hipotetico ? 'hipotéticos' : 'preliminares'; ?> deberán sustituirse por información documental y verificaciones técnicas antes de utilizarse en publicidad o negociación.
    </p>

</td></tr></tbody>
</table>
</div>

</body>
</html>
    <?php

    exit;
}

add_action('admin_post_crm_v3_analisis_documento', 'crm_v3_analisis_documento');
