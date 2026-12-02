<?php
/** Cambio de contraseña del usuario en sesión. */
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $u = one('SELECT * FROM usuarios WHERE id=?', [usuario()['id']]);
    $n = (string)($_POST['nueva'] ?? '');
    if (!password_verify((string)($_POST['actual'] ?? ''), $u['password_hash'])) $err = 'La contraseña actual no es correcta.';
    elseif (mb_strlen($n) < 8) $err = 'La nueva contraseña debe tener al menos 8 caracteres.';
    elseif ($n !== ($_POST['confirmar'] ?? '')) $err = 'Las contraseñas nuevas no coinciden.';
    else {
        q('UPDATE usuarios SET password_hash=? WHERE id=?', [password_hash($n, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true);
        flash('Contraseña actualizada.');
        redirect('index.php');
    }
}
layout_start('Cambiar contraseña');
if ($err) echo '<div class="alert alert-danger">' . e($err) . '</div>';
echo '<div class="card card-sea" style="max-width:520px"><div class="card-body"><form method="post">' . csrf_field() . '
<label class="form-label">Contraseña actual</label><input class="form-control mb-3" type="password" name="actual" required autocomplete="current-password">
<label class="form-label">Nueva contraseña</label><input class="form-control mb-3" type="password" name="nueva" minlength="8" required autocomplete="new-password">
<label class="form-label">Confirmar nueva contraseña</label><input class="form-control mb-4" type="password" name="confirmar" minlength="8" required autocomplete="new-password">
<button class="btn btn-sea">Guardar</button></form></div></div>';
layout_end();
