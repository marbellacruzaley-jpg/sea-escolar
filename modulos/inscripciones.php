<?php
/** Inscripciones: alta con calendario automático de pagos, detalle con estado de cuenta, contrato y bajas. */

function insc_base(): string
{
    return "SELECT i.*, e.nombre, e.apellidos, e.curp, e.matricula, e.telefono, e.doc_secundaria, e.doc_curp, e.doc_ine, g.nombre grupo, g.fecha_examen g_examen, g.fecha_inicio, p.nombre programa, p.id programa_id,
      COALESCE(i.fecha_examen, g.fecha_examen) examen,
      (SELECT COALESCE(SUM(c.monto-c.pagado),0) FROM cuotas c WHERE c.inscripcion_id=i.id AND c.estado IN ('Pendiente','Parcial')) saldo,
      (SELECT COALESCE(SUM(c.monto-c.pagado),0) FROM cuotas c WHERE c.inscripcion_id=i.id AND c.estado IN ('Pendiente','Parcial') AND c.vencimiento<CURRENT_DATE) vencido
      FROM inscripciones i JOIN estudiantes e ON e.id=i.estudiante_id JOIN grupos g ON g.id=i.grupo_id JOIN programas p ON p.id=g.programa_id";
}
function insc_filtros(): array
{
    $w = [];
    $par = [];
    if (g('q') !== '') { $w[] = str_replace('LIKE', sql_like(), '(e.nombre LIKE ? OR e.apellidos LIKE ? OR e.curp LIKE ? OR i.folio LIKE ? OR e.matricula LIKE ?)'); array_push($par, ...array_fill(0, 5, '%' . g('q') . '%')); }
    if (g('grupo') !== '') { $w[] = 'i.grupo_id=?'; $par[] = (int)g('grupo'); }
    if (g('estado') !== '') { $w[] = 'i.estado=?'; $par[] = g('estado'); }
    if (g('pend') === 'docs') $w[] = '(e.doc_secundaria=0 OR e.doc_curp=0 OR e.doc_ine=0)';
    if (g('pend') === 'guia') $w[] = 'i.guia_completa=0';
    if (g('pend') === 'adeudo') $w[] = "EXISTS (SELECT 1 FROM cuotas c WHERE c.inscripcion_id=i.id AND c.estado IN ('Pendiente','Parcial') AND c.vencimiento<CURRENT_DATE)";
    return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $par];
}
$a = g('a', 'lista');

/* ----------------------------- Guardar alta ----------------------------- */
if ($a === 'guardar') {
    csrf_check();
    require_perm('inscripciones', 'crear');
    $est = (int)p('estudiante_id');
    $grp = (int)p('grupo_id');
    $fecha = preg_match('/^\d{4}-\d{2}-\d{2}$/', p('fecha')) ? p('fecha') : hoy();
    $desc = max(0, min(100, (float)p('descuento')));
    $err = '';
    if (!val("SELECT id FROM estudiantes WHERE id=? AND estado='Activo'", [$est])) $err = 'Selecciona un estudiante activo.';
    elseif (!val("SELECT id FROM grupos WHERE id=? AND estado IN ('Abierto','En curso')", [$grp])) $err = 'Selecciona un grupo abierto o en curso.';
    elseif (val('SELECT id FROM inscripciones WHERE estudiante_id=? AND grupo_id=?', [$est, $grp])) $err = 'Ese estudiante ya está inscrito en el grupo.';
    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) $err = 'Fecha no válida.';
    if ($err) { flash($err, 'danger'); redirect(url('inscripciones', 'nuevo', ['estudiante' => $est])); }
    db()->beginTransaction();
    q('INSERT INTO inscripciones (estudiante_id, grupo_id, fecha, descuento, guia_completa, fecha_examen, notas) VALUES (?,?,?,?,?,?,?)', [$est, $grp, $fecha, $desc, isset($_POST['guia_completa']) ? 1 : 0, p('fecha_examen') ?: null, p('notas') ?: null]);
    $id = (int)db()->lastInsertId();
    q('UPDATE inscripciones SET folio=? WHERE id=?', ['INS-' . date('y') . str_pad((string)$id, 4, '0', STR_PAD_LEFT), $id]);
    $n = generar_cuotas($id);
    db()->commit();
    flash('Inscripción registrada' . ($n ? " con $n pago(s) programado(s)." : '.'));
    redirect(url('inscripciones', 'ver', ['id' => $id]));
}

