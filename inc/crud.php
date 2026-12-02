<?php
/**
 * Motor CRUD genérico: listado con buscador, filtros y paginación; alta, edición y baja;
 * exportación a Excel (CSV) y vista para imprimir / PDF.
 * Cada catálogo se configura en inc/catalogos.php.
 */

function crud_cfg(string $m): array
{
    $c = catalogos()[$m];
    $c['tabla'] ??= $m;
    $c['orden'] ??= 't.id DESC';
    $c['extra'] ??= [];
    return $c;
}

/** Opciones para un campo de llave foránea: [id => etiqueta]. */
function fk_opciones(array $f): array
{
    static $cache = [];
    $r = $f['ref'];
    $key = md5(json_encode($r));
    if (isset($cache[$key])) return $cache[$key];
    $sql = isset($r['sql']) ? 'SELECT id, l FROM (' . $r['sql'] . ') x ORDER BY l' : 'SELECT id, ' . $r['label'] . ' l FROM ' . $r['tabla'] . (isset($r['where']) ? ' WHERE ' . $r['where'] : '') . ' ORDER BY l';
    $o = [];
    foreach (all($sql) as $row) $o[$row['id']] = $row['l'];
    return $cache[$key] = $o;
}

function crud_query(array $c, bool $paginar = true): array
{
    $sel = ['t.*'];
    $joins = [];
    foreach ($c['campos'] as $k => $f) {
        if (($f['tipo'] ?? '') !== 'fk') continue;
        $r = $f['ref'];
        $sub = isset($r['sql']) ? $r['sql'] : 'SELECT id, ' . $r['label'] . ' l FROM ' . $r['tabla'];
        $joins[] = "LEFT JOIN ($sub) r_$k ON r_$k.id = t.$k";
        $sel[] = "r_$k.l AS {$k}__l";
    }
    foreach ($c['extra'] as $k => $x) $sel[] = $x['sql'] . " AS $k";
    $where = [];
    $par = [];
    $qv = g('q');
    if ($qv !== '') {
        $or = [];
        foreach ($c['campos'] as $k => $f) if (!empty($f['buscar'])) { $or[] = "t.$k " . sql_like() . " ?"; $par[] = "%$qv%"; }
        if ($or) $where[] = '(' . implode(' OR ', $or) . ')';
    }
    foreach ($c['campos'] as $k => $f) {
        if (empty($f['filtro'])) continue;
        $v = g('f_' . $k);
        if ($v === '') continue;
        $where[] = "t.$k = ?";
        $par[] = $v;
    }
    $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $from = " FROM {$c['tabla']} t " . implode(' ', $joins);
    $total = (int)val('SELECT COUNT(*)' . $from . $w, $par);
    $sql = 'SELECT ' . implode(', ', $sel) . $from . $w . ' ORDER BY ' . $c['orden'];
    $pag = max(1, (int)g('pag', '1'));
    $por = 15;
    if ($paginar) $sql .= ' LIMIT ' . $por . ' OFFSET ' . (($pag - 1) * $por);
    return [all($sql, $par), $total, $pag, $por];
}

function crud_valor(array $f, string $k, array $row, bool $html = true): string
{
    $v = $row[$k] ?? null;
    switch ($f['tipo'] ?? 'text') {
        case 'fk': $t = (string)($row[$k . '__l'] ?? ''); return $html ? e($t ?: '—') : $t;
        case 'money': return money($v);
        case 'date': return fdate($v);
        case 'bool': return $html ? ($v ? '<i class="bi bi-check-circle-fill text-success" title="Sí"></i>' : '<i class="bi bi-dash-circle text-muted" title="No"></i>') : ($v ? 'Sí' : 'No');
        case 'password': return '';
        case 'select': return $html && !empty($f['badge']) ? badge((string)$v) : ($html ? e($v) : (string)$v);
        default: return $html ? e($v) : (string)$v;
    }
}

function crud_handle(string $m, string $a): void
{
    $c = crud_cfg($m);
    switch ($a) {
        case 'nuevo': require_perm($m, 'crear'); crud_form($m, $c, null); break;
        case 'editar': require_perm($m, 'editar'); crud_form($m, $c, (int)g('id')); break;
        case 'guardar': crud_save($m, $c); break;
        case 'eliminar': crud_delete($m, $c); break;
        case 'excel':
        case 'imprimir': require_perm($m); crud_export($m, $c, $a); break;
        default:
            if (isset($c['acciones'][$a])) { ($c['acciones'][$a])(); break; }
            require_perm($m); crud_list($m, $c);
    }
}

