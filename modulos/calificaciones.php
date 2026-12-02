<?php
/** Calificaciones internas: evaluaciones por grupo (simulacros, exámenes internos, parciales) y captura. */
require_perm('calificaciones');
$a = g('a', 'lista');
$grupos = grupos_visibles();
$gid = (int)(g('grupo') ?: p('grupo'));
if ($gid && !in_array($gid, array_map('intval', array_column($grupos, 'id')), true)) $gid = 0;
$gr = $gid ? one('SELECT g.*, p.nombre programa FROM grupos g JOIN programas p ON p.id=g.programa_id WHERE g.id=?', [$gid]) : null;
$als = $gid ? all("SELECT i.id, e.nombre, e.apellidos, e.matricula FROM inscripciones i JOIN estudiantes e ON e.id=i.estudiante_id WHERE i.grupo_id=? AND i.estado<>'Baja' ORDER BY e.apellidos, e.nombre", [$gid]) : [];
const TIPOS_EV = ['Simulacro', 'Examen interno', 'Parcial', 'Tarea'];

if ($a === 'guardar_ev' && $gid) {
    csrf_check();
    $eid = (int)p('ev');
    require_perm('calificaciones', $eid ? 'editar' : 'crear');
    $mat = (int)p('materia_id') ?: null;
    if ($mat && !val('SELECT id FROM materias WHERE id=? AND programa_id=?', [$mat, $gr['programa_id']])) $mat = null;
    $d = [$mat, p('nombre') ?: 'Evaluación', in_array(p('tipo'), TIPOS_EV, true) ? p('tipo') : 'Examen interno', preg_match('/^\d{4}-\d{2}-\d{2}$/', p('fecha')) ? p('fecha') : hoy(), max(1, (float)p('valor_max') ?: 10)];
    if ($eid) q('UPDATE evaluaciones SET materia_id=?, nombre=?, tipo=?, fecha=?, valor_max=? WHERE id=? AND grupo_id=?', [...$d, $eid, $gid]);
    else { q('INSERT INTO evaluaciones (materia_id, nombre, tipo, fecha, valor_max, grupo_id) VALUES (?,?,?,?,?,?)', [...$d, $gid]); $eid = (int)db()->lastInsertId(); }
    $max = $d[4];
    $err = 0;
    foreach ($als as $al) {
        $v = trim((string)($_POST['cal'][$al['id']] ?? ''));
        if ($v === '') { q('DELETE FROM calificaciones WHERE evaluacion_id=? AND inscripcion_id=?', [$eid, $al['id']]); continue; }
        $n = (float)str_replace(',', '.', $v);
        if ($n < 0 || $n > $max) { $err++; continue; }
        upsert('calificaciones', ['evaluacion_id' => $eid, 'inscripcion_id' => $al['id'], 'calificacion' => $n], ['evaluacion_id', 'inscripcion_id']);
    }
    flash('Calificaciones guardadas.' . ($err ? " $err valor(es) fuera de rango no se guardaron (máximo $max)." : ''), $err ? 'warning' : 'success');
    redirect(url('calificaciones', 'lista', ['grupo' => $gid]));
}
if ($a === 'eliminar_ev' && $gid) {
    csrf_check();
    require_perm('calificaciones', 'eliminar');
    q('DELETE FROM evaluaciones WHERE id=? AND grupo_id=?', [(int)p('ev'), $gid]);
    flash('Evaluación eliminada.');
    redirect(url('calificaciones', 'lista', ['grupo' => $gid]));
}

$evs = $gid ? all('SELECT ev.*, m.nombre materia FROM evaluaciones ev LEFT JOIN materias m ON m.id=ev.materia_id WHERE ev.grupo_id=? ORDER BY ev.fecha, ev.id', [$gid]) : [];
$cal = [];
if ($gid) foreach (all('SELECT c.* FROM calificaciones c JOIN evaluaciones ev ON ev.id=c.evaluacion_id WHERE ev.grupo_id=?', [$gid]) as $r) $cal[$r['inscripcion_id']][$r['evaluacion_id']] = (float)$r['calificacion'];
/** Promedio sobre 10 de las evaluaciones capturadas. */
$prom = function (int $iid) use ($evs, $cal) {
    $s = 0; $n = 0;
    foreach ($evs as $ev) if (isset($cal[$iid][$ev['id']])) { $s += $cal[$iid][$ev['id']] / (float)$ev['valor_max'] * 10; $n++; }
    return $n ? round($s / $n, 1) : null;
};