/* ----------------------------- Formulario de alta ----------------------------- */
if ($a === 'nuevo') {
    require_perm('inscripciones', 'crear');
    $ests = all("SELECT id, CONCAT(apellidos,' ',nombre, CASE WHEN curp IS NULL THEN '' ELSE CONCAT(' · ',curp) END) l FROM estudiantes WHERE estado='Activo' ORDER BY apellidos, nombre");
    $grps = all("SELECT g.id, g.nombre, g.fecha_inicio, p.nombre programa, p.inscripcion, p.num_pagos, p.monto_pago, p.periodicidad FROM grupos g JOIN programas p ON p.id=g.programa_id WHERE g.estado IN ('Abierto','En curso') ORDER BY g.nombre");
    layout_start('Nueva inscripción', 'inscripciones');
    echo '<div class="card card-sea form-card"><div class="card-body"><form method="post" action="' . e(url('inscripciones', 'guardar')) . '" class="needs-check" novalidate>' . csrf_field() . '<div class="row g-3">';
    echo '<div class="col-md-12"><label class="form-label">Estudiante <span class="text-danger">*</span></label><select class="form-select" name="estudiante_id" required><option value="">Selecciona…</option>';
    foreach ($ests as $s) echo '<option value="' . $s['id'] . '"' . ((int)g('estudiante') === (int)$s['id'] ? ' selected' : '') . '>' . e($s['l']) . '</option>';
    echo '</select><div class="form-text">¿No aparece? <a href="' . e(url('estudiantes', 'nuevo')) . '">Registra primero al estudiante</a>.</div></div>';
    echo '<div class="col-md-12"><label class="form-label">Grupo <span class="text-danger">*</span></label><select class="form-select" name="grupo_id" id="selGrupo" required><option value="">Selecciona…</option>';
    foreach ($grps as $g) echo '<option value="' . $g['id'] . '" data-insc="' . (float)$g['inscripcion'] . '" data-n="' . (int)$g['num_pagos'] . '" data-m="' . (float)$g['monto_pago'] . '" data-per="' . e($g['periodicidad']) . '"' . ((int)g('grupo') === (int)$g['id'] ? ' selected' : '') . '>' . e($g['nombre'] . ' · ' . $g['programa'] . ($g['fecha_inicio'] ? ' · inicia ' . fdate($g['fecha_inicio']) : '')) . '</option>';
    echo '</select></div>';
    echo '<div class="col-md-4"><label class="form-label">Fecha de inscripción</label><input class="form-control" type="date" name="fecha" value="' . hoy() . '" required></div>';
    echo '<div class="col-md-4"><label class="form-label">Descuento o beca (%)</label><input class="form-control" type="number" name="descuento" id="desc" min="0" max="100" step="0.5" value="0"><div class="form-text">Se aplica a las colegiaturas, no a la inscripción.</div></div>';
    echo '<div class="col-md-4"><label class="form-label">Fecha de examen individual</label><input class="form-control" type="date" name="fecha_examen"><div class="form-text">Vacío: usa la fecha del grupo.</div></div>';
    echo '<div class="col-md-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="guia_completa" id="gc" value="1"><label class="form-check-label" for="gc">Ya entregó la guía de estudio completa</label></div></div>';
    echo '<div class="col-md-12"><label class="form-label">Notas</label><textarea class="form-control" name="notas" rows="2"></textarea></div>';
    echo '<div class="col-md-12"><div class="code" id="plan">Selecciona un grupo para ver el plan de pagos que se generará.</div></div>';
    echo '</div><div class="d-flex gap-2 mt-4"><button class="btn btn-sea"><i class="bi bi-check-lg"></i> Inscribir</button><a class="btn btn-light" href="' . e(url('inscripciones')) . '">Cancelar</a></div></form></div></div>';
    $js = '<script>(function(){var s=document.getElementById("selGrupo"),d=document.getElementById("desc"),p=document.getElementById("plan");function f(n){return "$"+n.toLocaleString("es-MX",{minimumFractionDigits:2,maximumFractionDigits:2})}
function r(){var o=s.selectedOptions[0];if(!o||!o.value){return}var i=+o.dataset.insc,n=+o.dataset.n,m=+o.dataset.m*(1-(+d.value||0)/100),per=o.dataset.per;var nom={Quincenal:"quincenas",Mensual:"mensualidades",Semanal:"semanas"}[per]||"pagos";
p.textContent=n?("Se generará: inscripción "+f(i)+" + "+n+" "+nom+" de "+f(m)+" = total "+f(i+n*m)+"."):(i?"Se generará la cuota de inscripción de "+f(i)+".":"Este programa no tiene costo configurado.")}s.addEventListener("change",r);d.addEventListener("input",r);r()})();</script>';
    layout_end($js);
    exit;
}

