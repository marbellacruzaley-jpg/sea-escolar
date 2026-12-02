<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/catalogos.php';
require_login();

$m = g('m', 'dashboard');
$a = g('a', 'lista');
$validos = array_keys(modulos_planos());
$validos[] = 'perfil';
if (!in_array($m, $validos, true)) $m = 'dashboard';

if (isset(catalogos()[$m])) {
    crud_handle($m, $a);
} else {
    require __DIR__ . '/modulos/' . $m . '.php';
}
