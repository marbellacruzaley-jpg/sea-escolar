<?php
/** Kardex estudiantil: historial completo del alumno (inscripciones, asistencia, calificaciones, examen oficial y pagos). */
require_perm('kardex');
$id = (int)g('id');
$a = g('a', 'lista');

function kardex_datos(int $id): ?array
{
    $e = one('SELECT * FROM estudiantes WHERE id=?', [$id]);
    if (!$e) return null;
    $ins = all('SELECT i.*, g.nombre grupo, g.fecha_inicio, COALESCE(i.fecha_examen,g.fecha_examen) examen, p.nombre programa, p.id programa_id FROM inscripciones i JOIN grupos g ON g.id=i.grupo_id JOIN programas p ON p.id=g.programa_id WHERE i.estudiante_id=? ORDER BY i.fecha DESC', [$id]);
    foreach ($ins as &$i) {
        $i['asis'] = one('SELECT COUNT(*) total, COALESCE(SUM(a.presente),0) pres FROM sesiones s LEFT JOIN asistencias a ON a.sesion_id=s.id AND a.inscripcion_id=? WHERE s.grupo_id=?', [$i['id'], $i['grupo_id']]);
        $i['evals'] = all('SELECT ev.nombre, ev.tipo, ev.fecha, ev.valor_max, m.nombre materia, c.calificacion FROM evaluaciones ev LEFT JOIN materias m ON m.id=ev.materia_id LEFT JOIN calificaciones c ON c.evaluacion_id=ev.id AND c.inscripcion_id=? WHERE ev.grupo_id=? ORDER BY ev.fecha', [$i['id'], $i['grupo_id']]);
        $i['oficial'] = all('SELECT * FROM examenes_oficiales WHERE inscripcion_id=? ORDER BY fecha DESC', [$i['id']]);
        $i['saldo'] = saldo_inscripcion((int)$i['id']);
        $i['doc_secundaria'] = $e['doc_secundaria']; $i['doc_curp'] = $e['doc_curp']; $i['doc_ine'] = $e['doc_ine'];
        $n = 0; $s = 0;
        foreach ($i['evals'] as $ev) if ($ev['calificacion'] !== null) { $s += $ev['calificacion'] / $ev['valor_max'] * 10; $n++; }
        $i['promedio'] = $n ? round($s / $n, 1) : null;
    }
    unset($i);
    return [$e, $ins];
}