/* ----------------------------- Detalle ----------------------------- */
if ($a === 'ver') {
    require_perm('inscripciones');
    $r = one(insc_base() . ' WHERE i.id=?', [(int)g('id')]);
    if (!$r) { flash('La inscripción no existe.', 'warning'); redirect(url('inscripciones')); }
    $cuotas = all('SELECT * FROM cuotas WHERE inscripcion_id=? ORDER BY vencimiento, numero', [$r['id']]);
    $pagos = all('SELECT p.*, u.nombre cobro FROM pagos p LEFT JOIN usuarios u ON u.id=p.usuario_id WHERE p.inscripcion_id=? ORDER BY p.fecha DESC, p.id DESC', [$r['id']]);
    $asis = one('SELECT COUNT(*) total, COALESCE(SUM(a.presente),0) pres FROM sesiones s LEFT JOIN asistencias a ON a.sesion_id=s.id AND a.inscripcion_id=? WHERE s.grupo_id=?', [$r['id'], $r['grupo_id']]);
    $evals = all('SELECT ev.nombre, ev.tipo, ev.fecha, ev.valor_max, m.nombre materia, c.calificacion FROM evaluaciones ev LEFT JOIN materias m ON m.id=ev.materia_id LEFT JOIN calificaciones c ON c.evaluacion_id=ev.id AND c.inscripcion_id=? WHERE ev.grupo_id=? ORDER BY ev.fecha', [$r['id'], $r['grupo_id']]);
    $ofi = all('SELECT * FROM examenes_oficiales WHERE inscripcion_id=? ORDER BY fecha DESC', [$r['id']]);
    $s = saldo_inscripcion((int)$r['id']);
    $acc = '';
    if (can('pagos', 'crear') && $r['saldo'] > 0) $acc .= '<a class="btn btn-sea" href="' . e(url('pagos', 'cobrar', ['inscripcion' => $r['id']])) . '"><i class="bi bi-cash-coin"></i> Cobrar</a>';
    $acc .= '<a class="btn btn-outline-sea" target="_blank" href="' . e(url('inscripciones', 'contrato', ['id' => $r['id']])) . '"><i class="bi bi-file-earmark-text"></i> Contrato</a>';
    if (can('inscripciones', 'editar')) $acc .= '<a class="btn btn-outline-sea" href="' . e(url('inscripciones', 'editar', ['id' => $r['id']])) . '"><i class="bi bi-pencil"></i> Editar</a>';
    layout_start('Inscripción ' . $r['folio'], 'inscripciones', $acc);
    $pct = $asis['total'] ? round($asis['pres'] / $asis['total'] * 100) : 0;
    echo '<div class="row g-3 mb-3">
<div class="col-lg-5"><div class="card card-sea h-100"><div class="card-body"><h2 class="h4 mb-1">' . e(nombre_completo($r)) . '</h2><div class="text-muted mb-3">' . e($r['matricula']) . ' · ' . e($r['curp'] ?: 'Sin CURP') . ' · ' . e($r['telefono']) . '</div>
<dl class="row mb-0 small"><dt class="col-5 text-muted fw-normal">Grupo</dt><dd class="col-7 fw-semibold">' . e($r['grupo']) . '</dd><dt class="col-5 text-muted fw-normal">Programa</dt><dd class="col-7">' . e($r['programa']) . '</dd><dt class="col-5 text-muted fw-normal">Inscrito el</dt><dd class="col-7">' . e(fdate($r['fecha'])) . '</dd><dt class="col-5 text-muted fw-normal">Descuento</dt><dd class="col-7">' . (float)$r['descuento'] . '%</dd><dt class="col-5 text-muted fw-normal">Examen</dt><dd class="col-7">' . e($r['examen'] ? fdate($r['examen']) : 'Por definir') . ($r['fecha_examen'] ? ' <small class="text-muted">(individual)</small>' : '') . '</dd><dt class="col-5 text-muted fw-normal">Estado</dt><dd class="col-7">' . badge($r['estado']) . ' ' . tag_estado(insc_estado_txt($r)) . '</dd></dl></div></div></div>
<div class="col-lg-7"><div class="row g-3 h-100">
<div class="col-sm-6"><div class="kpi"><span>Documentos</span><div class="mt-2">' . docs_chips($r) . '</div><small class="d-block mt-2">Guía de estudio: ' . ($r['guia_completa'] ? '<strong class="text-success">completa</strong>' : '<strong class="text-danger">pendiente</strong>') . '</small></div></div>
<div class="col-sm-6"><div class="kpi"><span>Asistencia</span><b>' . $pct . '%</b><small>' . (int)$asis['pres'] . ' de ' . (int)$asis['total'] . ' sesiones</small></div></div>
<div class="col-sm-6"><div class="kpi hl"><span>Saldo pendiente</span><b>' . money($s['saldo']) . '</b><small>de ' . money($s['total']) . ' en total</small></div></div>
<div class="col-sm-6"><div class="kpi"><span>Vencido</span><b class="' . ($s['vencido'] > 0 ? 'text-danger' : '') . '">' . money($s['vencido']) . '</b><small>pagado: ' . money($s['pagado']) . '</small></div></div></div></div></div>';

    echo '<div class="card card-sea mb-3"><div class="card-body"><h2 class="h5">Estado de cuenta</h2><div class="table-responsive"><table class="table table-sea align-middle mb-0"><thead><tr><th>Concepto</th><th>Vence</th><th class="text-end">Monto</th><th class="text-end">Pagado</th><th class="text-end">Saldo</th><th>Estado</th></tr></thead><tbody>';
    if (!$cuotas) echo '<tr><td colspan="6" class="text-muted text-center py-4">Este programa no tiene cuotas configuradas.</td></tr>';
    foreach ($cuotas as $c) echo '<tr><td>' . e($c['concepto']) . '</td><td>' . e(fdate($c['vencimiento'])) . '</td><td class="text-end">' . money($c['monto']) . '</td><td class="text-end">' . money($c['pagado']) . '</td><td class="text-end">' . money($c['estado'] === 'Cancelada' ? 0 : $c['monto'] - $c['pagado']) . '</td><td>' . badge(estado_cuota($c)) . '</td></tr>';
    echo '</tbody></table></div></div></div>';

    echo '<div class="row g-3"><div class="col-lg-6"><div class="card card-sea h-100"><div class="card-body"><h2 class="h5">Pagos recibidos</h2>';
    if (!$pagos) echo '<p class="text-muted mb-0">Aún no hay pagos.</p>';
    else {
        echo '<table class="table table-sea align-middle mb-0"><thead><tr><th>Folio</th><th>Fecha</th><th class="text-end">Monto</th><th>Método</th><th></th></tr></thead><tbody>';
        foreach ($pagos as $p) echo '<tr' . ($p['cancelado'] ? ' class="text-decoration-line-through text-muted"' : '') . '><td>' . e($p['folio']) . '</td><td>' . e(fdate($p['fecha'])) . '</td><td class="text-end">' . money($p['monto']) . '</td><td>' . e($p['metodo']) . ($p['cancelado'] ? ' ' . badge('Cancelado') : '') . '</td><td class="text-end"><a class="btn btn-icon" target="_blank" title="Recibo" href="' . e(url('pagos', 'recibo', ['id' => $p['id']])) . '"><i class="bi bi-receipt"></i></a></td></tr>';
        echo '</tbody></table>';
    }
    echo '</div></div></div><div class="col-lg-6"><div class="card card-sea h-100"><div class="card-body"><h2 class="h5">Calificaciones y examen oficial</h2>';
    if (!$evals && !$ofi) echo '<p class="text-muted mb-0">Sin calificaciones registradas.</p>';
    if ($evals) {
        echo '<table class="table table-sea align-middle"><thead><tr><th>Evaluación</th><th>Materia</th><th class="text-end">Calificación</th></tr></thead><tbody>';
        foreach ($evals as $ev) echo '<tr><td>' . e($ev['nombre']) . ' <small class="text-muted">' . e($ev['tipo']) . '</small></td><td>' . e($ev['materia'] ?? '—') . '</td><td class="text-end fw-semibold">' . ($ev['calificacion'] === null ? '—' : e((float)$ev['calificacion']) . ' / ' . e((float)$ev['valor_max'])) . '</td></tr>';
        echo '</tbody></table>';
    }
    foreach ($ofi as $o) echo '<div class="d-flex justify-content-between border rounded p-2 mb-2"><span>Examen oficial · ' . e(fdate($o['fecha'])) . ' · ' . e($o['sede']) . '</span>' . badge($o['resultado']) . '</div>';
    echo '</div></div></div></div>';
    layout_end();
    exit;
}

