<?php
/**
 * Núcleo del Sistema de Gestión Escolar SEA.
 * Conexión, sesión, seguridad (CSRF, permisos) y utilidades comunes.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('APP_NAME', 'SEA · Gestión Escolar');

if (!is_file(APP_ROOT . '/config.php')) {
    header('Location: instalar.php');
    exit;
}
$CONFIG = require APP_ROOT . '/config.php';
date_default_timezone_set($CONFIG['zona'] ?? 'America/Mexico_City');

ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', '1');
session_name('SEA_SGE');
session_start();

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

/* ------------------------------------------------------------------ */
/*  Módulos del sistema (menú y permisos)                              */
/* ------------------------------------------------------------------ */
const MODULOS = [
    'Inicio' => [
        'dashboard' => ['Tablero', 'speedometer2'],
    ],
    'Académico' => [
        'estudiantes'    => ['Estudiantes', 'people'],
        'inscripciones'  => ['Inscripciones', 'person-plus'],
        'asistencia'     => ['Asistencia', 'calendar-check'],
        'calificaciones' => ['Calificaciones', 'journal-check'],
        'examenes'       => ['Examen oficial', 'award'],
        'kardex'         => ['Kardex estudiantil', 'person-vcard'],
    ],
    'Cobranza' => [
        'pagos' => ['Pago de cuotas', 'cash-coin'],
    ],
    'Reportes' => [
        'reportes' => ['Listados e informes', 'printer'],
    ],
    'Estructura escolar' => [
        'grupos'        => ['Grupos', 'collection'],
        'programas'     => ['Programas y costos', 'mortarboard'],
        'materias'      => ['Materias', 'book'],
        'asignaciones'  => ['Asignación de materias', 'diagram-3'],
        'ciclos'        => ['Ciclos escolares', 'calendar3'],
        'niveles'       => ['Niveles educativos', 'bar-chart-steps'],
        'turnos'        => ['Turnos y modalidades', 'clock'],
        'instituciones' => ['Institución', 'building'],
    ],
    'Personal' => [
        'docentes'        => ['Personal docente', 'person-video3'],
        'administrativos' => ['Personal administrativo', 'person-badge'],
    ],
    'Seguridad' => [
        'usuarios' => ['Usuarios', 'person-lock'],
        'roles'    => ['Roles', 'shield-check'],
        'permisos' => ['Permisos', 'key'],
    ],
];

function modulos_planos(): array
{
    $r = [];
    foreach (MODULOS as $grupo => $mods) foreach ($mods as $k => $v) $r[$k] = $v + [2 => $grupo];
    return $r;
}

/* ------------------------------------------------------------------ */
/*  Base de datos                                                      */
/* ------------------------------------------------------------------ */
/** Motor de base de datos: 'mysql' (MySQL / MariaDB) o 'pgsql' (PostgreSQL / Supabase). */
function driver(): string
{
    global $CONFIG;
    return ($CONFIG['driver'] ?? 'mysql') === 'pgsql' ? 'pgsql' : 'mysql';
}
function es_pg(): bool { return driver() === 'pgsql'; }

/** Crea la conexión PDO a partir de un arreglo de configuración (lo usan db() y el instalador). */
function conectar(array $cfg): PDO
{
    $opt = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $zona = $cfg['zona'] ?? 'America/Mexico_City';
    if (($cfg['driver'] ?? 'mysql') === 'pgsql') {
        $dsn = "pgsql:host={$cfg['db_host']};port=" . ((int)($cfg['db_port'] ?? 5432) ?: 5432) . ";dbname={$cfg['db_name']};sslmode=" . ($cfg['db_ssl'] ?? 'require');
        $pdo = new PDO($dsn, $cfg['db_user'], $cfg['db_pass'], $opt);
        $pdo->exec("SET TIME ZONE " . $pdo->quote($zona));
    } else {
        $dsn = "mysql:host={$cfg['db_host']};" . (!empty($cfg['db_port']) ? 'port=' . (int)$cfg['db_port'] . ';' : '') . "dbname={$cfg['db_name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $cfg['db_user'], $cfg['db_pass'], $opt);
        $pdo->exec("SET time_zone = '" . (new DateTime('now', new DateTimeZone($zona)))->format('P') . "'");
    }
    return $pdo;
}