if ($a === 'imprimir' && $id) {
    $k = kardex_datos($id);
    if (!$k) exit('No existe');
    [$e, $ins] = $k;
    $inst = institucion();
    $verPagos = can('pagos');
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Kardex ' . e($e['matricula']) . '</title><link rel="stylesheet" href="assets/print.css"><style>@page{size:letter;margin:14mm}h2{font-size:14px;margin:16px 0 6px;color:#1c5546}</style></head><body><div class="tools"><button onclick="window.print()">Imprimir / Guardar como PDF</button><a href="javascript:history.back()">Volver</a></div>
<header class="ph"><img src="assets/logo-sea.svg" alt=""><div><b>' . e($inst['nombre']) . '</b><span>Kardex estudiantil</span></div><small>Generado: ' . e(fdate(hoy())) . '</small></header>
<h1>' . e(nombre_completo($e)) . '</h1><p class="sub">Matrícula ' . e($e['matricula']) . ' · CURP ' . e($e['curp'] ?: '—') . ' · Tel. ' . e($e['telefono'] ?: '—') . ' · Estado: ' . e($e['estado']) . '</p>
<table><tr><th>Certificado de secundaria</th><th>CURP</th><th>INE</th></tr><tr><td>' . ($e['doc_secundaria'] ? 'Entregado' : 'Pendiente') . '</td><td>' . ($e['doc_curp'] ? 'Entregado' : 'Pendiente') . '</td><td>' . ($e['doc_ine'] ? 'Entregado' : 'Pendiente') . '</td></tr></table>';
    foreach ($ins as $i) {
        echo '<h2>' . e($i['programa']) . ' · ' . e($i['grupo']) . '</h2><table><tr><th>Folio</th><th>Inscripción</th><th>Estado</th><th>Guía</th><th>Asistencia</th><th>Promedio interno</th><th>Examen</th>' . ($verPagos ? '<th>Saldo</th>' : '') . '</tr><tr><td>' . e($i['folio']) . '</td><td>' . e(fdate($i['fecha'])) . '</td><td>' . e($i['estado']) . '</td><td>' . ($i['guia_completa'] ? 'Completa' : 'Pendiente') . '</td><td>' . (int)$i['asis']['pres'] . ' / ' . (int)$i['asis']['total'] . '</td><td>' . ($i['promedio'] ?? '—') . '</td><td>' . e($i['examen'] ? fdate($i['examen']) : 'Por definir') . '</td>' . ($verPagos ? '<td>' . money($i['saldo']['saldo']) . '</td>' : '') . '</tr></table>';
        if ($i['evals']) {
            echo '<table style="margin-top:6px"><tr><th>Evaluación</th><th>Tipo</th><th>Materia</th><th>Fecha</th><th>Calificación</th></tr>';
            foreach ($i['evals'] as $ev) echo '<tr><td>' . e($ev['nombre']) . '</td><td>' . e($ev['tipo']) . '</td><td>' . e($ev['materia'] ?? 'General') . '</td><td>' . e(fdate($ev['fecha'])) . '</td><td>' . ($ev['calificacion'] === null ? '—' : e((float)$ev['calificacion']) . ' / ' . e((float)$ev['valor_max'])) . '</td></tr>';
            echo '</table>';
        }
        foreach ($i['oficial'] as $o) echo '<p>Examen oficial: ' . e(fdate($o['fecha'])) . ' · ' . e($o['sede']) . ' · <b>' . e($o['resultado']) . '</b>' . ($o['puntaje'] ? ' · Puntaje ' . e($o['puntaje']) : '') . '</p>';
    }
    if (!$ins) echo '<p>Sin inscripciones registradas.</p>';
    echo '<div class="firma"><div>Control escolar</div><div>Sello</div></div></body></html>';
    exit;
}

if (!$id) {
    layout_start('Kardex estudiantil', 'kardex');
    $rows = g('q') !== '' ? all(str_replace('LIKE', sql_like(), "SELECT id, matricula, nombre, apellidos, curp, estado FROM estudiantes WHERE nombre LIKE ? OR apellidos LIKE ? OR curp LIKE ? OR matricula LIKE ? OR CONCAT(nombre,' ',apellidos) LIKE ? ORDER BY apellidos, nombre LIMIT 30"), array_fill(0, 5, '%' . g('q') . '%')) : [];
    echo '<div class="card card-sea form-card"><div class="card-body"><form method="get" class="d-flex gap-2"><input type="hidden" name="m" value="kardex"><input class="form-control form-control-lg" name="q" value="' . e(g('q')) . '" placeholder="Busca por nombre, apellidos, CURP o matrícula" autofocus><button class="btn btn-sea px-4">Buscar</button></form>';
    if (g('q') !== '') {
        echo '<div class="list-group mt-3">';
        foreach ($rows as $r) echo '<a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="' . e(url('kardex', 'lista', ['id' => $r['id']])) . '"><span><b>' . e(nombre_completo($r)) . '</b> <small class="text-muted">' . e($r['matricula'] . ' · ' . ($r['curp'] ?? '')) . '</small></span>' . badge($r['estado']) . '</a>';
        if (!$rows) echo '<div class="text-muted">No se encontraron estudiantes.</div>';
        echo '</div>';
    }
    echo '</div></div>';
    layout_end();
    exit;
}

$k = kardex_datos($id);
if (!$k) { flash('El estudiante no existe.', 'warning'); redirect(url('kardex')); }
[$e, $ins] = $k;
$acc = '<a class="btn btn-outline-sea" target="_blank" href="' . e(url('kardex', 'imprimir', ['id' => $id])) . '"><i class="bi bi-file-earmark-pdf"></i> PDF</a>' . (can('estudiantes', 'editar') ? '<a class="btn btn-outline-sea" href="' . e(url('estudiantes', 'editar', ['id' => $id])) . '"><i class="bi bi-pencil"></i> Expediente</a>' : '') . (can('inscripciones', 'crear') ? '<a class="btn btn-sea" href="' . e(url('inscripciones', 'nuevo', ['estudiante' => $id])) . '"><i class="bi bi-person-plus"></i> Inscribir</a>' : '');
layout_start('Kardex', 'kardex', $acc);
echo '<div class="card card-sea mb-3"><div class="card-body d-flex flex-wrap gap-4 align-items-center"><div class="flex-grow-1"><h2 class="h3 mb-1">' . e(nombre_completo($e)) . '</h2><div class="text-muted">' . e($e['matricula']) . ' · ' . e($e['curp'] ?: 'Sin CURP') . ' · ' . e($e['telefono'] ?: 'Sin teléfono') . ($e['correo'] ? ' · ' . e($e['correo']) : '') . '</div></div><div>' . docs_chips($e) . '</div><div>' . badge($e['estado']) . '</div></div></div>';
if (!$ins) echo '<div class="card card-sea"><div class="card-body text-muted">Este estudiante aún no tiene inscripciones.</div></div>';
foreach ($ins as $i) {
    $pct = $i['asis']['total'] ? round($i['asis']['pres'] / $i['asis']['total'] * 100) : 0;
    echo '<div class="card card-sea mb-3"><div class="card-body"><div class="d-flex flex-wrap justify-content-between gap-2 mb-3"><div><h3 class="h5 mb-0">' . e($i['programa']) . '</h3><div class="text-muted small">' . e($i['grupo']) . ' · ' . e($i['folio']) . ' · inscrito el ' . e(fdate($i['fecha'])) . '</div></div><div class="d-flex gap-2 align-items-start">' . tag_estado(insc_estado_txt($i)) . badge($i['estado']) . (can('inscripciones') ? '<a class="btn btn-sm btn-outline-sea" href="' . e(url('inscripciones', 'ver', ['id' => $i['id']])) . '">Detalle</a>' : '') . '</div></div>
<div class="row g-2 mb-3"><div class="col-6 col-md-3"><div class="kpi"><span>Asistencia</span><b>' . $pct . '%</b><small>' . (int)$i['asis']['pres'] . ' de ' . (int)$i['asis']['total'] . '</small></div></div><div class="col-6 col-md-3"><div class="kpi"><span>Promedio interno</span><b>' . ($i['promedio'] ?? '—') . '</b><small>escala de 10</small></div></div><div class="col-6 col-md-3"><div class="kpi"><span>Examen</span><b style="font-size:20px">' . e($i['examen'] ? fdate($i['examen']) : 'Por definir') . '</b><small>' . e($i['oficial'][0]['resultado'] ?? 'Sin registro oficial') . '</small></div></div>' . (can('pagos') ? '<div class="col-6 col-md-3"><div class="kpi"><span>Saldo</span><b class="' . ($i['saldo']['vencido'] > 0 ? 'text-danger' : '') . '">' . money($i['saldo']['saldo']) . '</b><small>vencido ' . money($i['saldo']['vencido']) . '</small></div></div>' : '') . '</div>';
    if ($i['evals']) {
        echo '<div class="table-responsive"><table class="table table-sea align-middle mb-0"><thead><tr><th>Evaluación</th><th>Tipo</th><th>Materia</th><th>Fecha</th><th class="text-end">Calificación</th></tr></thead><tbody>';
        foreach ($i['evals'] as $ev) echo '<tr><td>' . e($ev['nombre']) . '</td><td>' . e($ev['tipo']) . '</td><td>' . e($ev['materia'] ?? 'General') . '</td><td>' . e(fdate($ev['fecha'])) . '</td><td class="text-end fw-semibold">' . ($ev['calificacion'] === null ? '—' : e((float)$ev['calificacion']) . ' / ' . e((float)$ev['valor_max'])) . '</td></tr>';
        echo '</tbody></table></div>';
    }
    echo '</div></div>';
}
layout_end();