/* ----------------------------- Editar ----------------------------- */
if ($a === 'editar' || $a === 'actualizar') {
    require_perm('inscripciones', 'editar');
    $r = one(insc_base() . ' WHERE i.id=?', [(int)(g('id') ?: p('id'))]);
    if (!$r) redirect(url('inscripciones'));
    if ($a === 'actualizar') {
        csrf_check();
        $estado = in_array(p('estado'), ['Activa', 'Concluida', 'Baja'], true) ? p('estado') : $r['estado'];
        $fe = preg_match('/^\d{4}-\d{2}-\d{2}$/', p('fecha_examen')) ? p('fecha_examen') : null;
        q('UPDATE inscripciones SET guia_completa=?, fecha_examen=?, estado=?, notas=? WHERE id=?', [isset($_POST['guia_completa']) ? 1 : 0, $fe, $estado, p('notas') ?: null, $r['id']]);
        if ($estado === 'Baja' && $r['estado'] !== 'Baja') q("UPDATE cuotas SET estado='Cancelada' WHERE inscripcion_id=? AND estado='Pendiente' AND pagado=0", [$r['id']]);
        if ($estado !== 'Baja' && $r['estado'] === 'Baja') q("UPDATE cuotas SET estado='Pendiente' WHERE inscripcion_id=? AND estado='Cancelada'", [$r['id']]);
        flash('Inscripción actualizada.' . ($estado === 'Baja' && $r['estado'] !== 'Baja' ? ' Las cuotas pendientes sin pago se cancelaron.' : ''));
        redirect(url('inscripciones', 'ver', ['id' => $r['id']]));
    }
    layout_start('Editar inscripción ' . $r['folio'], 'inscripciones');
    echo '<div class="card card-sea form-card"><div class="card-body"><p class="mb-3"><b>' . e(nombre_completo($r)) . '</b> · ' . e($r['grupo']) . '</p><form method="post" action="' . e(url('inscripciones', 'actualizar')) . '">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"><div class="row g-3">
<div class="col-md-4"><label class="form-label">Estado</label><select class="form-select" name="estado">';
    foreach (['Activa', 'Concluida', 'Baja'] as $o) echo '<option' . ($r['estado'] === $o ? ' selected' : '') . '>' . $o . '</option>';
    echo '</select><div class="form-text">Al dar de baja se cancelan las cuotas pendientes sin pago.</div></div>
<div class="col-md-4"><label class="form-label">Fecha de examen individual</label><input class="form-control" type="date" name="fecha_examen" value="' . e($r['fecha_examen']) . '"><div class="form-text">Vacío: usa la del grupo (' . e($r['g_examen'] ? fdate($r['g_examen']) : 'por definir') . ').</div></div>
<div class="col-md-4"><div class="form-check form-switch mt-md-4 pt-md-2"><input class="form-check-input" type="checkbox" name="guia_completa" id="gc" value="1"' . ($r['guia_completa'] ? ' checked' : '') . '><label class="form-check-label" for="gc">Guía de estudio completa</label></div></div>
<div class="col-12"><label class="form-label">Notas</label><textarea class="form-control" name="notas" rows="3">' . e($r['notas']) . '</textarea></div></div>
<p class="small text-muted mt-3 mb-0">Los documentos (certificado de secundaria, CURP, INE) se marcan en el expediente del <a href="' . e(url('estudiantes', 'editar', ['id' => $r['estudiante_id']])) . '">estudiante</a>.</p>
<div class="d-flex gap-2 mt-4"><button class="btn btn-sea">Guardar</button><a class="btn btn-light" href="' . e(url('inscripciones', 'ver', ['id' => $r['id']])) . '">Cancelar</a></div></form>';
    if (can('inscripciones', 'eliminar')) echo '<hr><form method="post" action="' . e(url('inscripciones', 'eliminar')) . '" data-confirm="¿Eliminar la inscripción con su calendario de pagos, asistencia y calificaciones? Solo es posible si no tiene pagos.">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Eliminar inscripción</button></form>';
    echo '</div></div>';
    layout_end();
    exit;
}