function crud_list(string $m, array $c): void
{
    [$rows, $total, $pag, $por] = crud_query($c);
    $cols = array_filter($c['campos'], fn($f) => !empty($f['lista']));
    $qs = array_filter(['m' => $m, 'q' => g('q')] + array_combine(array_map(fn($k) => 'f_' . $k, array_keys($c['campos'])), array_map(fn($k) => g('f_' . $k), array_keys($c['campos']))), fn($v) => $v !== '');
    $btn = can($m, 'crear') ? '<a class="btn btn-sea" href="' . e(url($m, 'nuevo')) . '"><i class="bi bi-plus-lg"></i> ' . e($c['nuevo'] ?? 'Nuevo') . '</a>' : '';
    layout_start($c['titulo'], $m, $btn);
    if (!empty($c['ayuda'])) echo '<p class="lead-help">' . $c['ayuda'] . '</p>';
    echo '<div class="card card-sea"><div class="card-body"><form class="toolbar" method="get"><input type="hidden" name="m" value="' . e($m) . '">';
    echo '<div class="input-group search"><span class="input-group-text"><i class="bi bi-search"></i></span><input class="form-control" name="q" value="' . e(g('q')) . '" placeholder="Buscar…"></div>';
    foreach ($c['campos'] as $k => $f) {
        if (empty($f['filtro'])) continue;
        $ops = ($f['tipo'] === 'fk') ? fk_opciones($f) : (($f['tipo'] === 'bool') ? ['1' => 'Sí', '0' => 'No'] : array_combine($f['opciones'], $f['opciones']));
        echo '<select class="form-select" name="f_' . $k . '" onchange="this.form.submit()"><option value="">' . e($f['label']) . ': todos</option>';
        foreach ($ops as $ov => $ol) echo '<option value="' . e($ov) . '"' . ((string)g('f_' . $k) === (string)$ov ? ' selected' : '') . '>' . e($ol) . '</option>';
        echo '</select>';
    }
    echo '<button class="btn btn-outline-sea">Filtrar</button>';
    if (!empty($c['toolbar'])) echo ($c['toolbar'])();
    echo '<div class="ms-auto d-flex gap-2">' . botones_export($m, $qs) . '</div></form>';
    echo '<div class="table-responsive"><table class="table table-sea align-middle"><thead><tr>';
    foreach ($cols as $f) echo '<th>' . e($f['label']) . '</th>';
    foreach ($c['extra'] as $x) echo '<th>' . e($x['label']) . '</th>';
    echo '<th class="text-end">Acciones</th></tr></thead><tbody>';
    if (!$rows) echo '<tr><td colspan="' . (count($cols) + count($c['extra']) + 1) . '" class="text-center text-muted py-5">No hay registros' . (g('q') ? ' que coincidan con la búsqueda' : ' todavía') . '.</td></tr>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($cols as $k => $f) echo '<td>' . crud_valor($f, $k, $r) . '</td>';
        foreach ($c['extra'] as $k => $x) echo '<td>' . (isset($x['fmt']) ? ($x['fmt'])($r[$k], $r) : e($r[$k])) . '</td>';
        echo '<td class="text-end text-nowrap">';
        if (!empty($c['acciones_fila'])) echo ($c['acciones_fila'])($r);
        if (can($m, 'editar')) echo '<a class="btn btn-icon" title="Editar" href="' . e(url($m, 'editar', ['id' => $r['id']])) . '"><i class="bi bi-pencil"></i></a>';
        if (can($m, 'eliminar')) echo '<form method="post" action="' . e(url($m, 'eliminar')) . '" class="d-inline" data-confirm="¿Eliminar este registro? Esta acción no se puede deshacer.">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn btn-icon text-danger" title="Eliminar"><i class="bi bi-trash"></i></button></form>';
        echo '</td></tr>';
    }
    echo '</tbody></table></div>' . paginacion($total, $pag, $por, $qs) . '</div></div>';
    layout_end();
}

