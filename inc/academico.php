<?php
/** Funciones académicas compartidas por inscripciones, kardex y reportes. */

function docs_chips(array $r): string
{
    $h = '';
    foreach (['doc_secundaria' => 'Secundaria', 'doc_curp' => 'CURP', 'doc_ine' => 'INE'] as $k => $l) $h .= '<span class="tag ' . ($r[$k] ? 'tag-ok' : 'tag-bad') . ' me-1">' . ($r[$k] ? '✓ ' : '') . $l . '</span>';
    return $h;
}
function tag_estado(string $t): string
{
    $c = ['Listo para examen' => 'ok', 'Faltan documentos' => 'bad', 'Guía pendiente' => 'warn', 'Baja' => 'bad', 'Concluida' => 'mute'][$t] ?? 'mute';
    return '<span class="tag tag-' . $c . '">' . e($t) . '</span>';
}
function insc_estado_txt(array $r): string
{
    $docs = $r['doc_secundaria'] && $r['doc_curp'] && $r['doc_ine'];
    if ($r['estado'] !== 'Activa') return $r['estado'];
    if (!$docs) return 'Faltan documentos';
    if (!$r['guia_completa']) return 'Guía pendiente';
    return 'Listo para examen';
}