if ($a === 'eliminar') {
    csrf_check();
    require_perm('inscripciones', 'eliminar');
    $id = (int)p('id');
    if (val('SELECT COUNT(*) FROM pagos WHERE inscripcion_id=? AND cancelado=0', [$id])) { flash('No se puede eliminar: la inscripción tiene pagos. Cancela los pagos o da de baja la inscripción.', 'warning'); redirect(url('inscripciones', 'ver', ['id' => $id])); }
    q('DELETE FROM pagos WHERE inscripcion_id=?', [$id]);
    q('DELETE FROM inscripciones WHERE id=?', [$id]);
    flash('Inscripción eliminada.');
    redirect(url('inscripciones'));
}

/* ----------------------------- Contrato ----------------------------- */
if ($a === 'contrato') {
    require_perm('inscripciones');
    $r = one(insc_base() . ' WHERE i.id=?', [(int)g('id')]);
    if (!$r) exit('No existe');
    $pr = one('SELECT p.*, n.nombre nivel FROM programas p LEFT JOIN niveles n ON n.id=p.nivel_id WHERE p.id=?', [$r['programa_id']]);
    $cuotas = all("SELECT * FROM cuotas WHERE inscripcion_id=? AND estado<>'Cancelada' ORDER BY vencimiento, numero", [$r['id']]);
    $tot = array_sum(array_column($cuotas, 'monto'));
    $i = institucion();
    $filas = array_map(fn($c) => [$c['concepto'], fdate($c['vencimiento']), money($c['monto'])], $cuotas);
    ob_start();
    echo '<div class="contrato"><p>Contrato de prestación de servicios educativos que celebran, por una parte, <b>' . e($i['nombre']) . '</b> («la Institución»), con domicilio en ' . e($i['direccion']) . ', y por la otra <b>' . e(nombre_completo($r)) . '</b>' . ($r['curp'] ? ', con CURP ' . e($r['curp']) : '') . ' («el Alumno»), al tenor de las siguientes cláusulas:</p>
<h2>Primera. Objeto</h2><p>La Institución impartirá al Alumno el programa <b>' . e($r['programa']) . '</b>' . ($pr['duracion'] ? ' con duración de ' . e($pr['duracion']) : '') . ', en el grupo <b>' . e($r['grupo']) . '</b>' . ($r['fecha_inicio'] ? ', con inicio el ' . e(fdate($r['fecha_inicio'], true)) : '') . '.</p>
<h2>Segunda. Costo y forma de pago</h2><p>El Alumno se obliga a cubrir la cantidad total de <b>' . money($tot) . '</b> (' . e(numero_letras((float)$tot)) . ')' . ((float)$r['descuento'] > 0 ? ', que ya incluye un descuento de ' . (float)$r['descuento'] . '% en colegiaturas' : '') . ', conforme al calendario de pagos anexo. Los pagos se realizarán en las oficinas de la Institución o por transferencia, y se entregará recibo por cada uno.</p>
<h2>Tercera. Documentación</h2><p>El Alumno entregará copia de su CURP, identificación oficial (INE) y, en su caso, certificado de estudios del nivel anterior. La Institución no podrá tramitar evaluaciones ni certificaciones sin la documentación completa.</p>
<h2>Cuarta. Evaluación y certificación</h2><p>Cuando el programa conduzca a una evaluación oficial (por ejemplo, la acreditación de conocimientos conforme al Acuerdo 286 de la SEP y su modificatorio 02/04/17), dicha evaluación y la emisión del certificado o título corresponden a la autoridad educativa competente. La Institución se compromete a preparar y acompañar al Alumno en el proceso.</p>
<h2>Quinta. Bajas</h2><p>Si el Alumno decide darse de baja, deberá notificarlo por escrito. Las cantidades pagadas por servicios ya prestados no son reembolsables, salvo lo que acuerden las partes por escrito.</p>
<h2>Sexta. Datos personales</h2><p>Los datos personales del Alumno se tratarán conforme al aviso de privacidad de la Institución y la Ley Federal de Protección de Datos Personales en Posesión de los Particulares.</p>
<p>Leído el presente contrato, las partes lo firman en Morelia, Michoacán, el ' . e(fdate($r['fecha'], true)) . '.</p>
<h2>Anexo. Calendario de pagos</h2><table><thead><tr><th>Concepto</th><th>Vencimiento</th><th>Monto</th></tr></thead><tbody>';
    foreach ($filas as $f) echo '<tr><td>' . e($f[0]) . '</td><td>' . e($f[1]) . '</td><td>' . e($f[2]) . '</td></tr>';
    echo '</tbody></table><div class="firma"><div>' . e($i['nombre']) . '</div><div>' . e(nombre_completo($r)) . '<br><small>El Alumno (o su tutor)</small></div></div>
<p style="margin-top:24px;font-size:10px;color:#6b7a74">Modelo de contrato generado por el sistema. Revísalo con tu asesor legal antes de usarlo.</p></div>';
    $cuerpo = ob_get_clean();
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Contrato ' . e($r['folio']) . '</title><link rel="stylesheet" href="assets/print.css"><style>@page{size:letter;margin:16mm}</style></head><body><div class="tools"><button onclick="window.print()">Imprimir / Guardar como PDF</button><a href="javascript:history.back()">Volver</a></div><header class="ph"><img src="assets/logo-sea.svg" alt=""><div><b>' . e($i['nombre']) . '</b><span>' . e($i['direccion']) . '</span></div><small>Folio ' . e($r['folio']) . '</small></header><h1>Contrato de prestación de servicios educativos</h1>' . $cuerpo . '</body></html>';
    exit;
}

