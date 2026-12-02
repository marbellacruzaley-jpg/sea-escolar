<?php
/**
 * Instalador del Sistema de Gestión Escolar SEA.
 * Crea la base de datos, el archivo config.php, los catálogos iniciales y el usuario administrador.
 * Después de instalar, borra este archivo del servidor.
 */
declare(strict_types=1);
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$lock = __DIR__ . '/instalado.lock';
$msg = '';
$ok = false;
$v = fn($k, $d = '') => trim((string)($_POST[$k] ?? $d));

if (is_file($lock)) {
    $msg = 'El sistema ya está instalado. Por seguridad, borra el archivo instalar.php del servidor.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pg = ($_POST['driver'] ?? '') === 'pgsql';
        $cfg = [
            'driver' => $pg ? 'pgsql' : 'mysql',
            'db_host' => $v('db_host', 'localhost'),
            'db_port' => (int)$v('db_port', $pg ? '5432' : '3306'),
            'db_name' => $v('db_name', $pg ? 'postgres' : 'sea_escolar'),
            'db_user' => $v('db_user', $pg ? 'postgres' : 'root'),
            'db_pass' => (string)($_POST['db_pass'] ?? ''),
            'zona' => 'America/Mexico_City',
        ];
        // Supabase y cualquier servidor remoto: conexión cifrada obligatoria
        if ($pg) $cfg['db_ssl'] = in_array($cfg['db_host'], ['localhost', '127.0.0.1', '::1'], true) ? 'prefer' : 'require';
        if (!preg_match('/^[A-Za-z0-9._-]+$/', $cfg['db_host'])) throw new RuntimeException('El servidor solo puede tener letras, números, punto y guion.');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $cfg['db_name'])) throw new RuntimeException('El nombre de la base de datos solo puede tener letras, números y guion bajo.');
        if (!preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $v('adm_usuario'))) throw new RuntimeException('El usuario administrador debe tener al menos 3 caracteres (letras, números, punto o guion).');
        if (mb_strlen((string)$_POST['adm_pass']) < 8) throw new RuntimeException('La contraseña del administrador debe tener al menos 8 caracteres.');
        if ($_POST['adm_pass'] !== $_POST['adm_pass2']) throw new RuntimeException('Las contraseñas no coinciden.');

        $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        if ($pg) {
            if (!extension_loaded('pdo_pgsql')) throw new RuntimeException('PHP no tiene activada la extensión pdo_pgsql. En XAMPP abre php.ini, quita el «;» de las líneas extension=pdo_pgsql y extension=pgsql, y reinicia Apache.');
            $pdo = new PDO("pgsql:host={$cfg['db_host']};port={$cfg['db_port']};dbname={$cfg['db_name']};sslmode={$cfg['db_ssl']}", $cfg['db_user'], $cfg['db_pass'], $opt);
            $hay = $pdo->query("SELECT to_regclass('public.usuarios') IS NOT NULL")->fetchColumn();
        } else {
            $pdo = new PDO("mysql:host={$cfg['db_host']};port={$cfg['db_port']};charset=utf8mb4", $cfg['db_user'], $cfg['db_pass'], $opt);
            try { $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$cfg['db_name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"); } catch (PDOException $e) { /* en hosting la base suele existir ya */ }
            $pdo->exec("USE `{$cfg['db_name']}`");
            $hay = $pdo->query("SHOW TABLES LIKE 'usuarios'")->fetchColumn();
        }
        if ($hay && (int)$pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0) throw new RuntimeException('La base de datos ya tiene usuarios. Usa una base vacía o borra sus tablas.');
        // Si las tablas ya existen (por ejemplo, la base se creó en Supabase con sql/schema_pgsql.sql), no se vuelven a crear.
        if (!$hay) {
            if ($pg) {
                $pdo->exec(file_get_contents(__DIR__ . '/sql/schema_pgsql.sql'));
            } else {
                $sql = file_get_contents(__DIR__ . '/sql/schema.sql');
                $sql = preg_replace('/^--.*$/m', '', $sql);
                foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $st) $pdo->exec($st);
            }
        }
        $pdo = null;

        $php = "<?php\n// Configuración generada por el instalador\nreturn " . var_export($cfg, true) . ";\n";
        if (@file_put_contents(__DIR__ . '/config.php', $php) === false) throw new RuntimeException('No se pudo escribir config.php. Da permiso de escritura a la carpeta del sistema y vuelve a intentarlo.');

        require __DIR__ . '/inc/bootstrap.php';
        require __DIR__ . '/sql/datos_iniciales.php';
        // Los catálogos (roles, programas, etc.) se cargan solo si la base no los tiene todavía.
        if (!(int)val('SELECT COUNT(*) FROM roles')) catalogos_iniciales();
        $admin = crear_admin($v('adm_nombre', 'Administrador'), $v('adm_usuario'), (string)$_POST['adm_pass']);
        if (!empty($_POST['demo'])) {
            require __DIR__ . '/sql/demo.php';
            $_SESSION['usuario'] = ['id' => $admin];
            datos_demo();
            unset($_SESSION['usuario']);
        }
        file_put_contents($lock, date('c'));
        $ok = true;
    } catch (Throwable $ex) {
        if (isset($cfg['db_pass']) && $cfg['db_pass'] !== '') $msg = str_replace($cfg['db_pass'], '••••', $ex->getMessage());
        else $msg = $ex->getMessage();
        if (is_file(__DIR__ . '/config.php') && !is_file($lock) && empty($ok)) @unlink(__DIR__ . '/config.php');
    }
}
?><!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Instalar · SEA Gestión Escolar</title>
<link href="assets/vendor/fonts.css" rel="stylesheet"><link href="assets/vendor/bootstrap.min.css" rel="stylesheet">
<link href="assets/sea.css" rel="stylesheet"></head>
<body class="login-page"><main class="container py-5" style="max-width:760px">
<div class="d-flex align-items-center gap-3 mb-4"><img src="assets/logo-sea.svg" width="56" alt=""><div><h1 class="h2 mb-0" style="font-family:'League Spartan'">Instalación</h1><div class="text-muted">Sistema de Gestión Escolar SEA</div></div></div>
<?php if ($ok): ?>
<div class="card card-sea"><div class="card-body p-4"><h2 class="h4">Listo. El sistema quedó instalado.</h2>
<p>Ya puedes iniciar sesión con el usuario <b><?= h($v('adm_usuario')) ?></b>.</p>
<p class="text-danger fw-semibold">Por seguridad, borra el archivo <code>instalar.php</code> del servidor.</p>
<a class="btn btn-sea btn-lg" href="login.php">Ir al inicio de sesión</a></div></div>
<?php else: ?>
<?php if ($msg): ?><div class="alert alert-<?= is_file($lock) ? 'info' : 'danger' ?>"><?= h($msg) ?></div><?php endif; ?>
<?php if (!is_file($lock)): ?>
<form method="post" class="card card-sea"><div class="card-body p-4">
<h2 class="h5">1. Base de datos</h2>
<?php $drv = $v('driver', 'mysql'); ?>
<div class="row g-3 mb-4">
<div class="col-md-12"><label class="form-label">Motor</label><select class="form-select" name="driver" id="driver">
<option value="mysql"<?= $drv === 'mysql' ? ' selected' : '' ?>>MySQL / MariaDB (XAMPP o cPanel)</option>
<option value="pgsql"<?= $drv === 'pgsql' ? ' selected' : '' ?>>PostgreSQL / Supabase</option></select>
<div class="form-text" id="ayudaPg" style="display:none">En Supabase: botón <b>Connect</b> del proyecto → <b>Session pooler</b>. Copia ahí el host (termina en <code>pooler.supabase.com</code>), el puerto 5432, la base <code>postgres</code> y el usuario (<code>postgres.xxxx</code>). La contraseña es la que definiste al crear el proyecto.</div></div>
<div class="col-md-8"><label class="form-label">Servidor</label><input class="form-control" name="db_host" id="db_host" value="<?= h($v('db_host', 'localhost')) ?>"></div>
<div class="col-md-4"><label class="form-label">Puerto</label><input class="form-control" name="db_port" id="db_port" value="<?= h($v('db_port', '3306')) ?>" inputmode="numeric"></div>
<div class="col-md-6"><label class="form-label">Nombre de la base</label><input class="form-control" name="db_name" id="db_name" value="<?= h($v('db_name', 'sea_escolar')) ?>"></div>
<div class="col-md-6"><label class="form-label">Usuario de la base</label><input class="form-control" name="db_user" id="db_user" value="<?= h($v('db_user', 'root')) ?>" autocomplete="off"></div>
<div class="col-md-6"><label class="form-label">Contraseña de la base</label><input class="form-control" type="password" name="db_pass" autocomplete="new-password"><div class="form-text" id="ayudaMy">En XAMPP normalmente va vacía.</div></div>
</div>
<script>
(function(){var d=document.getElementById('driver'),def={mysql:['localhost','3306','sea_escolar','root'],pgsql:['','5432','postgres','postgres']},ids=['db_host','db_port','db_name','db_user'];
function ver(){var pg=d.value==='pgsql';document.getElementById('ayudaPg').style.display=pg?'':'none';document.getElementById('ayudaMy').style.display=pg?'none':'';}
d.addEventListener('change',function(){var o=def[d.value==='pgsql'?'mysql':'pgsql'],n=def[d.value];ids.forEach(function(id,i){var el=document.getElementById(id);if(el.value===o[i]||el.value==='')el.value=n[i];});ver();});ver();})();
</script>
<h2 class="h5">2. Administrador del sistema</h2>
<div class="row g-3 mb-4">
<div class="col-md-6"><label class="form-label">Nombre</label><input class="form-control" name="adm_nombre" value="<?= h($v('adm_nombre', 'Administrador')) ?>" required></div>
<div class="col-md-6"><label class="form-label">Usuario</label><input class="form-control" name="adm_usuario" value="<?= h($v('adm_usuario', 'admin')) ?>" required></div>
<div class="col-md-6"><label class="form-label">Contraseña</label><input class="form-control" type="password" name="adm_pass" minlength="8" required></div>
<div class="col-md-6"><label class="form-label">Repetir contraseña</label><input class="form-control" type="password" name="adm_pass2" minlength="8" required></div>
</div>
<div class="form-check mb-4"><input class="form-check-input" type="checkbox" name="demo" value="1" id="demo"><label class="form-check-label" for="demo">Cargar datos de demostración (alumnos, grupos, pagos y calificaciones ficticios para probar)</label></div>
<button class="btn btn-sea btn-lg">Instalar</button>
</div></form>
<?php endif; endif; ?>
</main></body></html>