if (($a === 'excel' || $a === 'imprimir') && $gid) {
    $head = array_merge(['Alumno'], array_map(fn($ev) => $ev['nombre'] . ($ev['materia'] ? ' (' . $ev['materia'] . ')' : ''), $evs), ['Promedio']);
    $out = [];
    foreach ($als as $al) {
        $o = [nombre_completo($al)];
        foreach ($evs as $ev) $o[] = isset($cal[$al['id']][$ev['id']]) ? (string)$cal[$al['id']][$ev['id']] : '';
        $pv = $prom((int)$al['id']);
        $o[] = $pv === null ? '' : (string)$pv;
        $out[] = $o;
    }
    if ($a === 'excel') csv_out('calificaciones', $head, $out);
    print_page('Concentrado de calificaciones', $gr['nombre'] . ' · ' . $gr['programa'] . ' · promedio en escala de 10', $head, $out, ['horizontal' => count($head) > 5]);
}

if ($a === 'capturar' && $gid) {
    $eid = (int)g('ev');
    require_perm('calificaciones', $eid ? 'editar' : 'crear');
    $ev = $eid ? one('SELECT * FROM evaluaciones WHERE id=? AND grupo_id=?', [$eid, $gid]) : null;
    $mats = all("SELECT id, nombre FROM materias WHERE programa_id=? AND estado='Activo' ORDER BY orden, nombre", [$gr['programa_id']]);
    layout_start($ev ? 'Editar evaluación' : 'Nueva evaluación', 'calificaciones');
    echo '<div class="card card-sea form-card"><div class="card-body"><h2 class="h5 mb-3">' . e($gr['nombre']) . ' <small class="text-muted fw-normal">· ' . e($gr['programa']) . '</small></h2><form method="post" action="' . e(url('calificaciones', 'guardar_ev')) . '">' . csrf_field() . '<input type="hidden" name="grupo" value="' . $gid . '"><input type="hidden" name="ev" value="' . $eid . '"><div class="row g-3 mb-3">
<div class="col-md-5"><label class="form-label">Nombre</label><input class="form-control" name="nombre" value="' . e($ev['nombre'] ?? '') . '" placeholder="Ej. Simulacro 1" required></div>
<div class="col-md-3"><label class="form-label">Tipo</label><select class="form-select" name="tipo">';
    foreach (TIPOS_EV as $t) echo '<option' . (($ev['tipo'] ?? 'Simulacro') === $t ? ' selected' : '') . '>' . $t . '</option>';
    echo '</select></div><div class="col-md-4"><label class="form-label">Materia</label><select class="form-select" name="materia_id"><option value="">General (todas)</option>';
    foreach ($mats as $mt) echo '<option value="' . $mt['id'] . '"' . ((int)($ev['materia_id'] ?? 0) === (int)$mt['id'] ? ' selected' : '') . '>' . e($mt['nombre']) . '</option>';
    echo '</select></div><div class="col-md-4"><label class="form-label">Fecha</label><input class="form-control" type="date" name="fecha" value="' . e($ev['fecha'] ?? hoy()) . '"></div><div class="col-md-4"><label class="form-label">Calificación máxima</label><input class="form-control" type="number" name="valor_max" min="1" step="0.5" value="' . e($ev['valor_max'] ?? 10) . '"></div></div>';
    if (!$als) echo '<p class="text-muted">El grupo no tiene alumnos inscritos.</p>';
    else {
        echo '<div class="table-responsive"><table class="table table-sea align-middle"><thead><tr><th>Alumno</th><th style="width:160px">Calificación</th></tr></thead><tbody>';
        foreach ($als as $al) echo '<tr><td>' . e(nombre_completo($al)) . ' <small class="text-muted">' . e($al['matricula']) . '</small></td><td><input class="form-control" type="number" step="0.1" min="0" name="cal[' . $al['id'] . ']" value="' . e(isset($cal[$al['id']][$eid]) ? $cal[$al['id']][$eid] : '') . '" placeholder="—"></td></tr>';
        echo '</tbody></table></div><p class="small text-muted">Deja vacío si el alumno no presentó.</p>';
    }
    echo '<div class="d-flex gap-2"><button class="btn btn-sea"><i class="bi bi-check-lg"></i> Guardar</button><a class="btn btn-light" href="' . e(url('calificaciones', 'lista', ['grupo' => $gid])) . '">Cancelar</a></div></form>';
    if ($eid && can('calificaciones', 'eliminar')) echo '<hr><form method="post" action="' . e(url('calificaciones', 'eliminar_ev')) . '" data-confirm="¿Eliminar la evaluación y todas sus calificaciones?">' . csrf_field() . '<input type="hidden" name="grupo" value="' . $gid . '"><input type="hidden" name="ev" value="' . $eid . '"><button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Eliminar evaluación</button></form>';
    echo '</div></div>';
    layout_end();
    exit;
}

