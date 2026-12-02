<?php
/** Asistencia: pasar lista por sesión y matriz de asistencia por grupo. */
require_perm('asistencia');
$a = g('a', 'lista');
$grupos = grupos_visibles();
$gid = (int)(g('grupo') ?: p('grupo'));
if ($gid && !in_array($gid, array_map('intval', array_column($grupos, 'id')), true)) $gid = 0;

function alumnos_grupo(int $gid): array
{
    return all("SELECT i.id, e.nombre, e.apellidos, e.matricula FROM inscripciones i JOIN estudiantes e ON e.id=i.estudiante_id WHERE i.grupo_id=? AND i.estado<>'Baja' ORDER BY e.apellidos, e.nombre", [$gid]);
}

if ($a === 'guardar' && $gid) {
    csrf_check();
    $sid = (int)p('sesion');
    require_perm('asistencia', $sid ? 'editar' : 'crear');
    $fecha = preg_match('/^\d{4}-\d{2}-\d{2}$/', p('fecha')) ? p('fecha') : hoy();
    try {
        if ($sid) q('UPDATE sesiones SET fecha=?, tema=? WHERE id=? AND grupo_id=?', [$fecha, p('tema') ?: null, $sid, $gid]);
        else {
            $sid = (int)val('SELECT id FROM sesiones WHERE grupo_id=? AND fecha=?', [$gid, $fecha]);
            if ($sid) q('UPDATE sesiones SET tema=? WHERE id=?', [p('tema') ?: null, $sid]);
            else { q('INSERT INTO sesiones (grupo_id, fecha, tema) VALUES (?,?,?)', [$gid, $fecha, p('tema') ?: null]); $sid = (int)db()->lastInsertId(); }
        }
        $pres = array_map('intval', (array)($_POST['presente'] ?? []));
        foreach (alumnos_grupo($gid) as $al) upsert('asistencias', ['sesion_id' => $sid, 'inscripcion_id' => $al['id'], 'presente' => in_array((int)$al['id'], $pres, true) ? 1 : 0], ['sesion_id', 'inscripcion_id']);
        flash('Asistencia guardada: ' . count($pres) . ' presente(s).');
    } catch (PDOException $ex) {
        flash(err_duplicado($ex) ? 'Ya existe otra sesión en esa fecha para este grupo.' : 'No se pudo guardar la asistencia.', 'danger');
    }
    redirect(url('asistencia', 'lista', ['grupo' => $gid]));
}
if ($a === 'eliminar' && $gid) {
    csrf_check();
    require_perm('asistencia', 'eliminar');
    q('DELETE FROM sesiones WHERE id=? AND grupo_id=?', [(int)p('sesion'), $gid]);
    flash('Sesión eliminada.');
    redirect(url('asistencia', 'lista', ['grupo' => $gid]));
}

$ses = $gid ? all('SELECT * FROM sesiones WHERE grupo_id=? ORDER BY fecha', [$gid]) : [];
$als = $gid ? alumnos_grupo($gid) : [];
$mat = [];
if ($gid) foreach (all('SELECT a.* FROM asistencias a JOIN sesiones s ON s.id=a.sesion_id WHERE s.grupo_id=?', [$gid]) as $r) $mat[$r['inscripcion_id']][$r['sesion_id']] = (int)$r['presente'];
$gr = $gid ? one('SELECT g.*, p.nombre programa, p.sesiones total FROM grupos g JOIN programas p ON p.id=g.programa_id WHERE g.id=?', [$gid]) : null;

if (($a === 'excel' || $a === 'imprimir') && $gid) {
    $head = array_merge(['Alumno'], array_map(fn($s) => date('d/m', strtotime($s['fecha'])), $ses), ['Asistencias', '%']);
    $out = [];
    foreach ($als as $al) {
        $o = [nombre_completo($al)];
        $n = 0;
        foreach ($ses as $s) { $v = $mat[$al['id']][$s['id']] ?? null; $o[] = $v === null ? '' : ($v ? 'A' : 'F'); $n += (int)$v; }
        $o[] = $n . ' / ' . count($ses);
        $o[] = $ses ? round($n / count($ses) * 100) . '%' : '—';
        $out[] = $o;
    }
    if ($a === 'excel') csv_out('asistencia', $head, $out);
    print_page('Concentrado de asistencia', $gr['nombre'] . ' · ' . $gr['programa'] . ' · A = asistió, F = faltó', $head, $out, ['horizontal' => true]);
}