function db(): PDO
{
    static $pdo = null;
    global $CONFIG;
    if ($pdo === null) $pdo = conectar($CONFIG);
    return $pdo;
}

/* --- SQL que cambia entre MySQL y PostgreSQL --- */
/** Operador de búsqueda sin distinguir mayúsculas (MySQL ya lo hace con LIKE). */
function sql_like(): string { return es_pg() ? 'ILIKE' : 'LIKE'; }
/** Concatenación de valores de un grupo, separados por $sep. */
function sql_lista(string $expr, string $sep = ', '): string
{
    return es_pg() ? "STRING_AGG($expr, " . db()->quote($sep) . ")" : "GROUP_CONCAT($expr SEPARATOR " . db()->quote($sep) . ")";
}
/** Año-mes (AAAA-MM) de una fecha. */
function sql_anio_mes(string $expr): string { return es_pg() ? "TO_CHAR($expr, 'YYYY-MM')" : "DATE_FORMAT($expr, '%Y-%m')"; }
/** Nombre de columna entre comillas del motor. */
function qi(string $col): string { return es_pg() ? '"' . str_replace('"', '', $col) . '"' : '`' . str_replace('`', '', $col) . '`'; }

/** Inserta o actualiza si ya existe la llave ($llave: columnas de la llave primaria/única). */
function upsert(string $tabla, array $datos, array $llave): void
{
    $cols = array_keys($datos);
    $ph = implode(',', array_fill(0, count($cols), '?'));
    $upd = array_values(array_diff($cols, $llave));
    if (es_pg()) {
        $set = implode(', ', array_map(fn($c) => qi($c) . '=EXCLUDED.' . qi($c), $upd));
        $sql = "INSERT INTO $tabla (" . implode(',', array_map('qi', $cols)) . ") VALUES ($ph) ON CONFLICT (" . implode(',', array_map('qi', $llave)) . ') DO UPDATE SET ' . $set;
    } else {
        $set = implode(', ', array_map(fn($c) => qi($c) . '=VALUES(' . qi($c) . ')', $upd));
        $sql = "INSERT INTO $tabla (" . implode(',', array_map('qi', $cols)) . ") VALUES ($ph) ON DUPLICATE KEY UPDATE " . $set;
    }
    q($sql, array_values($datos));
}

/** ¿El error es por un dato repetido (llave única)? */
function err_duplicado(PDOException $ex): bool
{
    $s = (string)($ex->errorInfo[0] ?? $ex->getCode());
    return $s === '23505' || (int)($ex->errorInfo[1] ?? 0) === 1062;
}
/** ¿El error es porque el registro tiene información relacionada (llave foránea)? */
function err_relacion(PDOException $ex): bool
{
    $s = (string)($ex->errorInfo[0] ?? $ex->getCode());
    return $s === '23503' || in_array((int)($ex->errorInfo[1] ?? 0), [1451, 1452], true);
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function one(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r === false ? null : $r; }
function val(string $sql, array $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }

/* ------------------------------------------------------------------ */
/*  Utilidades                                                         */
/* ------------------------------------------------------------------ */
function e($s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); }
function g(string $k, $d = '') { return isset($_GET[$k]) && !is_array($_GET[$k]) ? trim((string)$_GET[$k]) : $d; }
function p(string $k, $d = '') { return isset($_POST[$k]) && !is_array($_POST[$k]) ? trim((string)$_POST[$k]) : $d; }
function url(string $m, string $a = 'lista', array $extra = []): string
{
    $qs = ['m' => $m];
    if ($a !== 'lista') $qs['a'] = $a;
    return 'index.php?' . http_build_query($qs + $extra);
}
function redirect(string $u): void { header('Location: ' . $u); exit; }
function flash(string $msg, string $tipo = 'success'): void { $_SESSION['flash'][] = [$tipo, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function money($n): string { return '$' . number_format((float)$n, 2); }
function hoy(): string { return date('Y-m-d'); }

const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
const MESES_L = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
function fdate(?string $d, bool $largo = false): string
{
    if (!$d || $d === '0000-00-00') return '';
    $t = strtotime($d);
    if ($t === false) return '';
    return (int)date('j', $t) . ($largo ? ' de ' . MESES_L[(int)date('n', $t) - 1] . ' de ' : ' ' . MESES[(int)date('n', $t) - 1] . ' ') . date('Y', $t);
}
function nombre_completo(array $r): string { return trim(($r['apellidos'] ?? '') . ' ' . ($r['nombre'] ?? '')); }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Solicitud no válida. Regresa e inténtalo de nuevo.');
    }
}

