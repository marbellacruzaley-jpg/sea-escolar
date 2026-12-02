<?php
/** Datos ficticios de demostración (opcional en el instalador). Las fechas se calculan a partir de hoy. */

function datos_demo(): void
{
    $hoy = new DateTimeImmutable('today');
    $sab = fn(DateTimeImmutable $d) => $d->modify('-' . (((int)$d->format('N') + 1) % 7) . ' days'); // sábado en o antes de $d
    $f = fn(DateTimeImmutable $d) => $d->format('Y-m-d');
    $id = fn() => (int)db()->lastInsertId();

    $ciclo = (int)val('SELECT id FROM ciclos ORDER BY id LIMIT 1');
    $pPrepa = (int)val("SELECT id FROM programas WHERE nombre LIKE 'Prepa en 3%'");
    $pLic = (int)val("SELECT id FROM programas WHERE nombre LIKE 'Licenciatura%'");
    $pInea = (int)val("SELECT id FROM programas WHERE nombre = 'Secundaria INEA'");
    $tPres = (int)val("SELECT id FROM turnos WHERE nombre='Sabatino presencial'");
    $tLin = (int)val("SELECT id FROM turnos WHERE nombre='Sabatino en línea'");

    $doc = [];
    foreach ([['Laura', 'Méndez Ruiz', 'Matemáticas'], ['Jorge', 'Ramírez Soto', 'Comunicación'], ['Ana', 'Torres Villa', 'Derecho']] as $d) {
        q('INSERT INTO docentes (nombre, apellidos, especialidad, telefono) VALUES (?,?,?,?)', [$d[0], $d[1], $d[2], '443 555 01' . (20 + count($doc))]);
        $doc[] = $id();
    }
    q("INSERT INTO administrativos (nombre, apellidos, cargo, telefono) VALUES ('Rosa','Lemus Pineda','Control escolar','443 555 0140')");

    $mat = [];
    foreach (['Matemáticas', 'Comunicación y lenguaje', 'Ciencias experimentales', 'Ciencias sociales y humanidades'] as $k => $n) { q('INSERT INTO materias (programa_id, clave, nombre, orden) VALUES (?,?,?,?)', [$pPrepa, 'P' . ($k + 1), $n, $k + 1]); $mat[$n] = $id(); }
    q('INSERT INTO materias (programa_id, clave, nombre, orden) VALUES (?,?,?,?)', [$pLic, 'L1', 'Seminario de titulación', 1]);

    $g1i = $sab($hoy->modify('-25 days'));
    $g2i = $sab($hoy->modify('-74 days'));
    $grupos = [
        ['Prepa 3 meses · Sábado A', $pPrepa, $tPres, $doc[0], $g1i, $g1i->modify('+98 days'), 'En curso'],
        ['Prepa 3 meses · En línea B', $pPrepa, $tLin, $doc[1], $g2i, $hoy->modify('+11 days'), 'En curso'],
        ['Licenciatura · Sabatino', $pLic, $tLin, $doc[2], $sab($hoy->modify('-120 days')), null, 'En curso'],
        ['Secundaria INEA · Grupo 1', $pInea, $tPres, $doc[0], $sab($hoy->modify('-25 days')), $hoy->modify('+46 days'), 'En curso'],
    ];
    $gid = [];
    foreach ($grupos as $g) {
        q('INSERT INTO grupos (ciclo_id, programa_id, turno_id, docente_id, nombre, fecha_inicio, fecha_examen, estado) VALUES (?,?,?,?,?,?,?,?)', [$ciclo, $g[1], $g[2], $g[3], $g[0], $f($g[4]), $g[5] ? $f($g[5]) : null, $g[6]]);
        $gid[] = $id();
    }
    foreach ($mat as $n => $m) {
        q('INSERT INTO asignaciones (grupo_id, materia_id, docente_id) VALUES (?,?,?)', [$gid[0], $m, $n === 'Comunicación y lenguaje' ? $doc[1] : $doc[0]]);
        q('INSERT INTO asignaciones (grupo_id, materia_id, docente_id) VALUES (?,?,?)', [$gid[1], $m, $doc[1]]);
    }

    // nombre, apellidos, curp, grupo(índice o null), docs [sec,curp,ine], guía, quincenas pagadas
    $al = [
        ['Valeria', 'Guzmán Ortega', 'GUOV010315MMNZRLA3', 0, [1, 1, 1], 0, 2],
        ['José Luis', 'Pérez Cárdenas', 'PECL880722HMNRRS09', 0, [0, 1, 1], 0, 1],
        ['Daniela', 'Ríos Mejía', 'RIMD950110MMNSJN04', 0, [1, 1, 1], 0, 2],
        ['Fernando', 'Aguilar Soto', 'AUSF920604HMNGTR01', 0, [0, 1, 0], 0, 0],
        ['Mariana', 'Salgado Ruiz', 'SARM000918MMNLZR07', 1, [1, 1, 1], 1, 6],
        ['Ricardo', 'Morales Vega', 'MOVR850302HMNRGC05', 1, [1, 1, 0], 1, 5],
        ['Karla', 'Ibarra Núñez', 'IANK990427MMNBXR02', 1, [1, 1, 1], 0, 3],
        ['Miguel Ángel', 'Herrera Paz', 'HEPM790815HMNRZG08', 1, [1, 1, 1], 1, 6],
        ['Sofía', 'Navarro Lemus', 'NALS870129MMNVMF06', 2, [1, 1, 1], 0, 3],
        ['Arturo', 'Díaz Bravo', 'DIBA810511HMNZRR03', 2, [1, 1, 1], 1, 4],
        ['Lucía', 'Campos Rangel', 'CARL060208MMNMNC09', 3, [0, 1, 1], 0, 0],
        ['Emilio', 'Zavala Cruz', 'ZACE030614HMNVRM01', null, [0, 1, 0], 0, 0],
        ['Paola', 'Mendoza Arreola', 'MEAP940903MMNNRL05', null, [1, 1, 1], 0, 0],
    ];
    $insc = [[], [], [], []];
    foreach ($al as $k => $a) {
        q('INSERT INTO estudiantes (nombre, apellidos, curp, telefono, doc_secundaria, doc_curp, doc_ine, sexo) VALUES (?,?,?,?,?,?,?,?)', [$a[0], $a[1], $a[2], '443 555 0' . (101 + $k), $a[4][0], $a[4][1], $a[4][2], substr($a[2], 10, 1) === 'M' ? 'Mujer' : 'Hombre']);
        $eid = $id();
        q('UPDATE estudiantes SET matricula=? WHERE id=?', ['SEA' . date('y') . str_pad((string)$eid, 4, '0', STR_PAD_LEFT), $eid]);
        if ($a[3] === null) continue;
        $gi = $grupos[$a[3]][4]->modify('-' . (3 + $k % 5) . ' days');
        q('INSERT INTO inscripciones (estudiante_id, grupo_id, fecha, guia_completa) VALUES (?,?,?,?)', [$eid, $gid[$a[3]], $f($gi), $a[5]]);
        $iid = $id();
        q('UPDATE inscripciones SET folio=? WHERE id=?', ['INS-' . date('y') . str_pad((string)$iid, 4, '0', STR_PAD_LEFT), $iid]);
        generar_cuotas($iid);
        $insc[$a[3]][] = $iid;
        // pagos: inscripción + n periodos
        $cuotas = all('SELECT monto FROM cuotas WHERE inscripcion_id=? ORDER BY vencimiento, numero', [$iid]);
        $n = min(count($cuotas), $a[6] + 1);
        for ($j = 0; $j < $n; $j++) {
            $fp = $j === 0 ? $gi : $gi->modify('+' . (15 * $j) . ' days');
            if ($fp > $hoy) $fp = $hoy;
            aplicar_pago($iid, (float)$cuotas[$j]['monto'], $f($fp), $j % 3 === 1 ? 'Transferencia' : 'Efectivo', '', '');
        }
    }

    // sesiones y asistencia
    foreach ([0 => 4, 1 => 10, 2 => 16, 3 => 4] as $gi => $ns) {
        $ini = $grupos[$gi][4];
        for ($s = 0; $s < $ns; $s++) {
            $fecha = $ini->modify('+' . (7 * $s) . ' days');
            if ($fecha > $hoy) break;
            q('INSERT INTO sesiones (grupo_id, fecha, tema) VALUES (?,?,?)', [$gid[$gi], $f($fecha), 'Sesión ' . ($s + 1)]);
            $sid = $id();
            foreach ($insc[$gi] as $k => $iid) q('INSERT INTO asistencias (sesion_id, inscripcion_id, presente) VALUES (?,?,?)', [$sid, $iid, (($s + $k) % 6 === 5) ? 0 : 1]);
        }
    }

    // evaluaciones internas
    $ev = [[1, 'Matemáticas', 'Simulacro 1', 'Simulacro', -40, [8.5, 7.0, 6.5, 9.0]], [1, 'Comunicación y lenguaje', 'Simulacro 2', 'Simulacro', -19, [9.0, 7.5, 7.0, 8.5]], [0, 'Matemáticas', 'Examen diagnóstico', 'Examen interno', -18, [6.0, 5.5, 7.5, 4.5]]];
    foreach ($ev as $e) {
        q('INSERT INTO evaluaciones (grupo_id, materia_id, nombre, tipo, fecha) VALUES (?,?,?,?,?)', [$gid[$e[0]], $mat[$e[1]], $e[2], $e[3], $f($hoy->modify($e[4] . ' days'))]);
        $evid = $id();
        foreach ($insc[$e[0]] as $k => $iid) q('INSERT INTO calificaciones (evaluacion_id, inscripcion_id, calificacion) VALUES (?,?,?)', [$evid, $iid, $e[5][$k] ?? 8]);
    }
    // examen oficial programado para el grupo B
    foreach ($insc[1] as $iid) q("INSERT INTO examenes_oficiales (inscripcion_id, fecha, sede, resultado) VALUES (?,?,?,'Programado')", [$iid, $f($hoy->modify('+11 days')), 'Sede autorizada SEP, Morelia']);
}
