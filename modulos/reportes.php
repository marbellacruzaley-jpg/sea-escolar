<?php
/** Listados e informes imprimibles (PDF desde el navegador) y exportables a Excel. */
require_perm('reportes');
$a = g('a', 'lista');
$excel = g('formato') === 'excel';
$gid = (int)g('grupo');
$prog = (int)g('programa');
// Un docente sin permiso de editar grupos solo puede generar listados de sus grupos
$restringido = !empty(usuario()['docente_id']) && !can('grupos', 'editar');
if ($restringido && $a !== 'lista') {
    $ids = array_map('intval', array_column(grupos_visibles(), 'id'));
    if (!$gid || !in_array($gid, $ids, true)) { flash('Elige uno de tus grupos para generar el listado.', 'warning'); redirect(url('reportes')); }
}

/** Inscripciones activas filtradas por grupo/programa con datos para reportes. */
function rep_inscritos(int $gid, int $prog, string $extra = '', array $par = []): array
{
    $w = ["i.estado<>'Baja'"];
    $p = [];
    if ($gid) { $w[] = 'i.grupo_id=?'; $p[] = $gid; }
    if ($prog) { $w[] = 'g.programa_id=?'; $p[] = $prog; }
    if ($extra) { $w[] = $extra; $p = array_merge($p, $par); }
    $par = $p;
    return all("SELECT i.*, e.nombre, e.apellidos, e.curp, e.matricula, e.telefono, e.correo, e.doc_secundaria, e.doc_curp, e.doc_ine, g.nombre grupo, p.nombre programa, COALESCE(i.fecha_examen,g.fecha_examen) examen,
      (SELECT COUNT(*) FROM sesiones s WHERE s.grupo_id=i.grupo_id) ses_total,
      (SELECT COALESCE(SUM(a.presente),0) FROM asistencias a WHERE a.inscripcion_id=i.id) ses_pres
      FROM inscripciones i JOIN estudiantes e ON e.id=i.estudiante_id JOIN grupos g ON g.id=i.grupo_id JOIN programas p ON p.id=g.programa_id
      WHERE " . implode(' AND ', $w) . ' ORDER BY g.nombre, e.apellidos, e.nombre', $par);
}
function rep_sub(int $gid, int $prog, string $mas = ''): string
{
    $s = [];
    if ($gid) { $g = one('SELECT g.nombre, g.fecha_examen, p.nombre programa, d.nombre dn, d.apellidos da, t.horario FROM grupos g JOIN programas p ON p.id=g.programa_id LEFT JOIN docentes d ON d.id=g.docente_id LEFT JOIN turnos t ON t.id=g.turno_id WHERE g.id=?', [$gid]); if ($g) { $s[] = 'Grupo: ' . $g['nombre']; $s[] = $g['programa']; if ($g['horario']) $s[] = $g['horario']; if ($g['dn']) $s[] = 'Docente: ' . $g['dn'] . ' ' . $g['da']; } }
    elseif ($prog) $s[] = 'Programa: ' . val('SELECT nombre FROM programas WHERE id=?', [$prog]);
    else $s[] = 'Todos los grupos';
    if ($mas) $s[] = $mas;
    return implode(' · ', $s);
}
function rep_salida(bool $excel, string $nombre, string $titulo, string $sub, array $head, array $rows, array $op = []): void
{
    if ($excel) csv_out($nombre, $head, $rows);
    print_page($titulo, $sub, $head, $rows, $op);
}
$sn = fn($v) => $v ? 'Sí' : 'Falta';

switch ($a) {
    case 'asistencia':
        $cols = max(1, min(24, (int)(g('columnas') ?: 12)));
        $rows = rep_inscritos($gid, $prog);
        $out = [];
        foreach ($rows as $k => $r) $out[] = array_merge([(string)($k + 1), nombre_completo($r)], array_fill(0, $cols, ''), ['']);
        rep_salida($excel, 'lista-asistencia', 'Lista de asistencia', rep_sub($gid, $prog, 'Mes: ________________'), array_merge(['No.', 'Alumno'], array_map('strval', range(1, $cols)), ['Firma']), $out, ['horizontal' => true, 'renglon' => 24, 'fijo' => true]);
        break;
    case 'documentacion':
        $rows = rep_inscritos($gid, $prog, g('solo') ? '(e.doc_secundaria=0 OR e.doc_curp=0 OR e.doc_ine=0 OR i.guia_completa=0)' : '');
        $out = [];
        foreach ($rows as $k => $r) {
            $f = array_filter([$r['doc_secundaria'] ? '' : 'Certificado', $r['doc_curp'] ? '' : 'CURP', $r['doc_ine'] ? '' : 'INE', $r['guia_completa'] ? '' : 'Guía']);
            $out[] = [(string)($k + 1), nombre_completo($r), $r['curp'], $r['grupo'], $sn($r['doc_secundaria']), $sn($r['doc_curp']), $sn($r['doc_ine']), $r['guia_completa'] ? 'Completa' : 'Pendiente', $f ? implode(', ', $f) : 'Nada'];
        }
        rep_salida($excel, 'control-documentacion', 'Control de documentación', rep_sub($gid, $prog, g('solo') ? 'Solo con pendientes' : ''), ['No.', 'Alumno', 'CURP', 'Grupo', 'Cert. secundaria', 'CURP (copia)', 'INE', 'Guía de estudio', 'Pendiente'], $out, ['horizontal' => true]);
        break;
    case 'examen':
        $extra = [];
        $par = [];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', g('fecha'))) { $extra[] = 'COALESCE(i.fecha_examen,g.fecha_examen)=?'; $par[] = g('fecha'); }
        else $extra[] = 'COALESCE(i.fecha_examen,g.fecha_examen) IS NOT NULL';
        if (g('solo')) $extra[] = 'i.guia_completa=1 AND e.doc_secundaria=1 AND e.doc_curp=1 AND e.doc_ine=1';
        $rows = rep_inscritos($gid, $prog, implode(' AND ', $extra), $par);
        $out = [];
        foreach ($rows as $k => $r) {
            $docs = $r['doc_secundaria'] && $r['doc_curp'] && $r['doc_ine'];
            $out[] = [(string)($k + 1), nombre_completo($r), $r['curp'], $r['programa'], $r['grupo'], fdate($r['examen']), $docs ? 'Completos' : 'Incompletos', $r['guia_completa'] ? 'Completa' : 'Pendiente', ''];
        }
        rep_salida($excel, 'aplicacion-examen', 'Lista de aplicación de examen', rep_sub($gid, $prog, (g('fecha') ? 'Fecha: ' . fdate(g('fecha'), true) : '') . (g('solo') ? ' Solo alumnos listos' : '')), ['No.', 'Alumno', 'CURP', 'Programa', 'Grupo', 'Fecha de examen', 'Documentos', 'Guía', 'Firma'], $out, ['horizontal' => true, 'renglon' => 24]);
        break;
    case 'avance':
        $rows = rep_inscritos($gid, $prog);
        $out = [];
        foreach ($rows as $k => $r) {
            $pr = val('SELECT AVG(c.calificacion/ev.valor_max*10) FROM calificaciones c JOIN evaluaciones ev ON ev.id=c.evaluacion_id WHERE c.inscripcion_id=?', [$r['id']]);
            $out[] = [(string)($k + 1), nombre_completo($r), $r['grupo'], $r['ses_pres'] . ' / ' . $r['ses_total'], $r['ses_total'] ? round($r['ses_pres'] / $r['ses_total'] * 100) . '%' : '—', $pr === null ? '—' : (string)round((float)$pr, 1), $r['guia_completa'] ? 'Completa' : 'Pendiente', ($r['doc_secundaria'] && $r['doc_curp'] && $r['doc_ine']) ? 'Completos' : 'Incompletos', $r['examen'] ? fdate($r['examen']) : 'Por definir', insc_estado_txt($r)];
        }
        rep_salida($excel, 'avance-general', 'Avance general de alumnos', rep_sub($gid, $prog), ['No.', 'Alumno', 'Grupo', 'Sesiones', 'Asistencia', 'Promedio', 'Guía', 'Documentos', 'Examen', 'Estado'], $out, ['horizontal' => true]);
        break;
    case 'adeudos':
        require_perm('pagos');
        $par = [];
        $w = "i.estado='Activa'";
        if ($gid) { $w .= ' AND i.grupo_id=?'; $par[] = $gid; }
        if ($prog) { $w .= ' AND g.programa_id=?'; $par[] = $prog; }
        $rows = all("SELECT e.nombre, e.apellidos, e.telefono, g.nombre grupo, COUNT(c.id) n, SUM(c.monto-c.pagado) vencido,
           (SELECT SUM(c2.monto-c2.pagado) FROM cuotas c2 WHERE c2.inscripcion_id=i.id AND c2.estado IN ('Pendiente','Parcial')) saldo,
           (SELECT MAX(pg.fecha) FROM pagos pg WHERE pg.inscripcion_id=i.id AND pg.cancelado=0) ultimo, MIN(c.vencimiento) desde
           FROM cuotas c JOIN inscripciones i ON i.id=c.inscripcion_id JOIN estudiantes e ON e.id=i.estudiante_id JOIN grupos g ON g.id=i.grupo_id
           WHERE $w AND c.estado IN ('Pendiente','Parcial') AND c.vencimiento<CURRENT_DATE GROUP BY i.id, e.id, g.id ORDER BY vencido DESC", $par);
        $out = array_map(fn($r) => [nombre_completo($r), $r['telefono'], $r['grupo'], (string)$r['n'], fdate($r['desde']), money($r['vencido']), money($r['saldo']), $r['ultimo'] ? fdate($r['ultimo']) : 'Sin pagos'], $rows);
        $tot = array_sum(array_column($rows, 'vencido'));
        rep_salida($excel, 'adeudos', 'Alumnos con adeudo vencido', rep_sub($gid, $prog, 'Total vencido: ' . money($tot) . ' · al ' . fdate(hoy())), ['Alumno', 'Teléfono', 'Grupo', 'Cuotas vencidas', 'Vencido desde', 'Monto vencido', 'Saldo total', 'Último pago'], $out, ['horizontal' => true]);
        break;
    case 'ingresos':
        require_perm('pagos');
        $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', g('desde')) ? g('desde') : date('Y-m-01');
        $h = preg_match('/^\d{4}-\d{2}-\d{2}$/', g('hasta')) ? g('hasta') : hoy();
        $rows = all("SELECT p.nombre programa, COUNT(pg.id) n, SUM(CASE WHEN pg.metodo='Efectivo' THEN pg.monto ELSE 0 END) ef, SUM(CASE WHEN pg.metodo<>'Efectivo' THEN pg.monto ELSE 0 END) ot, SUM(pg.monto) t FROM pagos pg JOIN inscripciones i ON i.id=pg.inscripcion_id JOIN grupos g ON g.id=i.grupo_id JOIN programas p ON p.id=g.programa_id WHERE pg.cancelado=0 AND pg.fecha BETWEEN ? AND ? GROUP BY p.id ORDER BY t DESC", [$d, $h]);
        $out = array_map(fn($r) => [$r['programa'], (string)$r['n'], money($r['ef']), money($r['ot']), money($r['t'])], $rows);
        $out[] = ['TOTAL', (string)array_sum(array_column($rows, 'n')), money(array_sum(array_column($rows, 'ef'))), money(array_sum(array_column($rows, 'ot'))), money(array_sum(array_column($rows, 't')))];
        rep_salida($excel, 'ingresos', 'Ingresos por programa', 'Del ' . fdate($d) . ' al ' . fdate($h), ['Programa', 'Pagos', 'Efectivo', 'Transferencia / tarjeta / depósito', 'Total'], $out, ['horizontal' => false]);
        break;
    case 'directorio':
        $par = [];
        $w = "e.estado='Activo'";
        if ($gid) { $w .= ' AND EXISTS (SELECT 1 FROM inscripciones i WHERE i.estudiante_id=e.id AND i.grupo_id=?)'; $par[] = $gid; }
        $rows = all("SELECT e.*, (SELECT " . sql_lista('g.nombre') . " FROM inscripciones i JOIN grupos g ON g.id=i.grupo_id WHERE i.estudiante_id=e.id AND i.estado='Activa') grupos FROM estudiantes e WHERE $w ORDER BY e.apellidos, e.nombre", $par);
        $out = array_map(fn($r) => [$r['matricula'], nombre_completo($r), $r['curp'], $r['telefono'], $r['correo'], $r['grupos'] ?: 'Sin inscripción activa'], $rows);
        rep_salida($excel, 'directorio-estudiantes', 'Directorio de estudiantes', rep_sub($gid, 0), ['Matrícula', 'Alumno', 'CURP', 'Teléfono', 'Correo', 'Grupo(s)'], $out, ['horizontal' => true]);
        break;
}

/* ----------------------------- Índice de reportes ----------------------------- */
$grupos = grupos_visibles();
$progs = all("SELECT id, nombre FROM programas WHERE estado='Activo' ORDER BY nombre");
$selG = function (bool $req = false) use ($grupos) {
    $h = '<select class="form-select form-select-sm" name="grupo"' . ($req ? ' required' : '') . '><option value="">' . ($req ? 'Elige un grupo…' : 'Todos los grupos') . '</option>';
    foreach ($grupos as $g) $h .= '<option value="' . $g['id'] . '">' . e($g['nombre']) . '</option>';
    return $h . '</select>';
};
$selP = function () use ($progs) {
    $h = '<select class="form-select form-select-sm" name="programa"><option value="">Todos los programas</option>';
    foreach ($progs as $p) $h .= '<option value="' . $p['id'] . '">' . e($p['nombre']) . '</option>';
    return $h . '</select>';
};
$card = function (string $tipo, string $icon, string $titulo, string $desc, string $campos) {
    return '<div class="col-md-6 col-xl-4"><form class="card card-sea h-100" method="get" action="index.php"><div class="card-body d-flex flex-column gap-2"><input type="hidden" name="m" value="reportes"><input type="hidden" name="a" value="' . $tipo . '"><div class="d-flex gap-2 align-items-center"><i class="bi bi-' . $icon . ' fs-4 text-sea"></i><h2 class="h5 mb-0">' . e($titulo) . '</h2></div><p class="small text-muted mb-1">' . e($desc) . '</p>' . $campos . '<div class="d-flex gap-2 mt-auto pt-2"><button class="btn btn-sea btn-sm" name="formato" value="pdf" formtarget="_blank"><i class="bi bi-file-earmark-pdf"></i> PDF / Imprimir</button><button class="btn btn-outline-sea btn-sm" name="formato" value="excel"><i class="bi bi-file-earmark-spreadsheet"></i> Excel</button></div></div></form></div>';
};
layout_start('Listados e informes', 'reportes');
echo '<p class="lead-help">Cada listado se abre listo para imprimir en tamaño carta. Para obtener el PDF, en la ventana de impresión elige «Guardar como PDF».</p><div class="row g-3">';
echo $card('asistencia', 'calendar-check', 'Lista de asistencia', 'Hoja en blanco por grupo, con casillas por sesión y firma.', $selG(true) . '<div class="input-group input-group-sm"><span class="input-group-text">Casillas</span><input class="form-control" type="number" name="columnas" min="1" max="24" value="12"></div>');
echo $card('documentacion', 'folder-check', 'Control de documentación', 'Certificado de secundaria, CURP, INE y guía de estudio de cada alumno.', $selG() . $selP() . '<div class="form-check small"><input class="form-check-input" type="checkbox" name="solo" value="1" id="s1"><label class="form-check-label" for="s1">Solo alumnos con pendientes</label></div>');
echo $card('examen', 'award', 'Aplicación de examen', 'Alumnos por fecha de examen, con columna de firma.', $selG() . '<input class="form-control form-control-sm" type="date" name="fecha" title="Fecha de examen (opcional)"><div class="form-check small"><input class="form-check-input" type="checkbox" name="solo" value="1" id="s2"><label class="form-check-label" for="s2">Solo alumnos listos (documentos y guía)</label></div>');
echo $card('avance', 'graph-up', 'Avance general', 'Asistencia, promedio interno, guía, documentos, examen y estado.', $selG() . $selP());
if (can('pagos')) {
    echo $card('adeudos', 'exclamation-triangle', 'Adeudos vencidos', 'Alumnos con pagos atrasados, monto vencido y último pago.', $selG() . $selP());
    echo $card('ingresos', 'cash-stack', 'Ingresos por programa', 'Total cobrado por programa en un periodo, efectivo y otros medios.', '<div class="input-group input-group-sm"><span class="input-group-text">Del</span><input class="form-control" type="date" name="desde" value="' . date('Y-m-01') . '"></div><div class="input-group input-group-sm"><span class="input-group-text">Al</span><input class="form-control" type="date" name="hasta" value="' . hoy() . '"></div>');
}
echo $card('directorio', 'person-lines-fill', 'Directorio de estudiantes', 'Matrícula, CURP, teléfono, correo y grupo de los estudiantes activos.', $selG());
echo '</div>';
layout_end();