function valida_curp(string $c): bool { return (bool)preg_match('/^[A-Z]{4}\d{6}[HMX][A-Z]{5}[A-Z0-9]\d$/', $c); }

/* ------------------------------------------------------------------ */
/*  Autenticación y permisos                                           */
/* ------------------------------------------------------------------ */
function usuario(): ?array { return $_SESSION['usuario'] ?? null; }
function require_login(): void
{
    if (!usuario()) redirect('login.php');
    // refresca permisos y estado del usuario en cada petición
    $u = one('SELECT u.id,u.nombre,u.usuario,u.rol_id,u.docente_id,u.estado,r.nombre rol FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE u.id=?', [usuario()['id']]);
    if (!$u || $u['estado'] !== 'Activo') { session_destroy(); redirect('login.php'); }
    $_SESSION['usuario'] = $u;
    $perm = [];
    foreach (all('SELECT * FROM permisos WHERE rol_id=?', [$u['rol_id']]) as $r) $perm[$r['modulo']] = $r;
    $_SESSION['permisos'] = $perm;
}
function can(string $m, string $accion = 'ver'): bool { return !empty($_SESSION['permisos'][$m][$accion]); }
function require_perm(string $m, string $accion = 'ver'): void
{
    if (!can($m, $accion)) {
        http_response_code(403);
        if (function_exists('layout_start')) {
            layout_start('Sin permiso', $m);
            echo '<div class="card card-sea"><div class="card-body py-5 text-center"><i class="bi bi-shield-lock fs-1 text-muted"></i><h2 class="h4 mt-3">No tienes permiso para esta acción</h2><p class="text-muted">Pide al administrador que revise los permisos de tu rol.</p><a class="btn btn-sea" href="index.php">Ir al tablero</a></div></div>';
            layout_end();
        } else echo 'Sin permiso';
        exit;
    }
}
/** Grupos visibles para el usuario: si es docente sin permiso de editar grupos, solo los suyos. */
function grupos_visibles(): array
{
    $u = usuario();
    $base = "SELECT g.id, g.nombre, p.nombre programa FROM grupos g JOIN programas p ON p.id=g.programa_id WHERE g.estado<>'Cancelado'";
    if (!empty($u['docente_id']) && !can('grupos', 'editar')) {
        return all($base . ' AND (g.docente_id=? OR g.id IN (SELECT grupo_id FROM asignaciones WHERE docente_id=?)) ORDER BY g.nombre', [$u['docente_id'], $u['docente_id']]);
    }
    return all($base . ' ORDER BY g.estado, g.nombre');
}

/* ------------------------------------------------------------------ */
/*  Exportación: Excel (CSV) e impresión / PDF                         */
/* ------------------------------------------------------------------ */
function csv_out(string $nombre, array $head, array $rows): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9_-]+/i', '-', $nombre) . '-' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, $head);
    foreach ($rows as $r) fputcsv($o, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, array_values($r)));
    fclose($o);
    exit;
}

function institucion(): array
{
    static $i = null;
    if ($i === null) $i = one("SELECT * FROM instituciones WHERE tipo='Centro de capacitación' ORDER BY id LIMIT 1") ?? ['nombre' => 'Servicios de Educación Avanzada', 'direccion' => '', 'telefono' => '', 'correo' => ''];
    return $i;
}