function crud_campo(string $k, array $f, $v): string
{
    $req = !empty($f['req']) ? ' required' : '';
    $id = 'c_' . $k;
    $lab = '<label class="form-label" for="' . $id . '">' . e($f['label']) . (!empty($f['req']) ? ' <span class="text-danger">*</span>' : '') . '</label>';
    $ayuda = !empty($f['ayuda']) ? '<div class="form-text">' . e($f['ayuda']) . '</div>' : '';
    $col = $f['col'] ?? 6;
    $h = '<div class="col-md-' . $col . '">';
    switch ($f['tipo'] ?? 'text') {
        case 'textarea': $h .= $lab . '<textarea class="form-control" id="' . $id . '" name="' . $k . '" rows="3"' . $req . '>' . e($v) . '</textarea>'; break;
        case 'bool': $h .= '<div class="form-check form-switch mt-md-4 pt-md-2"><input class="form-check-input" type="checkbox" role="switch" id="' . $id . '" name="' . $k . '" value="1"' . ($v ? ' checked' : '') . '><label class="form-check-label" for="' . $id . '">' . e($f['label']) . '</label></div>'; break;
        case 'select':
        case 'fk':
            $ops = $f['tipo'] === 'fk' ? fk_opciones($f) : array_combine($f['opciones'], $f['opciones']);
            $h .= $lab . '<select class="form-select" id="' . $id . '" name="' . $k . '"' . $req . '>';
            if ($f['tipo'] === 'fk' && empty($f['req'])) $h .= '<option value="">— Ninguno —</option>';
            elseif ($f['tipo'] === 'fk') $h .= '<option value="">Selecciona…</option>';
            foreach ($ops as $ov => $ol) $h .= '<option value="' . e($ov) . '"' . ((string)$v === (string)$ov ? ' selected' : '') . '>' . e($ol) . '</option>';
            $h .= '</select>';
            break;
        case 'password': $h .= $lab . '<input class="form-control" type="password" id="' . $id . '" name="' . $k . '" autocomplete="new-password" minlength="8"' . ($v === null ? $req : '') . '>' . ($v !== null ? '<div class="form-text">Déjalo vacío para conservar la contraseña actual.</div>' : '<div class="form-text">Mínimo 8 caracteres.</div>'); break;
        default:
            $t = ['money' => 'number', 'number' => 'number', 'date' => 'date', 'email' => 'email', 'tel' => 'tel'][$f['tipo'] ?? 'text'] ?? 'text';
            $extra = ($f['tipo'] ?? '') === 'money' ? ' step="0.01" min="0"' : (($f['tipo'] ?? '') === 'number' ? ' step="1" min="0"' : '');
            if (($f['tipo'] ?? '') === 'curp') $extra = ' maxlength="18" style="text-transform:uppercase" pattern="[A-Za-z]{4}[0-9]{6}[HMXhmx][A-Za-z]{5}[A-Za-z0-9][0-9]"';
            $h .= $lab . '<input class="form-control" type="' . $t . '" id="' . $id . '" name="' . $k . '" value="' . e($v) . '"' . $req . $extra . '>';
    }
    return $h . $ayuda . '</div>';
}

function crud_form(string $m, array $c, ?int $id, ?array $datos = null, string $error = ''): void
{
    $row = $id ? one("SELECT * FROM {$c['tabla']} WHERE id=?", [$id]) : null;
    if ($id && !$row) { flash('El registro no existe.', 'warning'); redirect(url($m)); }
    $d = $datos ?? $row ?? [];
    layout_start(($id ? 'Editar ' : '') . ($id ? ($c['singular'] ?? 'registro') : ($c['nuevo'] ?? 'Nuevo registro')), $m);
    if ($error) echo '<div class="alert alert-danger">' . e($error) . '</div>';
    echo '<div class="card card-sea form-card"><div class="card-body"><form method="post" action="' . e(url($m, 'guardar')) . '" novalidate class="needs-check">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$id . '"><div class="row g-3">';
    foreach ($c['campos'] as $k => $f) {
        if (!empty($f['solo_lista'])) continue;
        $v = $d[$k] ?? ($id ? null : ($f['default'] ?? ''));
        if (($f['tipo'] ?? '') === 'password') $v = $id ? '' : null;
        echo crud_campo($k, $f, $v);
    }
    echo '</div><div class="d-flex gap-2 mt-4"><button class="btn btn-sea"><i class="bi bi-check-lg"></i> Guardar</button><a class="btn btn-light" href="' . e(url($m)) . '">Cancelar</a></div></form></div></div>';
    layout_end();
}

