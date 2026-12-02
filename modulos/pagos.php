<?php
/** Pago de cuotas: cobro aplicado a las cuotas más antiguas, recibo de caja, cancelación y reporte. */
$a = g('a', 'lista');

/* ----------------------------- Registrar cobro ----------------------------- */
if ($a === 'registrar') {
    csrf_check();
    require_perm('pagos', 'crear');
    $iid = (int)p('inscripcion_id');
    $metodo = in_array(p('metodo'), ['Efectivo', 'Transferencia', 'Tarjeta', 'Depósito'], true) ? p('metodo') : 'Efectivo';
    $fecha = preg_match('/^\d{4}-\d{2}-\d{2}$/', p('fecha')) ? p('fecha') : hoy();
    try {
        $pid = aplicar_pago($iid, round((float)str_replace(',', '', p('monto')), 2), $fecha, $metodo, p('referencia'), p('notas'));
        flash('Pago registrado. Puedes imprimir el recibo.');
        redirect(url('pagos', 'recibo', ['id' => $pid, 'nuevo' => 1]));
    } catch (Throwable $ex) {
        flash($ex->getMessage(), 'danger');
        redirect(url('pagos', 'cobrar', ['inscripcion' => $iid]));
    }
}

/* ----------------------------- Pantalla de cobro ----------------------------- */
if ($a === 'cobrar') {
    require_perm('pagos', 'crear');
    $iid = (int)g('inscripcion');
    layout_start('Cobrar cuota', 'pagos');
    if (!$iid) {
        $ops = all("SELECT * FROM (SELECT i.id, CONCAT(e.apellidos,' ',e.nombre,' · ',g.nombre) l, (SELECT SUM(c.monto-c.pagado) FROM cuotas c WHERE c.inscripcion_id=i.id AND c.estado IN ('Pendiente','Parcial')) saldo FROM inscripciones i JOIN estudiantes e ON e.id=i.estudiante_id JOIN grupos g ON g.id=i.grupo_id WHERE i.estado='Activa') x WHERE saldo>0 ORDER BY l");
        echo '<div class="card card-sea form-card"><div class="card-body"><form method="get" class="row g-3 align-items-end"><input type="hidden" name="m" value="pagos"><input type="hidden" name="a" value="cobrar"><div class="col-md-9"><label class="form-label">Alumno con saldo pendiente</label><select class="form-select" name="inscripcion" required><option value="">Selecciona…</option>';
        foreach ($ops as $o) echo '<option value="' . $o['id'] . '">' . e($o['l'] . ' · saldo ' . money($o['saldo'])) . '</option>';
        echo '</select></div><div class="col-md-3"><button class="btn btn-sea w-100">Continuar</button></div></form>' . (!$ops ? '<p class="text-muted mt-3 mb-0">No hay alumnos con saldo pendiente.</p>' : '') . '</div></div>';
        layout_end();
        exit;
    }
    $r = one("SELECT i.*, e.nombre, e.apellidos, e.matricula, g.nombre grupo, p.nombre programa FROM inscripciones i JOIN estudiantes e ON e.id=i.estudiante_id JOIN grupos g ON g.id=i.grupo_id JOIN programas p ON p.id=g.programa_id WHERE i.id=?", [$iid]);
    if (!$r) { echo '<div class="alert alert-warning">La inscripción no existe.</div>'; layout_end(); exit; }
    $cuotas = all("SELECT * FROM cuotas WHERE inscripcion_id=? AND estado IN ('Pendiente','Parcial') ORDER BY vencimiento, numero", [$iid]);
    $s = saldo_inscripcion($iid);
    $sig = $cuotas ? round($cuotas[0]['monto'] - $cuotas[0]['pagado'], 2) : 0;
    echo '<div class="row g-3"><div class="col-lg-5"><div class="card card-sea"><div class="card-body"><h2 class="h4 mb-1">' . e(nombre_completo($r)) . '</h2><div class="text-muted mb-3">' . e($r['matricula']) . ' · ' . e($r['grupo']) . ' · ' . e($r['programa']) . '</div>
<div class="row g-2 mb-3"><div class="col-6"><div class="kpi hl"><span>Saldo</span><b>' . money($s['saldo']) . '</b></div></div><div class="col-6"><div class="kpi"><span>Vencido</span><b class="' . ($s['vencido'] > 0 ? 'text-danger' : '') . '">' . money($s['vencido']) . '</b></div></div></div>
<form method="post" action="' . e(url('pagos', 'registrar')) . '" class="needs-check" novalidate>' . csrf_field() . '<input type="hidden" name="inscripcion_id" value="' . $iid . '">
<label class="form-label">Monto a cobrar</label><div class="input-group mb-2"><span class="input-group-text">$</span><input class="form-control form-control-lg" type="number" step="0.01" min="0.01" max="' . e($s['saldo']) . '" name="monto" id="monto" value="' . e($sig) . '" required></div>
<div class="d-flex flex-wrap gap-2 mb-3">' . ($sig ? '<button type="button" class="btn btn-sm btn-outline-sea" data-monto="' . e($sig) . '">Siguiente cuota ' . money($sig) . '</button>' : '') . ($s['vencido'] > 0 ? '<button type="button" class="btn btn-sm btn-outline-sea" data-monto="' . e(round($s['vencido'], 2)) . '">Lo vencido ' . money($s['vencido']) . '</button>' : '') . '<button type="button" class="btn btn-sm btn-outline-sea" data-monto="' . e(round($s['saldo'], 2)) . '">Liquidar ' . money($s['saldo']) . '</button></div>
<div class="row g-2"><div class="col-6"><label class="form-label">Fecha</label><input class="form-control" type="date" name="fecha" value="' . hoy() . '" required></div><div class="col-6"><label class="form-label">Método</label><select class="form-select" name="metodo"><option>Efectivo</option><option>Transferencia</option><option>Tarjeta</option><option>Depósito</option></select></div>
<div class="col-12"><label class="form-label">Referencia</label><input class="form-control" name="referencia" placeholder="Número de transferencia o autorización (opcional)"></div><div class="col-12"><label class="form-label">Notas</label><input class="form-control" name="notas"></div></div>
<button class="btn btn-sea btn-lg w-100 mt-3"><i class="bi bi-check-lg"></i> Registrar pago</button><p class="small text-muted mt-2 mb-0">El pago se aplica primero a las cuotas más antiguas.</p></form></div></div></div>';
    echo '<div class="col-lg-7"><div class="card card-sea"><div class="card-body"><h2 class="h5">Cuotas pendientes</h2><div class="table-responsive"><table class="table table-sea align-middle mb-0"><thead><tr><th>Concepto</th><th>Vence</th><th class="text-end">Monto</th><th class="text-end">Pagado</th><th class="text-end">Por pagar</th><th>Estado</th></tr></thead><tbody>';
    foreach ($cuotas as $c) echo '<tr><td>' . e($c['concepto']) . '</td><td>' . e(fdate($c['vencimiento'])) . '</td><td class="text-end">' . money($c['monto']) . '</td><td class="text-end">' . money($c['pagado']) . '</td><td class="text-end fw-semibold">' . money($c['monto'] - $c['pagado']) . '</td><td>' . badge(estado_cuota($c)) . '</td></tr>';
    if (!$cuotas) echo '<tr><td colspan="6" class="text-center text-muted py-4">No hay cuotas pendientes.</td></tr>';
    echo '</tbody></table></div><a class="small" href="' . e(url('inscripciones', 'ver', ['id' => $iid])) . '">Ver estado de cuenta completo</a></div></div></div></div>';
    layout_end('<script>document.querySelectorAll("[data-monto]").forEach(function(b){b.addEventListener("click",function(){document.getElementById("monto").value=b.dataset.monto})})</script>');
    exit;
}