/** Página lista para imprimir o guardar como PDF desde el navegador. */
function print_page(string $titulo, string $subtitulo, array $head, array $rows, array $op = []): void
{
    $i = institucion();
    $land = $op['horizontal'] ?? (count($head) > 6);
    $alto = $op['renglon'] ?? 0;
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>' . e($titulo) . '</title>
<meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="assets/print.css">
<style>@page{size:letter ' . ($land ? 'landscape' : 'portrait') . ';margin:12mm}' . ($alto ? 'tbody td{height:' . (int)$alto . 'px}' : '') . (!empty($op['fijo']) ? 'table{table-layout:fixed}th:first-child{width:34px}th:nth-child(2){width:26%}th:last-child{width:13%}' : '') . '</style></head><body>
<div class="tools"><button onclick="window.print()">Imprimir / Guardar como PDF</button><a href="javascript:history.back()">Volver</a></div>
<header class="ph"><img src="assets/logo-sea.svg" alt=""><div><b>' . e($i['nombre']) . '</b><span>' . e(trim(($i['direccion'] ?? '') . ' · ' . ($i['telefono'] ?? ''), ' ·')) . '</span></div><small>Generado: ' . e(fdate(hoy())) . ' ' . date('H:i') . '</small></header>
<h1>' . e($titulo) . '</h1>' . ($subtitulo ? '<p class="sub">' . e($subtitulo) . '</p>' : '') . '
<table><thead><tr>';
    foreach ($head as $h) echo '<th>' . e($h) . '</th>';
    echo '</tr></thead><tbody>';
    if (!$rows) echo '<tr><td colspan="' . count($head) . '" class="vacio">Sin registros</td></tr>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach (array_values($r) as $c) echo '<td>' . e($c) . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
    if (!empty($op['pie'])) echo '<div class="pie">' . $op['pie'] . '</div>';
    echo '<footer class="pf">' . e($i['nombre']) . ' · ' . count($rows) . ' registro(s)</footer></body></html>';
    exit;
}

/* ------------------------------------------------------------------ */
/*  Números a letras (recibos)                                         */
/* ------------------------------------------------------------------ */
function numero_letras(float $n): string
{
    $ent = (int)floor($n);
    $cent = (int)round(($n - $ent) * 100);
    if ($cent === 100) { $ent++; $cent = 0; }
    $t = $ent === 0 ? 'cero' : _letras($ent);
    $t = preg_replace(['/veintiuno$/', '/uno$/'], ['veintiún', 'un'], $t);
    if (preg_match('/(millón|millones)$/', $t)) $t .= ' de';
    return mb_strtoupper($t . ($ent === 1 ? ' peso ' : ' pesos ') . str_pad((string)$cent, 2, '0', STR_PAD_LEFT) . '/100 M.N.');
}
function _letras(int $n): string
{
    $u = ['', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve', 'diez', 'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve', 'veinte', 'veintiuno', 'veintidós', 'veintitrés', 'veinticuatro', 'veinticinco', 'veintiséis', 'veintisiete', 'veintiocho', 'veintinueve'];
    $d = ['', '', '', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];
    $c = ['', 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos', 'seiscientos', 'setecientos', 'ochocientos', 'novecientos'];
    if ($n < 30) return $u[$n];
    if ($n < 100) return $d[intdiv($n, 10)] . ($n % 10 ? ' y ' . $u[$n % 10] : '');
    if ($n === 100) return 'cien';
    if ($n < 1000) return $c[intdiv($n, 100)] . ($n % 100 ? ' ' . _letras($n % 100) : '');
    if ($n < 1000000) {
        $m = intdiv($n, 1000);
        $pre = $m === 1 ? 'mil' : preg_replace('/uno$/', 'un', _letras($m)) . ' mil';
        return $pre . ($n % 1000 ? ' ' . _letras($n % 1000) : '');
    }
    $m = intdiv($n, 1000000);
    return ($m === 1 ? 'un millón' : preg_replace('/uno$/', 'un', _letras($m)) . ' millones') . ($n % 1000000 ? ' ' . _letras($n % 1000000) : '');
}

require __DIR__ . '/layout.php';
require __DIR__ . '/crud.php';
require __DIR__ . '/cobranza.php';
require __DIR__ . '/academico.php';