function crud_save(string $m, array $c): void
{
    csrf_check();
    $id = (int)p('id');
    require_perm($m, $id ? 'editar' : 'crear');
    $d = [];
    $err = '';
    foreach ($c['campos'] as $k => $f) {
        if (!empty($f['solo_lista'])) continue;
        $t = $f['tipo'] ?? 'text';
        $v = $t === 'bool' ? (isset($_POST[$k]) ? 1 : 0) : p($k);
        if ($t === 'password') { if ($v === '' && $id) continue; if ($v !== '' && mb_strlen($v) < 8) $err = 'La contraseña debe tener al menos 8 caracteres.'; }
        if ($t === 'curp') $v = mb_strtoupper($v);
        if (!empty($f['req']) && $v === '' && $t !== 'bool') $err = $err ?: 'El campo «' . $f['label'] . '» es obligatorio.';
        if ($v !== '' && $t === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $err = $err ?: 'El correo no es válido.';
        if ($v !== '' && $t === 'curp' && !valida_curp($v)) $err = $err ?: 'La CURP no tiene el formato oficial de 18 caracteres.';
        if ($v !== '' && in_array($t, ['money', 'number'], true) && !is_numeric($v)) $err = $err ?: 'El campo «' . $f['label'] . '» debe ser un número.';
        if ($v !== '' && $t === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) $err = $err ?: 'Fecha no válida en «' . $f['label'] . '».';
        if ($v !== '' && $t === 'select' && !in_array($v, $f['opciones'], true)) $err = $err ?: 'Opción no válida en «' . $f['label'] . '».';
        if ($v !== '' && $t === 'fk' && !array_key_exists($v, fk_opciones($f))) $err = $err ?: 'Selección no válida en «' . $f['label'] . '».';
        if ($v === '' && !in_array($t, ['text', 'textarea', 'email', 'tel', 'curp'], true)) $v = $t === 'money' || $t === 'number' ? 0 : null;
        if ($v === '' && in_array($t, ['curp', 'email'], true)) $v = null;
        $d[$k] = $v;
    }
    if (!$err && !empty($c['antes_guardar'])) $err = (string)($c['antes_guardar'])($d, $id ?: null);
    if ($err) { crud_form($m, $c, $id ?: null, $d + ($id ? ['id' => $id] : []), $err); return; }
    try {
        if ($id) {
            $set = implode(', ', array_map(fn($k) => qi($k) . ' = ?', array_keys($d)));
            q("UPDATE {$c['tabla']} SET $set WHERE id = ?", [...array_values($d), $id]);
            flash('Cambios guardados.');
        } else {
            $cols = implode(', ', array_map('qi', array_keys($d)));
            q("INSERT INTO {$c['tabla']} ($cols) VALUES (" . implode(', ', array_fill(0, count($d), '?')) . ')', array_values($d));
            $nid = (int)db()->lastInsertId();
            if (!empty($c['despues_insertar'])) ($c['despues_insertar'])($nid, $d);
            flash((!empty($c["singular"]) ? ucfirst($c["singular"]) : "Registro") . ' registrado correctamente.');
        }
    } catch (PDOException $ex) {
        $msg = err_duplicado($ex) ?'Ya existe un registro con ese dato (por ejemplo, la misma CURP, usuario o folio).' : 'No se pudo guardar: ' . $ex->getMessage();
        crud_form($m, $c, $id ?: null, $d, $msg);
        return;
    }
    redirect(url($m));
}

function crud_delete(string $m, array $c): void
{
    csrf_check();
    require_perm($m, 'eliminar');
    try {
        if (!empty($c['antes_eliminar'])) { $e = ($c['antes_eliminar'])((int)p('id')); if ($e) { flash($e, 'warning'); redirect(url($m)); } }
        q("DELETE FROM {$c['tabla']} WHERE id = ?", [(int)p('id')]);
        flash('Registro eliminado.');
    } catch (PDOException $ex) {
        flash(err_relacion($ex) ?'No se puede eliminar porque tiene información relacionada. Puedes cambiar su estado a Inactivo.' : 'No se pudo eliminar.', 'warning');
    }
    redirect(url($m));
}

function crud_export(string $m, array $c, string $a): void
{
    [$rows] = crud_query($c, false);
    $cols = array_filter($c['campos'], fn($f) => !empty($f['lista']) || !empty($f['exportar']));
    $head = array_map(fn($f) => $f['label'], array_values($cols));
    foreach ($c['extra'] as $x) $head[] = $x['label'];
    $out = [];
    foreach ($rows as $r) {
        $o = [];
        foreach ($cols as $k => $f) $o[] = crud_valor($f, $k, $r, false);
        foreach ($c['extra'] as $k => $x) $o[] = isset($x['txt']) ? ($x['txt'])($r[$k], $r) : (string)$r[$k];
        $out[] = $o;
    }
    if ($a === 'excel') csv_out($m, $head, $out);
    $filtros = g('q') ? 'Búsqueda: ' . g('q') : '';
    print_page($c['titulo'], $filtros, $head, $out);
}
