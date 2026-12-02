<?php
/** Catálogos iniciales con la información pública de SEA, roles y permisos. Lo usa instalar.php. */

function permisos_default(): array
{
    $todos = array_keys(modulos_planos());
    $full = [1, 1, 1, 1];
    $r = [];
    // Administrador: todo
    foreach ($todos as $m) $r['Administrador'][$m] = $full;
    // Control escolar: todo menos seguridad; cobra pero no cancela pagos
    foreach ($todos as $m) if (!in_array($m, ['usuarios', 'roles', 'permisos'], true)) $r['Control escolar'][$m] = $full;
    $r['Control escolar']['pagos'] = [1, 1, 0, 0];
    $r['Control escolar']['instituciones'] = [1, 0, 1, 0];
    // Caja: cobranza y consulta
    $r['Caja'] = ['dashboard' => [1, 0, 0, 0], 'estudiantes' => [1, 0, 0, 0], 'inscripciones' => [1, 0, 0, 0], 'pagos' => [1, 1, 0, 0], 'kardex' => [1, 0, 0, 0], 'reportes' => [1, 0, 0, 0]];
    // Docente: sus grupos
    $r['Docente'] = ['dashboard' => [1, 0, 0, 0], 'grupos' => [1, 0, 0, 0], 'asistencia' => [1, 1, 1, 0], 'calificaciones' => [1, 1, 1, 0], 'reportes' => [1, 0, 0, 0]];
    return $r;
}

/** Catálogos iniciales + usuario administrador. Devuelve el id del administrador. */
function datos_iniciales(string $nombre, string $usuario, string $pass): int
{
    catalogos_iniciales();
    return crear_admin($nombre, $usuario, $pass);
}

/** Crea el usuario administrador (el rol «Administrador» ya debe existir). */
function crear_admin(string $nombre, string $usuario, string $pass): int
{
    $rol = val("SELECT id FROM roles WHERE nombre='Administrador'");
    if (!$rol) throw new RuntimeException('No existe el rol «Administrador» en la base de datos.');
    q('INSERT INTO usuarios (rol_id, nombre, usuario, password_hash) VALUES (?,?,?,?)', [(int)$rol, $nombre, $usuario, password_hash($pass, PASSWORD_DEFAULT)]);
    return (int)db()->lastInsertId();
}

/** Roles, permisos, institución, niveles, turnos, programas y el ciclo actual. */
function catalogos_iniciales(): void
{
    $desc = ['Administrador' => 'Acceso total, incluida la seguridad del sistema', 'Control escolar' => 'Alumnos, inscripciones, grupos, calificaciones y reportes', 'Caja' => 'Cobro de cuotas, recibos y consulta de alumnos', 'Docente' => 'Asistencia y calificaciones de sus grupos'];
    $ids = [];
    foreach (permisos_default() as $rol => $mods) {
        q('INSERT INTO roles (nombre, descripcion) VALUES (?,?)', [$rol, $desc[$rol]]);
        $ids[$rol] = (int)db()->lastInsertId();
        foreach (array_keys(modulos_planos()) as $m) {
            $p = $mods[$m] ?? [0, 0, 0, 0];
            q('INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (?,?,?,?,?,?)', [$ids[$rol], $m, ...$p]);
        }
    }

    q("INSERT INTO instituciones (nombre, siglas, tipo, direccion, telefono, correo) VALUES (?,?,?,?,?,?)", ['Servicios de Educación Avanzada', 'SEA', 'Centro de capacitación', 'Calle Caoba #10, Col. Arboledas del Río Grande, C.P. 58195, Morelia, Mich.', '443 453 8925 · WhatsApp 443 431 9296', 'seaservicioseducativos@gmail.com']);
    $sea = (int)db()->lastInsertId();

    $niv = [];
    foreach (['Secundaria', 'Bachillerato', 'Licenciatura', 'Maestría', 'Certificación laboral'] as $n) { q('INSERT INTO niveles (nombre) VALUES (?)', [$n]); $niv[$n] = (int)db()->lastInsertId(); }

    foreach ([['Sabatino presencial', 'Presencial', 'Sábados 8:00 a 13:00'], ['Sabatino en línea', 'En línea', 'Sábados 8:00 a 13:00'], ['Digital flexible', 'En línea', '8 a 10 horas por semana en plataforma'], ['Jueves en línea', 'En línea', 'Jueves 19:00 a 21:00']] as $t) q('INSERT INTO turnos (nombre, modalidad, horario) VALUES (?,?,?)', $t);

    // Costos publicados en el sitio de SEA (revisar y ajustar en «Programas y costos»)
    $prog = [
        ['Prepa en 3 meses (Acuerdo 286)', 'Bachillerato', '3 meses', 12, 1500, 12, 750, 'Quincenal'],
        ['Preparatoria en 2 años', 'Bachillerato', '2 años', 96, 1500, 24, 800, 'Quincenal'],
        ['Licenciatura por experiencia laboral', 'Licenciatura', '2 a 18 meses', 72, 1900, 18, 2885, 'Mensual'],
        ['Maestría en Ciencias de la Educación', 'Maestría', '2 años', 96, 2300, 24, 2600, 'Mensual'],
        ['Secundaria INEA', 'Secundaria', '4 pasos', 8, 0, 0, 0, 'Mensual'],
        ['Secundaria Comunidad Sorda', 'Secundaria', '', 0, 0, 0, 0, 'Mensual'],
        ['Certificación EC0217.01 (CONOCER)', 'Certificación laboral', '6 sesiones', 6, 0, 0, 0, 'Semanal'],
    ];
    foreach ($prog as $x) q('INSERT INTO programas (institucion_id, nivel_id, nombre, duracion, sesiones, inscripcion, num_pagos, monto_pago, periodicidad) VALUES (?,?,?,?,?,?,?,?,?)', [$sea, $niv[$x[1]], $x[0], $x[2], $x[3], $x[4], $x[5], $x[6], $x[7]]);

    $y = (int)date('Y');
    $sem = (int)date('n') <= 6 ? 'A' : 'B';
    q('INSERT INTO ciclos (nombre, fecha_inicio, fecha_fin) VALUES (?,?,?)', ["$y-$sem", $sem === 'A' ? "$y-01-01" : "$y-07-01", $sem === 'A' ? "$y-06-30" : "$y-12-31"]);
}