$acc = $gid && can('calificaciones', 'crear') ? '<a class="btn btn-sea" href="' . e(url('calificaciones', 'capturar', ['grupo' => $gid])) . '"><i class="bi bi-plus-lg"></i> Nueva evaluación</a>' : '';
layout_start('Calificaciones', 'calificaciones', $acc);
echo '<p class="lead-help">Simulacros y exámenes internos por materia. El resultado del examen oficial se registra en <a href="' . e(url('examenes')) . '">Examen oficial</a>.</p>';
echo '<div class="card card-sea mb-3"><div class="card-body"><form class="toolbar mb-0" method="get"><input type="hidden" name="m" value="calificaciones"><select class="form-select" name="grupo" onchange="this.form.submit()" style="max-width:420px"><option value="">Selecciona un grupo…</option>';
foreach ($grupos as $g2) echo '<option value="' . $g2['id'] . '"' . ($gid === (int)$g2['id'] ? ' selected' : '') . '>' . e($g2['nombre'] . ' · ' . $g2['programa']) . '</option>';
echo '</select>' . ($gid ? '<div class="ms-auto d-flex gap-2">' . botones_export('calificaciones', ['grupo' => $gid]) . '</div>' : '') . '</form></div></div>';
if (!$gid) { echo '<div class="card card-sea"><div class="card-body text-center text-muted py-5">Elige un grupo para ver y capturar calificaciones.</div></div>'; layout_end(); exit; }
echo '<div class="card card-sea"><div class="card-body">';
if (!$evs) echo '<p class="text-muted mb-0">Aún no hay evaluaciones en este grupo. Crea la primera con «Nueva evaluación».</p>';
else {
    echo '<div class="table-responsive"><table class="table table-sea grid-captura align-middle"><thead><tr><th>Alumno</th>';
    foreach ($evs as $ev) echo '<th><a class="text-reset" href="' . e(url('calificaciones', 'capturar', ['grupo' => $gid, 'ev' => $ev['id']])) . '">' . e($ev['nombre']) . '</a><div class="small fw-normal">' . e(($ev['materia'] ?? 'General') . ' · ' . fdate($ev['fecha'])) . '</div></th>';
    echo '<th>Promedio</th></tr></thead><tbody>';
    foreach ($als as $al) {
        echo '<tr><td class="fw-semibold text-nowrap">' . e(nombre_completo($al)) . '</td>';
        foreach ($evs as $ev) { $v = $cal[$al['id']][$ev['id']] ?? null; $ok = $v !== null && $v / $ev['valor_max'] >= .6; echo '<td class="' . ($v === null ? 'text-muted' : ($ok ? '' : 'text-danger fw-semibold')) . '">' . ($v === null ? '—' : e($v)) . '</td>'; }
        $pv = $prom((int)$al['id']);
        echo '<td class="fw-bold ' . ($pv !== null && $pv < 6 ? 'text-danger' : 'text-sea') . '">' . ($pv === null ? '—' : e($pv)) . '</td></tr>';
    }
    echo '</tbody></table></div><p class="small text-muted mb-0">Toca el nombre de una evaluación para editar sus calificaciones. En rojo: menos de 60% de la calificación máxima.</p>';
}
echo '</div></div>';
layout_end();
