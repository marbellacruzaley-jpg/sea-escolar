<?php
require_perm('dashboard');
$cobro = can('pagos');

$k = [
    'est' => (int)val("SELECT COUNT(*) FROM estudiantes WHERE estado='Activo'"),
    'ins' => (int)val("SELECT COUNT(*) FROM inscripciones WHERE estado='Activa'"),
    'grp' => (int)val("SELECT COUNT(*) FROM grupos WHERE estado IN ('Abierto','En curso')"),
    'doc' => (int)val("SELECT COUNT(*) FROM estudiantes WHERE estado='Activo' AND (doc_secundaria=0 OR doc_curp=0 OR doc_ine=0)"),
    'guia' => (int)val("SELECT COUNT(*) FROM inscripciones WHERE estado='Activa' AND guia_completa=0"),
    'exa' => (int)val("SELECT COUNT(*) FROM inscripciones i JOIN grupos g ON g.id=i.grupo_id WHERE i.estado='Activa' AND COALESCE(i.fecha_examen,g.fecha_examen) BETWEEN CURRENT_DATE AND ?", [date('Y-m-d', strtotime('+30 days'))]),
];
if ($cobro) {
    $k['mes'] = (float)val("SELECT COALESCE(SUM(monto),0) FROM pagos WHERE cancelado=0 AND fecha >= ?", [date('Y-m-01')]);
    $k['venc'] = (float)val("SELECT COALESCE(SUM(c.monto-c.pagado),0) FROM cuotas c JOIN inscripciones i ON i.id=c.inscripcion_id WHERE i.estado='Activa' AND c.estado IN ('Pendiente','Parcial') AND c.vencimiento < CURRENT_DATE");
    $k['deud'] = (int)val("SELECT COUNT(DISTINCT c.inscripcion_id) FROM cuotas c JOIN inscripciones i ON i.id=c.inscripcion_id WHERE i.estado='Activa' AND c.estado IN ('Pendiente','Parcial') AND c.vencimiento < CURRENT_DATE");
    $meses = [];
    for ($i = 5; $i >= 0; $i--) $meses[date('Y-m', strtotime("first day of -$i month"))] = 0;
    foreach (all('SELECT ' . sql_anio_mes('fecha') . ' m, SUM(monto) t FROM pagos WHERE cancelado=0 AND fecha >= ? GROUP BY ' . sql_anio_mes('fecha'), [array_key_first($meses) . '-01']) as $r) if (isset($meses[$r['m']])) $meses[$r['m']] = (float)$r['t'];
}
$porProg = all("SELECT p.nombre, COUNT(i.id) n FROM programas p LEFT JOIN grupos g ON g.programa_id=p.id LEFT JOIN inscripciones i ON i.grupo_id=g.id AND i.estado='Activa' WHERE p.estado='Activo' GROUP BY p.id ORDER BY n DESC");
$examenes = all("SELECT g.id, g.nombre, g.fecha_examen, p.nombre programa, (SELECT COUNT(*) FROM inscripciones i WHERE i.grupo_id=g.id AND i.estado='Activa') n,
  (SELECT COUNT(*) FROM inscripciones i JOIN estudiantes e ON e.id=i.estudiante_id WHERE i.grupo_id=g.id AND i.estado='Activa' AND i.guia_completa=1 AND e.doc_secundaria=1 AND e.doc_curp=1 AND e.doc_ine=1) listos
  FROM grupos g JOIN programas p ON p.id=g.programa_id WHERE g.fecha_examen >= CURRENT_DATE AND g.estado<>'Cancelado' ORDER BY g.fecha_examen LIMIT 6");

$acc = (can('inscripciones', 'crear') ? '<a class="btn btn-sea" href="' . e(url('inscripciones', 'nuevo')) . '"><i class="bi bi-person-plus"></i> Inscribir</a>' : '') . ($cobro && can('pagos', 'crear') ? '<a class="btn btn-outline-sea" href="' . e(url('pagos', 'cobrar')) . '"><i class="bi bi-cash-coin"></i> Cobrar</a>' : '');
layout_start('Tablero', 'dashboard', $acc);
$i = institucion();
echo '<p class="lead-help mb-4">Hola, ' . e(usuario()['nombre']) . '. Así va ' . e($i['siglas'] ?? 'SEA') . ' hoy, ' . e(fdate(hoy(), true)) . '.</p>';
echo '<div class="row g-3 mb-4">';
$card = fn($t, $v, $s = '', $hl = false, $href = '') => '<div class="col-6 col-lg-3">' . ($href ? '<a class="text-reset text-decoration-none" href="' . e($href) . '">' : '') . '<div class="kpi' . ($hl ? ' hl' : '') . '"><span>' . e($t) . '</span><b>' . $v . '</b><small>' . e($s) . '</small></div>' . ($href ? '</a>' : '') . '</div>';
echo $card('Estudiantes activos', number_format($k['est']), $k['ins'] . ' inscripciones activas', true, can('estudiantes') ? url('estudiantes') : '');
if ($cobro) {
    echo $card('Ingresos del mes', money($k['mes']), 'pagos registrados en ' . MESES_L[(int)date('n') - 1], false, url('pagos'));
    echo $card('Adeudo vencido', money($k['venc']), $k['deud'] . ' alumno(s) con pagos atrasados', false, url('reportes', 'adeudos'));
} else {
    echo $card('Grupos activos', (string)$k['grp'], 'abiertos o en curso');
    echo $card('Guía pendiente', (string)$k['guia'], 'inscripciones sin guía completa');
}
echo $card('Exámenes en 30 días', (string)$k['exa'], 'alumnos con examen próximo', false, can('reportes') ? url('reportes') : '');
echo '</div><div class="row g-3 mb-4">';
echo $card('Documentos incompletos', (string)$k['doc'], 'certificado, CURP o INE', false, can('estudiantes') ? url('estudiantes', 'lista', ['f_doc_secundaria' => '0']) : '');
echo $card('Guía de estudio pendiente', (string)$k['guia'], 'en inscripciones activas');
echo $card('Grupos activos', (string)$k['grp'], 'abiertos o en curso', false, can('grupos') ? url('grupos') : '');
echo $card('Programas', (string)count($porProg), 'con inscripción abierta', false, can('programas') ? url('programas') : '');
echo '</div><div class="row g-3">';
if ($cobro) echo '<div class="col-lg-7"><div class="card card-sea h-100"><div class="card-body"><h2 class="h5">Ingresos de los últimos 6 meses</h2><div class="chart-box"><canvas id="chIng"></canvas></div></div></div></div>';
echo '<div class="col-lg-' . ($cobro ? 5 : 6) . '"><div class="card card-sea h-100"><div class="card-body"><h2 class="h5">Alumnos por programa</h2><div class="chart-box"><canvas id="chProg"></canvas></div></div></div></div>';
echo '<div class="col-lg-' . ($cobro ? 12 : 6) . '"><div class="card card-sea"><div class="card-body"><h2 class="h5">Próximas fechas de examen</h2>';
if (!$examenes) echo '<p class="text-muted mb-0">No hay exámenes programados. Asigna la fecha en cada grupo.</p>';
else {
    echo '<div class="table-responsive"><table class="table table-sea align-middle mb-0"><thead><tr><th>Grupo</th><th>Programa</th><th>Fecha</th><th>Faltan</th><th>Listos / inscritos</th><th></th></tr></thead><tbody>';
    foreach ($examenes as $x) {
        $d = (int)((strtotime($x['fecha_examen']) - strtotime(hoy())) / 86400);
        echo '<tr><td class="fw-semibold">' . e($x['nombre']) . '</td><td>' . e($x['programa']) . '</td><td>' . e(fdate($x['fecha_examen'])) . '</td><td>' . ($d === 0 ? badge('Hoy') : '<span class="tag tag-warn">' . $d . ' días</span>') . '</td><td>' . (int)$x['listos'] . ' / ' . (int)$x['n'] . '</td><td class="text-end">' . (can('reportes') ? '<a class="btn btn-icon" target="_blank" title="Lista de examen" href="' . e(url('reportes', 'examen', ['grupo' => $x['id']])) . '"><i class="bi bi-printer"></i></a>' : '') . '</td></tr>';
    }
    echo '</tbody></table></div>';
}
echo '</div></div></div></div>';

$labels = $cobro ? array_map(fn($m) => MESES[(int)substr($m, 5) - 1] . ' ' . substr($m, 2, 2), array_keys($meses)) : [];
$js = '<script src="assets/vendor/chart.umd.min.js"></script><script>
(function(){if(!window.Chart)return;Chart.defaults.font.family="Public Sans, sans-serif";Chart.defaults.color="#5b6a64";
var ing=document.getElementById("chIng");if(ing)new Chart(ing,{type:"bar",data:{labels:' . json_encode($labels) . ',datasets:[{data:' . json_encode($cobro ? array_values($meses) : []) . ',backgroundColor:"#1c5546",borderRadius:6}]},options:{maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{callbacks:{label:function(c){return "$"+c.parsed.y.toLocaleString("es-MX",{minimumFractionDigits:2})}}}},scales:{y:{beginAtZero:true,ticks:{callback:function(v){return "$"+v.toLocaleString("es-MX")}}},x:{grid:{display:false}}}}});
new Chart(document.getElementById("chProg"),{type:"bar",data:{labels:' . json_encode(array_column($porProg, 'nombre'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ',datasets:[{data:' . json_encode(array_map('intval', array_column($porProg, 'n'))) . ',backgroundColor:"#c9a03f",borderRadius:6}]},options:{indexAxis:"y",maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{x:{beginAtZero:true,ticks:{precision:0}},y:{grid:{display:false},ticks:{callback:function(v){var l=this.getLabelForValue(v);return l.length>24?l.slice(0,23)+"…":l}}}}}});})();</script>';
layout_end($js);