/* ----------------------------- Listado, Excel y PDF ----------------------------- */
require_perm('inscripciones');
[$w, $par] = insc_filtros();
$verSaldo = can('pagos');
if ($a === 'excel' || $a === 'imprimir') {
    $rows = all(insc_base() . $w . ' ORDER BY g.nombre, e.apellidos, e.nombre', $par);
    $head = ['Folio', 'Alumno', 'CURP', 'Grupo', 'Programa', 'Inscripción', 'Secundaria', 'CURP (doc.)', 'INE', 'Guía', 'Examen', 'Estado'];
    if ($verSaldo) array_push($head, 'Saldo', 'Vencido');
    $out = array_map(function ($r) use ($verSaldo) {
        $o = [$r['folio'], nombre_completo($r), $r['curp'], $r['grupo'], $r['programa'], fdate($r['fecha']), $r['doc_secundaria'] ? 'Sí' : 'Falta', $r['doc_curp'] ? 'Sí' : 'Falta', $r['doc_ine'] ? 'Sí' : 'Falta', $r['guia_completa'] ? 'Completa' : 'Pendiente', $r['examen'] ? fdate($r['examen']) : 'Por definir', insc_estado_txt($r)];
        if ($verSaldo) array_push($o, money($r['saldo']), money($r['vencido']));
        return $o;
    }, $rows);
    if ($a === 'excel') csv_out('inscripciones', $head, $out);
    print_page('Inscripciones', g('grupo') ? 'Grupo: ' . val('SELECT nombre FROM grupos WHERE id=?', [(int)g('grupo')]) : '', $head, $out, ['horizontal' => true]);
}
$total = (int)val('SELECT COUNT(*) FROM inscripciones i JOIN estudiantes e ON e.id=i.estudiante_id JOIN grupos g ON g.id=i.grupo_id' . $w, $par);
$pag = max(1, (int)g('pag', '1'));
$rows = all(insc_base() . $w . ' ORDER BY i.estado, g.nombre, e.apellidos LIMIT 15 OFFSET ' . (($pag - 1) * 15), $par);
$qs = array_filter(['m' => 'inscripciones', 'q' => g('q'), 'grupo' => g('grupo'), 'estado' => g('estado'), 'pend' => g('pend')], fn($v) => $v !== '');
layout_start('Inscripciones', 'inscripciones', can('inscripciones', 'crear') ? '<a class="btn btn-sea" href="' . e(url('inscripciones', 'nuevo', g('grupo') ? ['grupo' => g('grupo')] : [])) . '"><i class="bi bi-plus-lg"></i> Nueva inscripción</a>' : '');
echo '<div class="card card-sea"><div class="card-body"><form class="toolbar" method="get"><input type="hidden" name="m" value="inscripciones"><div class="input-group search"><span class="input-group-text"><i class="bi bi-search"></i></span><input class="form-control" name="q" value="' . e(g('q')) . '" placeholder="Alumno, CURP, matrícula o folio"></div>';
echo '<select class="form-select" name="grupo" onchange="this.form.submit()"><option value="">Grupo: todos</option>';
foreach (all("SELECT g.id, g.nombre FROM grupos g ORDER BY g.estado='Concluido', g.nombre") as $gr) echo '<option value="' . $gr['id'] . '"' . (g('grupo') == $gr['id'] ? ' selected' : '') . '>' . e($gr['nombre']) . '</option>';
echo '</select><select class="form-select" name="estado" onchange="this.form.submit()"><option value="">Estado: todos</option>';
foreach (['Activa', 'Concluida', 'Baja'] as $o) echo '<option' . (g('estado') === $o ? ' selected' : '') . '>' . $o . '</option>';
echo '</select><select class="form-select" name="pend" onchange="this.form.submit()"><option value="">Pendientes: todos</option><option value="docs"' . (g('pend') === 'docs' ? ' selected' : '') . '>Faltan documentos</option><option value="guia"' . (g('pend') === 'guia' ? ' selected' : '') . '>Guía pendiente</option>' . ($verSaldo ? '<option value="adeudo"' . (g('pend') === 'adeudo' ? ' selected' : '') . '>Con adeudo vencido</option>' : '') . '</select>';
echo '<button class="btn btn-outline-sea">Filtrar</button><div class="ms-auto d-flex gap-2">' . botones_export('inscripciones', $qs) . '</div></form>';
echo '<div class="table-responsive"><table class="table table-sea align-middle"><thead><tr><th>Alumno</th><th>Grupo</th><th>Documentos</th><th>Guía</th><th>Examen</th>' . ($verSaldo ? '<th class="text-end">Saldo</th>' : '') . '<th>Estado</th><th></th></tr></thead><tbody>';
if (!$rows) echo '<tr><td colspan="8" class="text-center text-muted py-5">No hay inscripciones con estos filtros.</td></tr>';
foreach ($rows as $r) {
    $est = insc_estado_txt($r);
    $d = $r['examen'] ? (int)((strtotime($r['examen']) - strtotime(hoy())) / 86400) : null;
    echo '<tr><td><a class="fw-semibold text-reset" href="' . e(url('inscripciones', 'ver', ['id' => $r['id']])) . '">' . e(nombre_completo($r)) . '</a><div class="small text-muted">' . e($r['folio']) . ' · ' . e($r['curp'] ?: 'Sin CURP') . '</div></td><td>' . e($r['grupo']) . '<div class="small text-muted">' . e($r['programa']) . '</div></td><td class="text-nowrap">' . docs_chips($r) . '</td><td>' . ($r['guia_completa'] ? '<span class="tag tag-ok">✓ Completa</span>' : '<span class="tag tag-bad">Pendiente</span>') . '</td><td class="text-nowrap">' . e($r['examen'] ? fdate($r['examen']) : 'Por definir') . ($d !== null && $d >= 0 && $d <= 30 ? '<div><span class="tag tag-warn">en ' . $d . ' días</span></div>' : '') . '</td>';
    if ($verSaldo) echo '<td class="text-end text-nowrap">' . money($r['saldo']) . ($r['vencido'] > 0 ? '<div class="small text-danger">vencido ' . money($r['vencido']) . '</div>' : '') . '</td>';
    echo '<td>' . tag_estado($est) . '</td><td class="text-end text-nowrap"><a class="btn btn-icon" title="Ver detalle" href="' . e(url('inscripciones', 'ver', ['id' => $r['id']])) . '"><i class="bi bi-eye"></i></a>' . (can('pagos', 'crear') && $r['saldo'] > 0 ? '<a class="btn btn-icon" title="Cobrar" href="' . e(url('pagos', 'cobrar', ['inscripcion' => $r['id']])) . '"><i class="bi bi-cash-coin"></i></a>' : '') . '</td></tr>';
}
echo '</tbody></table></div>' . paginacion($total, $pag, 15, $qs) . '</div></div>';
layout_end();
