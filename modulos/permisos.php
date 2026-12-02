<?php
/** Matriz de permisos por rol: ver, crear, editar y eliminar en cada módulo. */
require_perm('permisos');
$roles = all('SELECT * FROM roles ORDER BY id');
$rid = (int)(g('rol') ?: p('rol') ?: ($roles[0]['id'] ?? 0));
$rol = one('SELECT * FROM roles WHERE id=?', [$rid]);
$acc = ['ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'eliminar' => 'Eliminar'];

if (g('a') === 'guardar' && $rol) {
    csrf_check();
    require_perm('permisos', 'editar');
    $propio = (int)usuario()['rol_id'] === $rid;
    foreach (array_keys(modulos_planos()) as $m) {
        $v = [];
        foreach ($acc as $k => $l) $v[$k] = !empty($_POST['p'][$m][$k]) ? 1 : 0;
        if (array_sum([$v['crear'], $v['editar'], $v['eliminar']])) $v['ver'] = 1;
        if ($propio && in_array($m, ['permisos', 'roles', 'usuarios'], true)) $v = ['ver' => 1, 'crear' => 1, 'editar' => 1, 'eliminar' => 1];
        upsert('permisos', ['rol_id' => $rid, 'modulo' => $m, 'ver' => $v['ver'], 'crear' => $v['crear'], 'editar' => $v['editar'], 'eliminar' => $v['eliminar']], ['rol_id', 'modulo']);
    }
    flash('Permisos del rol «' . $rol['nombre'] . '» guardados.' . ($propio ? ' Tu propio rol conserva el acceso a Seguridad para no quedarte fuera.' : ''));
    redirect(url('permisos', 'lista', ['rol' => $rid]));
}

$act = [];
foreach (all('SELECT * FROM permisos WHERE rol_id=?', [$rid]) as $r) $act[$r['modulo']] = $r;
layout_start('Permisos', 'permisos');
echo '<div class="card card-sea mb-3"><div class="card-body"><form class="toolbar mb-0" method="get"><input type="hidden" name="m" value="permisos"><label class="fw-semibold">Rol</label><select class="form-select" name="rol" onchange="this.form.submit()">';
foreach ($roles as $r) echo '<option value="' . $r['id'] . '"' . ($r['id'] == $rid ? ' selected' : '') . '>' . e($r['nombre']) . '</option>';
echo '</select><span class="text-muted small">' . e($rol['descripcion'] ?? '') . '</span>' . (can('roles', 'crear') ? '<a class="ms-auto btn btn-outline-sea btn-sm" href="' . e(url('roles', 'nuevo')) . '"><i class="bi bi-plus-lg"></i> Nuevo rol</a>' : '') . '</form></div></div>';
if (!$rol) { echo '<p class="text-muted">Crea un rol primero.</p>'; layout_end(); exit; }
$edit = can('permisos', 'editar');
echo '<form method="post" action="' . e(url('permisos', 'guardar')) . '">' . csrf_field() . '<input type="hidden" name="rol" value="' . $rid . '"><div class="card card-sea"><div class="card-body"><div class="table-responsive"><table class="table table-sea grid-captura align-middle"><thead><tr><th>Módulo</th>';
foreach ($acc as $k => $l) echo '<th>' . $l . '</th>';
echo '</tr></thead><tbody>';
foreach (MODULOS as $grupo => $mods) {
    echo '<tr><td colspan="5" class="small fw-semibold text-muted bg-light">' . e($grupo) . '</td></tr>';
    foreach ($mods as $m => [$label, $icon]) {
        echo '<tr><td><i class="bi bi-' . $icon . ' me-2 text-sea"></i>' . e($label) . '</td>';
        foreach ($acc as $k => $l) echo '<td><input class="form-check-input chk-big" type="checkbox" name="p[' . $m . '][' . $k . ']" value="1"' . (!empty($act[$m][$k]) ? ' checked' : '') . ($edit ? '' : ' disabled') . ' aria-label="' . e($l . ' ' . $label) . '"></td>';
        echo '</tr>';
    }
}
echo '</tbody></table></div>' . ($edit ? '<button class="btn btn-sea"><i class="bi bi-check-lg"></i> Guardar permisos</button>' : '') . '<p class="small text-muted mt-2 mb-0">Crear, editar o eliminar incluyen automáticamente «ver». Los cambios aplican de inmediato a todos los usuarios con este rol. En Pago de cuotas, «eliminar» permite cancelar pagos.</p></div></div></form>';
layout_end();
