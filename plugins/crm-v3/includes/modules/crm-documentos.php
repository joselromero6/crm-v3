<?php
/**
 * ============================================================
 * DOCUMENTOS PARA PDF — ESTILO COMÚN
 * ============================================================
 *
 * Estilos que comparten los documentos imprimibles del CRM
 * (Análisis preliminar y Ficha técnica): tipografías, colores,
 * encabezado y pie que se repiten en cada hoja, tablas y avisos.
 * ============================================================
 */

if (!defined('ABSPATH')) {
    exit;
}


/**
 * Imprime las tipografías y la hoja de estilos dentro de <head>.
 */
function crm_v3_documento_cabeza_estilos($extra = '') {

    ?>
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
<?php echo $extra; // CSS propio de cada documento, escrito en el código ?>
</style>
    <?php
}
