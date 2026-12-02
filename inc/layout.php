<?php
/** Plantilla general: barra lateral con la identidad de SEA, barra superior y avisos. */

function layout_head(string $titulo): void
{
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>' . e($titulo) . ' · SEA</title>
<link rel="icon" href="assets/logo-sea.svg" type="image/svg+xml">
<link href="assets/vendor/fonts.css" rel="stylesheet">
<link href="assets/vendor/bootstrap.min.css" rel="stylesheet">
<link href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/sea.css?v=1" rel="stylesheet"></head>';
}

function layout_start(string $titulo, string $activo = '', string $acciones = ''): void
{
    $u = usuario();
    layout_head($titulo);
    echo '<body class="sea"><div class="app">
<aside class="side" id="side"><a class="brand" href="index.php"><img src="assets/logo-sea.svg" alt=""><span><b>SEA</b><small>Gestión escolar</small></span></a><nav>';
    foreach (MODULOS as $grupo => $mods) {
        $vis = array_filter($mods, fn($k) => can($k), ARRAY_FILTER_USE_KEY);
        if (!$vis) continue;
        echo '<div class="nav-g">' . e($grupo) . '</div>';
        foreach ($vis as $k => [$label, $icon]) {
            echo '<a class="nav-i' . ($k === $activo ? ' on' : '') . '" href="' . e(url($k)) . '"><i class="bi bi-' . $icon . '"></i>' . e($label) . '</a>';
        }
    }
    echo '</nav></aside><div class="side-bg" onclick="document.body.classList.remove(\'menu\')"></div>
<div class="main"><header class="topbar"><button class="btn btn-link d-lg-none p-0 me-2 text-reset" onclick="document.body.classList.toggle(\'menu\')" aria-label="Menú"><i class="bi bi-list fs-3"></i></button>
<h1 class="tt">' . e($titulo) . '</h1><div class="ms-auto d-flex align-items-center gap-2">' . $acciones . '
<div class="dropdown"><button class="btn btn-user dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-person-circle"></i> <span class="d-none d-sm-inline">' . e($u['nombre'] ?? '') . '</span></button>
<ul class="dropdown-menu dropdown-menu-end"><li><span class="dropdown-item-text small text-muted">' . e($u['rol'] ?? '') . '</span></li><li><a class="dropdown-item" href="index.php?m=perfil">Cambiar contraseña</a></li><li><hr class="dropdown-divider"></li><li><a class="dropdown-item" href="logout.php">Cerrar sesión</a></li></ul></div></div></header>
<main class="content">';
    foreach (flashes() as [$t, $m]) {
        echo '<div class="alert alert-' . e($t) . ' alert-dismissible fade show">' . e($m) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div>';
    }
}

function layout_end(string $scripts = ''): void
{
    echo '</main><footer class="foot">Servicios de Educación Avanzada · Sistema de Gestión Escolar</footer></div></div>
<script src="assets/vendor/bootstrap.bundle.min.js"></script>
<script src="assets/app.js?v=1"></script>' . $scripts . '</body></html>';
}

/** Paginación con conservación de filtros. */
function paginacion(int $total, int $pag, int $por, array $qs): string
{
    $paginas = max(1, (int)ceil($total / $por));
    if ($paginas <= 1) return '<div class="small text-muted">' . $total . ' registro(s)</div>';
    $h = '<div class="d-flex flex-wrap align-items-center gap-2 justify-content-between"><span class="small text-muted">' . $total . ' registro(s) · página ' . $pag . ' de ' . $paginas . '</span><ul class="pagination pagination-sm mb-0">';
    $mk = fn($n, $l, $dis = false, $act = false) => '<li class="page-item' . ($dis ? ' disabled' : '') . ($act ? ' active' : '') . '"><a class="page-link" href="index.php?' . e(http_build_query(['pag' => $n] + $qs)) . '">' . $l . '</a></li>';
    $h .= $mk(max(1, $pag - 1), '&laquo;', $pag <= 1);
    for ($i = max(1, $pag - 2); $i <= min($paginas, $pag + 2); $i++) $h .= $mk($i, (string)$i, false, $i === $pag);
    $h .= $mk(min($paginas, $pag + 1), '&raquo;', $pag >= $paginas);
    return $h . '</ul></div>';
}

/** Botones Excel / PDF que respetan los filtros activos. */
function botones_export(string $m, array $qs = []): string
{
    unset($qs['pag'], $qs['a'], $qs['m']);
    return '<a class="btn btn-outline-sea btn-sm" href="' . e(url($m, 'excel', $qs)) . '"><i class="bi bi-file-earmark-spreadsheet"></i> Excel</a>
<a class="btn btn-outline-sea btn-sm" href="' . e(url($m, 'imprimir', $qs)) . '" target="_blank"><i class="bi bi-file-earmark-pdf"></i> PDF</a>';
}

function badge(string $v): string
{
    $map = ['Activo' => 'ok', 'Activa' => 'ok', 'Abierto' => 'ok', 'En curso' => 'info', 'Pagada' => 'ok', 'Aprobado' => 'ok', 'Concluida' => 'mute', 'Concluido' => 'mute', 'Egresado' => 'info', 'Cerrado' => 'mute',
        'Inactivo' => 'mute', 'Baja' => 'bad', 'Cancelado' => 'bad', 'Cancelada' => 'bad', 'No aprobado' => 'bad', 'Vencida' => 'bad', 'Pendiente' => 'warn', 'Parcial' => 'warn', 'Programado' => 'warn', 'No se presentó' => 'bad'];
    return '<span class="tag tag-' . ($map[$v] ?? 'mute') . '">' . e($v) . '</span>';
}