if ($a === 'pasar' && $gid) {
    $sid = (int)g('sesion');
    require_perm('asistencia', $sid ? 'editar' : 'crear');
    $s = $sid ? one('SELECT * FROM sesiones WHERE id=? AND grupo_id=?', [$sid, $gid]) : null;
    layout_start('Pasar lista', 'asistencia');
    echo '<div class="card card-sea form-card"><div class="card-body"><h2 class="h5 mb-3">' . e($gr['nombre']) . ' <small class="text-muted fw-normal">· ' . e($gr['programa']) . '</small></h2>';
    if (!$als) echo '<p class="text-muted">Este grupo no tiene alumnos inscritos.</p>';
    else {
        echo '<form method="post" action="' . e(url('asistencia', 'guardar')) . '">' . csrf_field() . '<input type="hidden" name="grupo" value="' . $gid . '"><input type="hidden" name="sesion" value="' . $sid . '"><div class="row g-3 mb-3"><div class="col-md-4"><label class="form-label">Fecha de la sesión</label><input class="form-control" type="date" name="fecha" value="' . e($s['fecha'] ?? hoy()) . '" required></div><div class="col-md-8"><label class="form-label">Tema (opcional)</label><input class="form-control" name="tema" value="' . e($s['tema'] ?? '') . '" placeholder="Ej. Álgebra: ecuaciones de primer grado"></div></div>';
        echo '<div class="d-flex justify-content-between align-items-center mb-2"><b>Marca a quienes asistieron</b><button type="button" class="btn btn-sm btn-light" data-check-all=".chk-al" data-state="1">Desmarcar todos</button></div><div class="list-group mb-3">';
        foreach ($als as $al) {
            $on = $sid ? !empty($mat[$al['id']][$sid]) : true;
            echo '<label class="list-group-item d-flex gap-3 align-items-center py-2"><input class="form-check-input chk-big chk-al" type="checkbox" name="presente[]" value="' . $al['id'] . '"' . ($on ? ' checked' : '') . '><span>' . e(nombre_completo($al)) . ' <small class="text-muted">' . e($al['matricula']) . '</small></span></label>';
        }
        echo '</div><div class="d-flex gap-2"><button class="btn btn-sea"><i class="bi bi-check-lg"></i> Guardar asistencia</button><a class="btn btn-light" href="' . e(url('asistencia', 'lista', ['grupo' => $gid])) . '">Cancelar</a></div></form>';
        if ($sid && can('asistencia', 'eliminar')) echo '<hr><form method="post" action="' . e(url('asistencia', 'eliminar')) . '" data-confirm="¿Eliminar esta sesión y su asistencia?">' . csrf_field() . '<input type="hidden" name="grupo" value="' . $gid . '"><input type="hidden" name="sesion" value="' . $sid . '"><button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Eliminar sesión</button></form>';
    }
    echo '</div></div>';
    layout_end();
    exit;
}

$acc = $gid && can('asistencia', 'crear') ? '<a class="btn btn-sea" href="' . e(url('asistencia', 'pasar', ['grupo' => $gid])) . '"><i class="bi bi-check2-square"></i> Pasar lista</a>' : '';
layout_start('Asistencia', 'asistencia', $acc);
echo '<div class="card card-sea mb-3"><div class="card-body"><form class="toolbar mb-0" method="get"><input type="hidden" name="m" value="asistencia"><select class="form-select" name="grupo" onchange="this.form.submit()" style="max-width:420px"><option value="">Selecciona un grupo…</option>';
foreach ($grupos as $g2) echo '<option value="' . $g2['id'] . '"' . ($gid === (int)$g2['id'] ? ' selected' : '') . '>' . e($g2['nombre'] . ' · ' . $g2['programa']) . '</option>';
echo '</select>' . ($gid ? '<div class="ms-auto d-flex gap-2">' . botones_export('asistencia', ['grupo' => $gid]) . '<a class="btn btn-outline-sea btn-sm" target="_blank" href="' . e(url('reportes', 'asistencia', ['grupo' => $gid])) . '"><i class="bi bi-printer"></i> Lista en blanco</a></div>' : '') . '</form></div></div>';
if (!$gid) { echo '<div class="card card-sea"><div class="card-body text-center text-muted py-5">Elige un grupo para ver y registrar su asistencia.</div></div>'; layout_end(); exit; }

echo '<div class="card card-sea"><div class="card-body"><div class="d-flex flex-wrap gap-3 mb-3"><span><b>' . count($ses) . '</b> sesión(es) registradas' . ($gr['total'] ? ' de ' . (int)$gr['total'] . ' del programa' : '') . '</span><span class="text-muted">' . count($als) . ' alumno(s)</span></div>';
if (!$ses) echo '<p class="text-muted mb-0">Aún no hay sesiones. Usa «Pasar lista» al terminar la clase.</p>';
else {
    echo '<div class="table-responsive"><table class="table table-sea grid-captura align-middle"><thead><tr><th>Alumno</th>';
    foreach ($ses as $s) echo '<th title="' . e($s['tema']) . '">' . (can('asistencia', 'editar') ? '<a class="text-reset" href="' . e(url('asistencia', 'pasar', ['grupo' => $gid, 'sesion' => $s['id']])) . '">' . date('d/m', strtotime($s['fecha'])) . '</a>' : date('d/m', strtotime($s['fecha']))) . '</th>';
    echo '<th>Asistencia</th></tr></thead><tbody>';
    foreach ($als as $al) {
        $n = 0;
        echo '<tr><td class="fw-semibold text-nowrap">' . e(nombre_completo($al)) . '</td>';
        foreach ($ses as $s) { $v = $mat[$al['id']][$s['id']] ?? null; $n += (int)$v; echo '<td>' . ($v === null ? '<span class="text-muted">·</span>' : ($v ? '<i class="bi bi-check-lg text-success"></i>' : '<i class="bi bi-x-lg text-danger"></i>')) . '</td>'; }
        $pct = round($n / count($ses) * 100);
        echo '<td><div class="d-flex align-items-center gap-2"><div class="pct-bar flex-grow-1"><span style="width:' . $pct . '%;' . ($pct < 80 ? 'background:#b23d27' : '') . '"></span></div><small class="text-nowrap">' . $n . '/' . count($ses) . '</small></div></td></tr>';
    }
    echo '</tbody></table></div><p class="small text-muted mb-0">Toca una fecha para corregir esa sesión. En rojo: asistencia menor a 80%.</p>';
}
echo '</div></div>';
layout_end();