/* ----------------------------- Recibo de caja ----------------------------- */
if ($a === 'recibo') {
    require_perm('pagos');
    $p = one("SELECT pg.*, u.nombre cobro, i.folio insc_folio, i.id iid, e.nombre, e.apellidos, e.matricula, e.curp, g.nombre grupo, pr.nombre programa FROM pagos pg JOIN inscripciones i ON i.id=pg.inscripcion_id JOIN estudiantes e ON e.id=i.estudiante_id JOIN grupos g ON g.id=i.grupo_id JOIN programas pr ON pr.id=g.programa_id LEFT JOIN usuarios u ON u.id=pg.usuario_id WHERE pg.id=?", [(int)g('id')]);
    if (!$p) exit('Recibo no encontrado');
    $det = all('SELECT d.monto, c.concepto, c.vencimiento FROM pago_detalle d JOIN cuotas c ON c.id=d.cuota_id WHERE d.pago_id=? ORDER BY c.vencimiento, c.numero', [$p['id']]);
    $s = saldo_inscripcion((int)$p['iid']);
    $i = institucion();
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Recibo ' . e($p['folio']) . '</title><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="assets/print.css"><style>@page{size:letter;margin:14mm}</style></head><body>
<div class="tools"><button onclick="window.print()">Imprimir / Guardar como PDF</button><a href="' . e(url('pagos', 'cobrar', ['inscripcion' => $p['iid']])) . '">Nuevo cobro a este alumno</a><a href="' . e(url('pagos')) . '">Ir a pagos</a></div>
<header class="ph"><img src="assets/logo-sea.svg" alt=""><div><b>' . e($i['nombre']) . '</b><span>' . e(trim(($i['direccion'] ?? '') . ' · ' . ($i['telefono'] ?? ''), ' ·')) . '</span></div><small>RECIBO DE CAJA</small></header>
<div class="recibo">' . ($p['cancelado'] ? '<p style="color:#b23d27;font-weight:700;font-size:16px">PAGO CANCELADO</p>' : '') . '
<div class="fila"><span>Folio: <b>' . e($p['folio']) . '</b></span><span>Fecha: <b>' . e(fdate($p['fecha'], true)) . '</b></span></div>
<div class="fila"><span>Recibimos de: <b>' . e(nombre_completo($p)) . '</b></span><span>Matrícula: <b>' . e($p['matricula']) . '</b></span></div>
<div class="fila"><span>Programa: ' . e($p['programa']) . '</span><span>Grupo: ' . e($p['grupo']) . '</span></div>
<div class="fila" style="margin-top:12px"><span>La cantidad de:</span><span class="monto">' . money($p['monto']) . '</span></div>
<div class="fila"><span><i>(' . e(numero_letras((float)$p['monto'])) . ')</i></span></div>
<table style="margin-top:12px"><thead><tr><th>Concepto</th><th>Vencimiento</th><th style="text-align:right">Importe</th></tr></thead><tbody>';
    foreach ($det as $d) echo '<tr><td>' . e($d['concepto']) . '</td><td>' . e(fdate($d['vencimiento'])) . '</td><td style="text-align:right">' . money($d['monto']) . '</td></tr>';
    echo '</tbody></table>
<div class="fila" style="margin-top:10px"><span>Forma de pago: <b>' . e($p['metodo']) . '</b>' . ($p['referencia'] ? ' · Ref. ' . e($p['referencia']) : '') . '</span><span>Saldo pendiente después de este pago: <b>' . money($s['saldo']) . '</b></span></div>
' . ($p['notas'] ? '<div class="fila"><span>Notas: ' . e($p['notas']) . '</span></div>' : '') . '
<div class="firma"><div>Recibió: ' . e($p['cobro'] ?? '') . '</div><div>Sello de la institución</div></div></div>
<p class="pf">Conserve este recibo. Cualquier aclaración: ' . e($i['telefono'] ?? '') . ' · ' . e($i['correo'] ?? '') . '</p></body></html>';
    exit;
}

