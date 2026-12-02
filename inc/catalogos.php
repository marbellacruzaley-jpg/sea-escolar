<?php
/**
 * Configuración de los módulos que usan el motor CRUD genérico.
 * tipos de campo: text, textarea, email, tel, curp, number, money, date, select, fk, bool, password
 * banderas: req (obligatorio), lista (columna), buscar (buscador), filtro (filtro desplegable), badge, col (ancho 1-12)
 */

const EST = ['Activo', 'Inactivo'];

function catalogos(): array
{
    static $c = null;
    if ($c !== null) return $c;

    $refPrograma = ['tabla' => 'programas', 'label' => 'nombre'];
    $refDocente = ['tabla' => 'docentes', 'label' => "CONCAT(apellidos,' ',nombre)"];
    $refGrupo = ['sql' => "SELECT g.id, CONCAT(g.nombre,' · ',p.nombre) l FROM grupos g JOIN programas p ON p.id=g.programa_id"];
    $refInscripcion = ['sql' => "SELECT i.id, CONCAT(e.apellidos,' ',e.nombre,' · ',g.nombre) l FROM inscripciones i JOIN estudiantes e ON e.id=i.estudiante_id JOIN grupos g ON g.id=i.grupo_id"];

    $c = [
        'instituciones' => [
            'titulo' => 'Institución', 'singular' => 'institución', 'nuevo' => 'Nueva institución', 'orden' => 't.id',
            'ayuda' => 'Datos de SEA que aparecen en recibos, contratos y listados, y de las instituciones que avalan programas (RVOE).',
            'campos' => [
                'nombre' => ['label' => 'Nombre', 'req' => 1, 'lista' => 1, 'buscar' => 1, 'col' => 8],
                'siglas' => ['label' => 'Siglas', 'lista' => 1, 'col' => 4],
                'tipo' => ['label' => 'Tipo', 'tipo' => 'select', 'opciones' => ['Centro de capacitación', 'Institución avaladora', 'Sede'], 'lista' => 1, 'filtro' => 1],
                'rvoe' => ['label' => 'RVOE / Acuerdo', 'lista' => 1, 'col' => 3],
                'cct' => ['label' => 'Clave de centro (CCT)', 'col' => 3],
                'direccion' => ['label' => 'Dirección', 'col' => 12, 'buscar' => 1],
                'telefono' => ['label' => 'Teléfonos', 'tipo' => 'tel', 'lista' => 1],
                'correo' => ['label' => 'Correo', 'tipo' => 'email'],
                'estado' => ['label' => 'Estado', 'tipo' => 'select', 'opciones' => EST, 'lista' => 1, 'badge' => 1],
            ],
        ],
        'ciclos' => [
            'titulo' => 'Ciclos escolares', 'singular' => 'ciclo', 'nuevo' => 'Nuevo ciclo', 'orden' => 't.fecha_inicio DESC',
            'ayuda' => 'Periodos de trabajo (gestión educativa). Cada grupo pertenece a un ciclo.',
            'campos' => [
                'nombre' => ['label' => 'Nombre', 'req' => 1, 'lista' => 1, 'buscar' => 1, 'col' => 12, 'ayuda' => 'Por ejemplo: 2027-A (enero a junio)'],
                'fecha_inicio' => ['label' => 'Inicio', 'tipo' => 'date', 'lista' => 1, 'col' => 4],
                'fecha_fin' => ['label' => 'Fin', 'tipo' => 'date', 'lista' => 1, 'col' => 4],
                'estado' => ['label' => 'Estado', 'tipo' => 'select', 'opciones' => ['Activo', 'Cerrado'], 'lista' => 1, 'badge' => 1, 'filtro' => 1, 'col' => 4],
            ],
            'extra' => ['grupos' => ['label' => 'Grupos', 'sql' => '(SELECT COUNT(*) FROM grupos x WHERE x.ciclo_id=t.id)']],
        ],
        'niveles' => [
            'titulo' => 'Niveles educativos', 'singular' => 'nivel', 'nuevo' => 'Nuevo nivel', 'orden' => 't.id',
            'campos' => [
                'nombre' => ['label' => 'Nivel', 'req' => 1, 'lista' => 1, 'buscar' => 1, 'col' => 8],
                'estado' => ['label' => 'Estado', 'tipo' => 'select', 'opciones' => EST, 'lista' => 1, 'badge' => 1, 'col' => 4],
            ],
            'extra' => ['programas' => ['label' => 'Programas', 'sql' => '(SELECT COUNT(*) FROM programas x WHERE x.nivel_id=t.id)']],
        ],
        'turnos' => [
            'titulo' => 'Turnos y modalidades', 'singular' => 'turno', 'nuevo' => 'Nuevo turno', 'orden' => 't.nombre',
            'campos' => [
                'nombre' => ['label' => 'Nombre', 'req' => 1, 'lista' => 1, 'buscar' => 1, 'ayuda' => 'Por ejemplo: Sabatino matutino'],
                'modalidad' => ['label' => 'Modalidad', 'tipo' => 'select', 'opciones' => ['Presencial', 'En línea', 'Mixta'], 'lista' => 1, 'filtro' => 1],
                'horario' => ['label' => 'Horario', 'lista' => 1, 'ayuda' => 'Sábados 8:00 a 13:00'],
                'estado' => ['label' => 'Estado', 'tipo' => 'select', 'opciones' => EST, 'lista' => 1, 'badge' => 1],
            ],
        ],
        'programas' => [
            'titulo' => 'Programas y costos', 'singular' => 'programa', 'nuevo' => 'Nuevo programa', 'orden' => 't.nombre',
            'ayuda' => 'Cada programa define su plan de pagos. Al inscribir a un alumno, el sistema genera automáticamente la inscripción y sus pagos con fecha de vencimiento.',
            'campos' => [
                'nombre' => ['label' => 'Programa', 'req' => 1, 'lista' => 1, 'buscar' => 1, 'col' => 12],
                'nivel_id' => ['label' => 'Nivel', 'tipo' => 'fk', 'ref' => ['tabla' => 'niveles', 'label' => 'nombre'], 'lista' => 1, 'filtro' => 1, 'col' => 4],
                'institucion_id' => ['label' => 'Institución que avala', 'tipo' => 'fk', 'ref' => ['tabla' => 'instituciones', 'label' => 'nombre'], 'col' => 4],
                'duracion' => ['label' => 'Duración', 'lista' => 1, 'col' => 2, 'ayuda' => '3 meses, 2 años…'],
                'sesiones' => ['label' => 'Sesiones', 'tipo' => 'number', 'col' => 2],
                'inscripcion' => ['label' => 'Inscripción', 'tipo' => 'money', 'lista' => 1, 'col' => 3],
                'num_pagos' => ['label' => 'Número de pagos', 'tipo' => 'number', 'lista' => 1, 'col' => 3],
                'monto_pago' => ['label' => 'Monto por pago', 'tipo' => 'money', 'lista' => 1, 'col' => 3],
                'periodicidad' => ['label' => 'Periodicidad', 'tipo' => 'select', 'opciones' => ['Quincenal', 'Mensual', 'Semanal'], 'lista' => 1, 'col' => 3],
                'estado' => ['label' => 'Estado', 'tipo' => 'select', 'opciones' => EST, 'lista' => 1, 'badge' => 1, 'filtro' => 1, 'col' => 3],
            ],
            'extra' => ['total' => ['label' => 'Costo total', 'sql' => '(t.inscripcion + t.num_pagos * t.monto_pago)', 'fmt' => fn($v) => money($v), 'txt' => fn($v) => money($v)]],
        ],
        'materias' => [
            'titulo' => 'Materias', 'singular' => 'materia', 'nuevo' => 'Nueva materia', 'orden' => 't.programa_id, t.orden, t.nombre',
            'ayuda' => 'Materias o módulos de la guía de estudio de cada programa. Se usan para asignar docentes y capturar calificaciones.',
            'campos' => [
                'programa_id' => ['label' => 'Programa', 'tipo' => 'fk', 'ref' => $refPrograma, 'req' => 1, 'lista' => 1, 'filtro' => 1, 'col' => 12],
                'clave' => ['label' => 'Clave', 'lista' => 1, 'buscar' => 1, 'col' => 3],
                'nombre' => ['label' => 'Materia', 'req' => 1, 'lista' => 1, 'buscar' => 1, 'col' => 5],
                'orden' => ['label' => 'Orden', 'tipo' => 'number', 'col' => 2],
                'estado' => ['label' => 'Estado', 'tipo' => 'select', 'opciones' => EST, 'lista' => 1, 'badge' => 1, 'col' => 2],
            ],
        ],
        'grupos' => [
            'titulo' => 'Grupos', 'singular' => 'grupo', 'nuevo' => 'Nuevo grupo', 'orden' => "CASE t.estado WHEN 'En curso' THEN 1 WHEN 'Abierto' THEN 2 WHEN 'Concluido' THEN 3 ELSE 4 END, t.fecha_inicio DESC",
            'campos' => [
                'nombre' => ['label' => 'Grupo', 'req' => 1, 'lista' => 1, 'buscar' => 1, 'col' => 12, 'ayuda' => 'Por ejemplo: Prepa 3 meses · Sábado A'],
                'programa_id' => ['label' => 'Programa', 'tipo' => 'fk', 'ref' => $refPrograma, 'req' => 1, 'lista' => 1, 'filtro' => 1],
                'ciclo_id' => ['label' => 'Ciclo', 'tipo' => 'fk', 'ref' => ['tabla' => 'ciclos', 'label' => 'nombre'], 'filtro' => 1],
                'turno_id' => ['label' => 'Turno', 'tipo' => 'fk', 'ref' => ['tabla' => 'turnos', 'label' => "CONCAT(nombre,' · ',modalidad)"], 'lista' => 1],
                'docente_id' => ['label' => 'Docente titular', 'tipo' => 'fk', 'ref' => $refDocente, 'lista' => 1],
                'fecha_inicio' => ['label' => 'Inicio de clases', 'tipo' => 'date', 'lista' => 1, 'col' => 3],
                'fecha_examen' => ['label' => 'Fecha de examen', 'tipo' => 'date', 'lista' => 1, 'col' => 3],
                'cupo' => ['label' => 'Cupo', 'tipo' => 'number', 'default' => 30, 'col' => 3],
                'estado' => ['label' => 'Estado', 'tipo' => 'select', 'opciones' => ['Abierto', 'En curso', 'Concluido', 'Cancelado'], 'lista' => 1, 'badge' => 1, 'filtro' => 1, 'col' => 3],
            ],
            'extra' => [
                'inscritos' => ['label' => 'Inscritos', 'sql' => "(SELECT COUNT(*) FROM inscripciones x WHERE x.grupo_id=t.id AND x.estado='Activa')"],
                'impartidas' => ['label' => 'Sesiones', 'sql' => '(SELECT COUNT(*) FROM sesiones s WHERE s.grupo_id=t.id)'],
            ],
            'acciones_fila' => fn($r) => '<a class="btn btn-icon" title="Alumnos inscritos" href="' . e(url('inscripciones', 'lista', ['grupo' => $r['id']])) . '"><i class="bi bi-people"></i></a><a class="btn btn-icon" title="Lista de asistencia" target="_blank" href="' . e(url('reportes', 'asistencia', ['grupo' => $r['id']])) . '"><i class="bi bi-printer"></i></a>',
        ],
        'docentes' => [
            'titulo' => 'Personal docente', 'singular' => 'docente', 'nuevo' => 'Nuevo docente', 'orden' => 't.apellidos, t.nombre',
            'campos' => [
                'nombre' => ['label' => 'Nombre(s)', 'req' => 1, 'lista' => 1, 'buscar' => 1],
                'apellidos' => ['label' => 'Apellidos', 'req' => 1, 'lista' => 1, 'buscar' => 1],
                'curp' => ['label' => 'CURP', 'tipo' => 'curp', 'buscar' => 1, 'col' => 4],
                'cedula' => ['label' => 'Cédula profesional', 'col' => 4],
                'especialidad' => ['label' => 'Especialidad', 'lista' => 1, 'col' => 4],
                'telefono' => ['label' => 'Teléfono', 'tipo' => 'tel', 'lista' => 1],
                'correo' => ['label' => 'Correo', 'tipo' => 'email', 'lista' => 1],
                'estado' => ['label' => 'Estado', 'tipo' => 'select', 'opciones' => EST, 'lista' => 1, 'badge' => 1, 'filtro' => 1],
            ],
            'extra' => ['carga' => ['label' => 'Materias asignadas', 'sql' => '(SELECT COUNT(*) FROM asignaciones a WHERE a.docente_id=t.id)']],
        ],
        'administrativos' => [
            'titulo' => 'Personal administrativo', 'singular' => 'integrante del personal', 'nuevo' => 'Nuevo integrante', 'orden' => 't.apellidos, t.nombre',
            'campos' => [
                'nombre' => ['label' => 'Nombre(s)', 'req' => 1, 'lista' => 1, 'buscar' => 1],
                'apellidos' => ['label' => 'Apellidos', 'req' => 1, 'lista' => 1, 'buscar' => 1],
                'cargo' => ['label' => 'Cargo', 'lista' => 1, 'buscar' => 1, 'ayuda' => 'Dirección, Control escolar, Caja…'],
                'curp' => ['label' => 'CURP', 'tipo' => 'curp'],
                'telefono' => ['label' => 'Teléfono', 'tipo' => 'tel', 'lista' => 1],
                'correo' => ['label' => 'Correo', 'tipo' => 'email', 'lista' => 1],
                'estado' => ['label' => 'Estado', 'tipo' => 'select', 'opciones' => EST, 'lista' => 1, 'badge' => 1],
            ],
        ],
        'asignaciones' => [
            'titulo' => 'Asignación de materias', 'singular' => 'asignación', 'nuevo' => 'Asignar materia', 'orden' => 't.grupo_id DESC',
            'ayuda' => 'Define qué docente imparte cada materia en cada grupo. Los docentes con usuario solo verán sus grupos en asistencia y calificaciones.',
            'campos' => [
                'grupo_id' => ['label' => 'Grupo', 'tipo' => 'fk', 'ref' => $refGrupo, 'req' => 1, 'lista' => 1, 'filtro' => 1, 'col' => 12],
                'materia_id' => ['label' => 'Materia', 'tipo' => 'fk', 'ref' => ['sql' => "SELECT m.id, CONCAT(m.nombre,' · ',p.nombre) l FROM materias m JOIN programas p ON p.id=m.programa_id"], 'req' => 1, 'lista' => 1],
                'docente_id' => ['label' => 'Docente', 'tipo' => 'fk', 'ref' => $refDocente, 'req' => 1, 'lista' => 1, 'filtro' => 1],
            ],
            'antes_guardar' => function (array &$d) {
                $ok = val('SELECT COUNT(*) FROM grupos g JOIN materias m ON m.programa_id=g.programa_id WHERE g.id=? AND m.id=?', [$d['grupo_id'], $d['materia_id']]);
                return $ok ? '' : 'La materia no pertenece al programa de ese grupo.';
            },
        ],
        'roles' => [
            'titulo' => 'Roles', 'singular' => 'rol', 'nuevo' => 'Nuevo rol', 'orden' => 't.id',
            'campos' => [
                'nombre' => ['label' => 'Rol', 'req' => 1, 'lista' => 1, 'buscar' => 1, 'col' => 4],
                'descripcion' => ['label' => 'Descripción', 'lista' => 1, 'col' => 8],
            ],
            'extra' => ['usuarios' => ['label' => 'Usuarios', 'sql' => '(SELECT COUNT(*) FROM usuarios u WHERE u.rol_id=t.id)']],
            'acciones_fila' => fn($r) => can('permisos') ? '<a class="btn btn-icon" title="Permisos" href="' . e(url('permisos', 'lista', ['rol' => $r['id']])) . '"><i class="bi bi-key"></i></a>' : '',
            'antes_eliminar' => fn($id) => val('SELECT COUNT(*) FROM usuarios WHERE rol_id=?', [$id]) ? 'No se puede eliminar un rol que tiene usuarios asignados.' : '',
        ],
        'usuarios' => [
            'titulo' => 'Usuarios', 'singular' => 'usuario', 'nuevo' => 'Nuevo usuario', 'orden' => 't.nombre',
            'campos' => [
                'nombre' => ['label' => 'Nombre completo', 'req' => 1, 'lista' => 1, 'buscar' => 1],
                'usuario' => ['label' => 'Usuario', 'req' => 1, 'lista' => 1, 'buscar' => 1, 'ayuda' => 'Con este nombre inicia sesión'],
                'correo' => ['label' => 'Correo', 'tipo' => 'email', 'lista' => 1],
                'rol_id' => ['label' => 'Rol', 'tipo' => 'fk', 'ref' => ['tabla' => 'roles', 'label' => 'nombre'], 'req' => 1, 'lista' => 1, 'filtro' => 1],
                'docente_id' => ['label' => 'Vincular con docente', 'tipo' => 'fk', 'ref' => $refDocente, 'ayuda' => 'Solo si el usuario es docente: verá únicamente sus grupos'],
                'password' => ['label' => 'Contraseña', 'tipo' => 'password', 'req' => 1],
                'estado' => ['label' => 'Estado', 'tipo' => 'select', 'opciones' => EST, 'lista' => 1, 'badge' => 1],
                'ultimo_acceso' => ['label' => 'Último acceso', 'lista' => 1, 'solo_lista' => 1],
            ],
            'antes_guardar' => function (array &$d, ?int $id) {
                if (!preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $d['usuario'])) return 'El usuario solo puede tener letras, números, punto, guion y guion bajo (mínimo 3).';
                if (isset($d['password'])) $d['password_hash'] = password_hash($d['password'], PASSWORD_DEFAULT);
                unset($d['password']);
                if ($id && $id === (int)usuario()['id'] && $d['estado'] !== 'Activo') return 'No puedes desactivar tu propio usuario.';
                return '';
            },
            'antes_eliminar' => fn($id) => $id === (int)usuario()['id'] ? 'No puedes eliminar tu propio usuario.' : '',
        ],
        'estudiantes' => [
            'titulo' => 'Estudiantes', 'singular' => 'estudiante', 'nuevo' => 'Nuevo estudiante', 'orden' => 't.apellidos, t.nombre',
            'campos' => [
                'matricula' => ['label' => 'Matrícula', 'lista' => 1, 'buscar' => 1, 'col' => 3, 'ayuda' => 'Vacío: se genera sola'],
                'nombre' => ['label' => 'Nombre(s)', 'req' => 1, 'lista' => 1, 'buscar' => 1, 'col' => 4],
                'apellidos' => ['label' => 'Apellidos', 'req' => 1, 'lista' => 1, 'buscar' => 1, 'col' => 5],
                'curp' => ['label' => 'CURP', 'tipo' => 'curp', 'lista' => 1, 'buscar' => 1, 'col' => 4],
                'fecha_nacimiento' => ['label' => 'Fecha de nacimiento', 'tipo' => 'date', 'col' => 4],
                'sexo' => ['label' => 'Sexo', 'tipo' => 'select', 'opciones' => ['', 'Mujer', 'Hombre', 'Otro'], 'col' => 4],
                'telefono' => ['label' => 'Teléfono / WhatsApp', 'tipo' => 'tel', 'lista' => 1, 'buscar' => 1, 'col' => 4],
                'correo' => ['label' => 'Correo', 'tipo' => 'email', 'col' => 4],
                'direccion' => ['label' => 'Domicilio', 'col' => 4],
                'tutor' => ['label' => 'Tutor (menores de edad)', 'col' => 6],
                'telefono_tutor' => ['label' => 'Teléfono del tutor', 'tipo' => 'tel', 'col' => 6],
                'doc_secundaria' => ['label' => 'Certificado de secundaria', 'tipo' => 'bool', 'lista' => 1, 'filtro' => 1, 'col' => 4],
                'doc_curp' => ['label' => 'CURP (copia)', 'tipo' => 'bool', 'lista' => 1, 'filtro' => 1, 'col' => 4],
                'doc_ine' => ['label' => 'INE', 'tipo' => 'bool', 'lista' => 1, 'filtro' => 1, 'col' => 4],
                'notas' => ['label' => 'Notas', 'tipo' => 'textarea', 'col' => 8],
                'estado' => ['label' => 'Estado', 'tipo' => 'select', 'opciones' => ['Activo', 'Baja', 'Egresado'], 'lista' => 1, 'badge' => 1, 'filtro' => 1, 'col' => 4],
            ],
            'antes_guardar' => function (array &$d) { if ($d['sexo'] === '') $d['sexo'] = null; if ($d['matricula'] === '') $d['matricula'] = null; return ''; },
            'despues_insertar' => function (int $id, array $d) { if (empty($d['matricula'])) q('UPDATE estudiantes SET matricula=? WHERE id=?', ['SEA' . date('y') . str_pad((string)$id, 4, '0', STR_PAD_LEFT), $id]); },
            'toolbar' => fn() => can('estudiantes', 'crear') ? '<a class="btn btn-outline-sea" href="' . e(url('estudiantes', 'importar')) . '"><i class="bi bi-upload"></i> Importar</a>' : '',
            'acciones_fila' => fn($r) => (can('kardex') ? '<a class="btn btn-icon" title="Kardex" href="' . e(url('kardex', 'lista', ['id' => $r['id']])) . '"><i class="bi bi-person-vcard"></i></a>' : '') . (can('inscripciones', 'crear') ? '<a class="btn btn-icon" title="Inscribir" href="' . e(url('inscripciones', 'nuevo', ['estudiante' => $r['id']])) . '"><i class="bi bi-person-plus"></i></a>' : ''),
            'acciones' => ['importar' => 'estudiantes_importar'],
        ],
        'examenes' => [
            'titulo' => 'Examen oficial', 'singular' => 'registro de examen', 'nuevo' => 'Registrar examen', 'orden' => 't.fecha DESC',
            'ayuda' => 'Resultado del examen oficial (Acuerdo 286 u otro) que aplica la autoridad educativa. Las calificaciones internas se capturan en «Calificaciones».',
            'tabla' => 'examenes_oficiales',
            'campos' => [
                'inscripcion_id' => ['label' => 'Alumno · grupo', 'tipo' => 'fk', 'ref' => $refInscripcion, 'req' => 1, 'lista' => 1, 'col' => 12],
                'fecha' => ['label' => 'Fecha de aplicación', 'tipo' => 'date', 'lista' => 1, 'col' => 4],
                'sede' => ['label' => 'Sede', 'lista' => 1, 'buscar' => 1, 'col' => 4],
                'folio' => ['label' => 'Folio', 'lista' => 1, 'buscar' => 1, 'col' => 4],
                'resultado' => ['label' => 'Resultado', 'tipo' => 'select', 'opciones' => ['Programado', 'Aprobado', 'No aprobado', 'No se presentó'], 'lista' => 1, 'badge' => 1, 'filtro' => 1, 'col' => 4],
                'puntaje' => ['label' => 'Puntaje', 'lista' => 1, 'col' => 4],
                'observaciones' => ['label' => 'Observaciones', 'col' => 12],
            ],
        ],
    ];
    return $c;
}

