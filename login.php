<?php
require __DIR__ . '/inc/bootstrap.php';
if (usuario()) redirect('index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $u = one('SELECT * FROM usuarios WHERE usuario=?', [p('usuario')]);
    if ($u && $u['bloqueado_hasta'] && strtotime($u['bloqueado_hasta']) > time()) {
        $error = 'Usuario bloqueado temporalmente por intentos fallidos. Intenta de nuevo en unos minutos.';
    } elseif ($u && $u['estado'] === 'Activo' && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
        session_regenerate_id(true);
        q('UPDATE usuarios SET intentos=0, bloqueado_hasta=NULL, ultimo_acceso=NOW() WHERE id=?', [$u['id']]);
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) q('UPDATE usuarios SET password_hash=? WHERE id=?', [password_hash($_POST['password'], PASSWORD_DEFAULT), $u['id']]);
        $_SESSION['usuario'] = ['id' => $u['id']];
        redirect('index.php');
    } else {
        if ($u) {
            $n = (int)$u['intentos'] + 1;
            q('UPDATE usuarios SET intentos=?, bloqueado_hasta=? WHERE id=?', [$n >= 5 ? 0 : $n, $n >= 5 ? date('Y-m-d H:i:s', time() + 900) : null, $u['id']]);
        }
        usleep(400000);
        $error = 'Usuario o contraseña incorrectos.';
    }
}
$i = institucion();
layout_head('Iniciar sesión');
?>
<body class="login-page">
<main class="login-wrap">
  <section class="login-art" aria-hidden="true">
    <img src="assets/logo-sea.svg" alt="">
    <h2><?= e($i['nombre']) ?></h2>
    <p>Sistema de gestión escolar</p>
  </section>
  <section class="login-card">
    <h1>Iniciar sesión</h1>
    <p class="text-muted">Accede con el usuario que te asignó la administración.</p>
    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="on">
      <?= csrf_field() ?>
      <label class="form-label" for="u">Usuario</label>
      <input class="form-control form-control-lg mb-3" id="u" name="usuario" value="<?= e(p('usuario')) ?>" required autofocus autocomplete="username">
      <label class="form-label" for="pw">Contraseña</label>
      <input class="form-control form-control-lg mb-4" id="pw" type="password" name="password" required autocomplete="current-password">
      <button class="btn btn-sea btn-lg w-100">Entrar</button>
    </form>
  </section>
</main>
</body></html>