/* ----------------------------- Cancelar pago ----------------------------- */
if ($a === 'cancelar') {
    csrf_check();
    require_perm('pagos', 'eliminar');
    try { cancelar_pago((int)p('id')); flash('Pago cancelado. Las cuotas volvieron a quedar pendientes.'); }
    catch (Throwable $ex) { flash($ex->getMessage(), 'warning'); }
    redirect(url('pagos'));
}

/* ----------------------------- Listado ----------------------------- */
require_perm('pagos');
$desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', g('desde')) ? g('desde') : date('Y-m-01');
$hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', g('hasta')) ? g('hasta') : hoy();
$w = ['pg.fecha BETWEEN ? AND ?'];
$par = [$desde, $hasta];
if (g('metodo') !== '') { $w[] = 'pg.metodo=?'; $par[] = g('metodo'); }
if (g('q') !== '') { $w[] = str_replace('LIKE', sql_like(), '(e.nombre LIKE ? OR e.apellidos LIKE ? OR pg.folio LIKE ? OR e.matricula LIKE ?)'); array_push($par, ...array_fill(0, 4, '%' . g('q') . '%')); }
if (g('cancelados') !== '1') $w[] = 'pg.cancelado=0';
$sqlB = ' FROM pagos pg JOIN inscripciones i ON i.id=pg.inscripcion_id JOIN estudiantes e ON e.id=i.estudiante_id JOIN grupos g ON g.id=i.grupo_id LEFT JOIN usuarios u ON u.id=pg.usuario_id WHERE ' . implode(' AND ', $w);
$sel = 'SELECT pg.*, e.nombre, e.apellidos, e.matricula, g.nombre grupo, u.nombre cobro';
if ($a === 'excel' || $a === 'imprimir') {
    $rows = all($sel . $sqlB . ' ORDER BY pg.fecha, pg.id', $par);
    $head = ['Folio', 'Fecha', 'Alumno', 'Matrícula', 'Grupo', 'Método', 'Referencia', 'Monto', 'Cobró', 'Estado'];
    $out = array_map(fn($r) => [$r['folio'], fdate($r['fecha']), nombre_completo($r), $r['matricula'], $r['grupo'], $r['metodo'], $r['referencia'], money($r['monto']), $r['cobro'], $r['cancelado'] ? 'Cancelado' : 'Vigente'], $rows);
    $tot = array_sum(array_map(fn($r) => $r['cancelado'] ? 0 : (float)$r['monto'], $rows));
    if ($a === 'excel') csv_out('pagos', $head, $out);
    print_page('Reporte de pagos', 'Del ' . fdate($desde) . ' al ' . fdate($hasta) . ' · Total cobrado: ' . money($tot), $head, $out, ['horizontal' => true]);
}
$tot = one('SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN pg.cancelado=0 THEN pg.monto END),0) t' . $sqlB, $par);
$porMet = all('SELECT pg.metodo, SUM(pg.monto) t' . $sqlB . ' AND pg.cancelado=0 GROUP BY pg.metodo', $par);
$pag = max(1, (int)g('pag', '1'));
$rows = all($sel . $sqlB . ' ORDER BY pg.fecha DESC, pg.id DESC LIMIT 15 OFFSET ' . (($pag - 1) * 15), $par);
$qs = array_filter(['m' => 'pagos', 'q' => g('q'), 'desde' => $desde, 'hasta' => $hasta, 'metodo' => g('metodo'), 'cancelados' => g('cancelados')], fn($v) => $v !== '');
layout_start('Pago de cuotas', 'pagos', can('pagos', 'crear') ? '<a class="btn btn-sea" href="' . e(url('pagos', 'cobrar')) . '"><i class="bi bi-cash-coin"></i> Cobrar</a>' : '');
echo '<div class="row g-3 mb-3"><div class="col-sm-6 col-lg-3"><div class="kpi hl"><span>Total cobrado</span><b>' . money($tot['t']) . '</b><small>' . e(fdate($desde)) . ' – ' . e(fdate($hasta)) . '</small></div></div>';
foreach ($porMet as $pm) echo '<div class="col-sm-6 col-lg-3"><div class="kpi"><span>' . e($pm['metodo']) . '</span><b>' . money($pm['t']) . '</b></div></div>';
echo '</div><div class="card card-sea"><div class="card-body"><form class="toolbar" method="get"><input type="hidden" name="m" value="pagos"><div class="input-group search"><span class="input-group-text"><i class="bi bi-search"></i></span><input class="form-control" name="q" value="' . e(g('q')) . '" placeholder="Alumno, matrícula o folio"></div>
<label class="small text-muted">Del</label><input class="form-control w-auto" type="date" name="desde" value="' . e($desde) . '"><label class="small text-muted">al</label><input class="form-control w-auto" type="date" name="hasta" value="' . e($hasta) . '">
<select class="form-select" name="metodo"><option value="">Método: todos</option>';
foreach (['Efectivo', 'Transferencia', 'Tarjeta', 'Depósito'] as $o) echo '<option' . (g('metodo') === $o ? ' selected' : '') . '>' . $o . '</option>';
echo '</select><div class="form-check"><input class="form-check-input" type="checkbox" name="cancelados" value="1" id="cc"' . (g('cancelados') === '1' ? ' checked' : '') . '><label class="form-check-label small" for="cc">Incluir cancelados</label></div><button class="btn btn-outline-sea">Filtrar</button><div class="ms-auto d-flex gap-2">' . botones_export('pagos', $qs) . '</div></form>';
echo '<div class="table-responsive"><table class="table table-sea align-middle"><thead><tr><th>Folio</th><th>Fecha</th><th>Alumno</th><th>Grupo</th><th>Método</th><th class="text-end">Monto</th><th>Cobró</th><th></th></tr></thead><tbody>';
if (!$rows) echo '<tr><td colspan="8" class="text-center text-muted py-5">No hay pagos en este periodo.</td></tr>';
foreach ($rows as $r) {
    echo '<tr' . ($r['cancelado'] ? ' class="text-muted"' : '') . '><td class="fw-semibold">' . e($r['folio']) . '</td><td>' . e(fdate($r['fecha'])) . '</td><td>' . e(nombre_completo($r)) . '<div class="small text-muted">' . e($r['matricula']) . '</div></td><td>' . e($r['grupo']) . '</td><td>' . e($r['metodo']) . ($r['cancelado'] ? ' ' . badge('Cancelado') : '') . '</td><td class="text-end fw-semibold">' . money($r['monto']) . '</td><td class="small">' . e($r['cobro']) . '</td><td class="text-end text-nowrap"><a class="btn btn-icon" title="Recibo" target="_blank" href="' . e(url('pagos', 'recibo', ['id' => $r['id']])) . '"><i class="bi bi-receipt"></i></a>';
    if (can('pagos', 'eliminar') && !$r['cancelado']) echo '<form class="d-inline" method="post" action="' . e(url('pagos', 'cancelar')) . '" data-confirm="¿Cancelar el pago ' . e($r['folio']) . ' por ' . money($r['monto']) . '? Las cuotas volverán a quedar pendientes.">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn btn-icon text-danger" title="Cancelar pago"><i class="bi bi-x-circle"></i></button></form>';
    echo '</td></tr>';
}
echo '</tbody></table></div>' . paginacion((int)$tot['n'], $pag, 15, $qs) . '</div></div>';
layout_end();