/** Importación masiva de estudiantes desde un archivo CSV (Excel → Guardar como CSV UTF-8). */
function estudiantes_importar(): void
{
    require_perm('estudiantes', 'crear');
    $res = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $res = ['ok' => 0, 'err' => []];
        $f = $_FILES['archivo']['tmp_name'] ?? '';
        if (!$f || !is_uploaded_file($f)) $res['err'][] = 'Selecciona un archivo CSV.';
        else {
            $txt = file_get_contents($f);
            $txt = preg_replace('/^\xEF\xBB\xBF/', '', $txt);
            if (!mb_check_encoding($txt, 'UTF-8')) $txt = mb_convert_encoding($txt, 'UTF-8', 'Windows-1252');
            $lines = preg_split('/\r\n|\n|\r/', trim($txt));
            $sep = substr_count($lines[0] ?? '', ';') > substr_count($lines[0] ?? '', ',') ? ';' : ',';
            $head = array_map(fn($h) => strtolower(trim(iconv('UTF-8', 'ASCII//TRANSLIT', $h))), str_getcsv(array_shift($lines), $sep));
            $map = ['nombre' => 'nombre', 'nombres' => 'nombre', 'apellidos' => 'apellidos', 'curp' => 'curp', 'telefono' => 'telefono', 'celular' => 'telefono', 'correo' => 'correo', 'email' => 'correo', 'fecha_nacimiento' => 'fecha_nacimiento', 'sexo' => 'sexo', 'direccion' => 'direccion', 'domicilio' => 'direccion'];
            $idx = [];
            foreach ($head as $i => $h) if (isset($map[$h])) $idx[$map[$h]] = $i;
            if (!isset($idx['nombre'], $idx['apellidos'])) $res['err'][] = 'El archivo debe tener al menos las columnas «nombre» y «apellidos».';
            else foreach ($lines as $n => $ln) {
                if (trim($ln) === '') continue;
                $c = str_getcsv($ln, $sep);
                $d = [];
                foreach ($idx as $k => $i) $d[$k] = trim($c[$i] ?? '');
                if ($d['nombre'] === '' || $d['apellidos'] === '') { $res['err'][] = 'Renglón ' . ($n + 2) . ': falta nombre o apellidos.'; continue; }
                $d['curp'] = mb_strtoupper($d['curp'] ?? '');
                if ($d['curp'] !== '' && !valida_curp($d['curp'])) { $res['err'][] = 'Renglón ' . ($n + 2) . ': CURP no válida (' . $d['curp'] . ').'; continue; }
                if ($d['curp'] === '') $d['curp'] = null;
                if (isset($d['sexo']) && !in_array($d['sexo'], ['Mujer', 'Hombre', 'Otro'], true)) $d['sexo'] = null;
                if (isset($d['fecha_nacimiento']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['fecha_nacimiento'])) $d['fecha_nacimiento'] = null;
                if (isset($d['correo']) && $d['correo'] !== '' && !filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) $d['correo'] = null;
                try {
                    q('INSERT INTO estudiantes (' . implode(',', array_keys($d)) . ') VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')', array_values($d));
                    $id = (int)db()->lastInsertId();
                    q('UPDATE estudiantes SET matricula=? WHERE id=?', ['SEA' . date('y') . str_pad((string)$id, 4, '0', STR_PAD_LEFT), $id]);
                    $res['ok']++;
                } catch (PDOException $ex) {
                    $res['err'][] = 'Renglón ' . ($n + 2) . ': ' . (err_duplicado($ex) ? 'la CURP ya está registrada.' : 'no se pudo guardar.');
                }
            }
        }
    }
    layout_start('Importar estudiantes', 'estudiantes');
    if ($res) {
        echo '<div class="alert alert-' . ($res['err'] ? 'warning' : 'success') . '"><b>' . $res['ok'] . ' estudiante(s) importado(s).</b>';
        if ($res['err']) echo '<ul class="mb-0 mt-2">' . implode('', array_map(fn($x) => '<li>' . e($x) . '</li>', array_slice($res['err'], 0, 50))) . '</ul>';
        echo '</div>';
    }
    echo '<div class="card card-sea form-card"><div class="card-body"><p>Sube un archivo <b>CSV</b> (en Excel: <i>Archivo → Guardar como → CSV UTF-8</i>). La primera fila debe tener los encabezados:</p>
<pre class="code">nombre,apellidos,curp,telefono,correo,fecha_nacimiento,sexo,direccion</pre>
<p class="small text-muted">Obligatorios: nombre y apellidos. Fecha en formato AAAA-MM-DD. Sexo: Mujer, Hombre u Otro. Las CURP repetidas se omiten. También sirve el archivo de respuestas del formulario de inscripción si renombras sus columnas.</p>
<form method="post" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center">' . csrf_field() . '<input class="form-control w-auto" type="file" name="archivo" accept=".csv,text/csv" required><button class="btn btn-sea"><i class="bi bi-upload"></i> Importar</button><a class="btn btn-light" href="' . e(url('estudiantes')) . '">Volver</a></form></div></div>';
    layout_end();
}
