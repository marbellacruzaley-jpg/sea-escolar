-- =====================================================================
--  Sistema de Gestión Escolar SEA — catálogos iniciales (PostgreSQL / Supabase)
--  Ejecutar DESPUÉS de sql/schema_pgsql.sql, en una base sin datos.
--  Roles y permisos, institución, niveles, turnos, programas con costos y ciclo actual.
--  No incluye usuarios: el administrador se crea con instalar.php.
-- =====================================================================
BEGIN;

-- roles
INSERT INTO roles (id, nombre, descripcion) VALUES (1, 'Administrador', 'Acceso total, incluida la seguridad del sistema');
INSERT INTO roles (id, nombre, descripcion) VALUES (2, 'Control escolar', 'Alumnos, inscripciones, grupos, calificaciones y reportes');
INSERT INTO roles (id, nombre, descripcion) VALUES (3, 'Caja', 'Cobro de cuotas, recibos y consulta de alumnos');
INSERT INTO roles (id, nombre, descripcion) VALUES (4, 'Docente', 'Asistencia y calificaciones de sus grupos');

-- permisos
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'dashboard', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'estudiantes', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'inscripciones', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'asistencia', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'calificaciones', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'examenes', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'kardex', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'pagos', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'reportes', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'grupos', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'programas', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'materias', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'asignaciones', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'ciclos', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'niveles', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'turnos', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'instituciones', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'docentes', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'administrativos', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'usuarios', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'roles', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (1, 'permisos', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'dashboard', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'estudiantes', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'inscripciones', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'asistencia', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'calificaciones', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'examenes', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'kardex', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'pagos', 1, 1, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'reportes', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'grupos', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'programas', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'materias', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'asignaciones', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'ciclos', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'niveles', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'turnos', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'instituciones', 1, 0, 1, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'docentes', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'administrativos', 1, 1, 1, 1);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'usuarios', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'roles', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (2, 'permisos', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'dashboard', 1, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'estudiantes', 1, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'inscripciones', 1, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'asistencia', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'calificaciones', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'examenes', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'kardex', 1, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'pagos', 1, 1, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'reportes', 1, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'grupos', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'programas', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'materias', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'asignaciones', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'ciclos', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'niveles', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'turnos', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'instituciones', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'docentes', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'administrativos', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'usuarios', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'roles', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (3, 'permisos', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'dashboard', 1, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'estudiantes', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'inscripciones', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'asistencia', 1, 1, 1, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'calificaciones', 1, 1, 1, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'examenes', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'kardex', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'pagos', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'reportes', 1, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'grupos', 1, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'programas', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'materias', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'asignaciones', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'ciclos', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'niveles', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'turnos', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'instituciones', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'docentes', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'administrativos', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'usuarios', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'roles', 0, 0, 0, 0);
INSERT INTO permisos (rol_id, modulo, ver, crear, editar, eliminar) VALUES (4, 'permisos', 0, 0, 0, 0);

-- instituciones
INSERT INTO instituciones (id, nombre, siglas, tipo, rvoe, cct, direccion, telefono, correo, estado, creado) VALUES (1, 'Servicios de Educación Avanzada', 'SEA', 'Centro de capacitación', NULL, NULL, 'Calle Caoba #10, Col. Arboledas del Río Grande, C.P. 58195, Morelia, Mich.', '443 453 8925 · WhatsApp 443 431 9296', 'seaservicioseducativos@gmail.com', 'Activo', '2026-12-01 22:49:18');

-- niveles
INSERT INTO niveles (id, nombre, estado) VALUES (1, 'Secundaria', 'Activo');
INSERT INTO niveles (id, nombre, estado) VALUES (2, 'Bachillerato', 'Activo');
INSERT INTO niveles (id, nombre, estado) VALUES (3, 'Licenciatura', 'Activo');
INSERT INTO niveles (id, nombre, estado) VALUES (4, 'Maestría', 'Activo');
INSERT INTO niveles (id, nombre, estado) VALUES (5, 'Certificación laboral', 'Activo');

-- turnos
INSERT INTO turnos (id, nombre, modalidad, horario, estado) VALUES (1, 'Sabatino presencial', 'Presencial', 'Sábados 8:00 a 13:00', 'Activo');
INSERT INTO turnos (id, nombre, modalidad, horario, estado) VALUES (2, 'Sabatino en línea', 'En línea', 'Sábados 8:00 a 13:00', 'Activo');
INSERT INTO turnos (id, nombre, modalidad, horario, estado) VALUES (3, 'Digital flexible', 'En línea', '8 a 10 horas por semana en plataforma', 'Activo');
INSERT INTO turnos (id, nombre, modalidad, horario, estado) VALUES (4, 'Jueves en línea', 'En línea', 'Jueves 19:00 a 21:00', 'Activo');

-- programas
INSERT INTO programas (id, institucion_id, nivel_id, nombre, duracion, sesiones, inscripcion, num_pagos, monto_pago, periodicidad, estado) VALUES (1, 1, 2, 'Prepa en 3 meses (Acuerdo 286)', '3 meses', 12, 1500.00, 12, 750.00, 'Quincenal', 'Activo');
INSERT INTO programas (id, institucion_id, nivel_id, nombre, duracion, sesiones, inscripcion, num_pagos, monto_pago, periodicidad, estado) VALUES (2, 1, 2, 'Preparatoria en 2 años', '2 años', 96, 1500.00, 24, 800.00, 'Quincenal', 'Activo');
INSERT INTO programas (id, institucion_id, nivel_id, nombre, duracion, sesiones, inscripcion, num_pagos, monto_pago, periodicidad, estado) VALUES (3, 1, 3, 'Licenciatura por experiencia laboral', '2 a 18 meses', 72, 1900.00, 18, 2885.00, 'Mensual', 'Activo');
INSERT INTO programas (id, institucion_id, nivel_id, nombre, duracion, sesiones, inscripcion, num_pagos, monto_pago, periodicidad, estado) VALUES (4, 1, 4, 'Maestría en Ciencias de la Educación', '2 años', 96, 2300.00, 24, 2600.00, 'Mensual', 'Activo');
INSERT INTO programas (id, institucion_id, nivel_id, nombre, duracion, sesiones, inscripcion, num_pagos, monto_pago, periodicidad, estado) VALUES (5, 1, 1, 'Secundaria INEA', '4 pasos', 8, 0.00, 0, 0.00, 'Mensual', 'Activo');
INSERT INTO programas (id, institucion_id, nivel_id, nombre, duracion, sesiones, inscripcion, num_pagos, monto_pago, periodicidad, estado) VALUES (6, 1, 1, 'Secundaria Comunidad Sorda', '', 0, 0.00, 0, 0.00, 'Mensual', 'Activo');
INSERT INTO programas (id, institucion_id, nivel_id, nombre, duracion, sesiones, inscripcion, num_pagos, monto_pago, periodicidad, estado) VALUES (7, 1, 5, 'Certificación EC0217.01 (CONOCER)', '6 sesiones', 6, 0.00, 0, 0.00, 'Semanal', 'Activo');

-- ciclos
INSERT INTO ciclos (id, nombre, fecha_inicio, fecha_fin, estado) VALUES (1, '2026-B', '2026-07-01', '2026-12-31', 'Activo');

-- Continúa la numeración después de los registros cargados
SELECT pg_catalog.setval('ciclos_id_seq', 1, true);
SELECT pg_catalog.setval('instituciones_id_seq', 1, true);
SELECT pg_catalog.setval('niveles_id_seq', 5, true);
SELECT pg_catalog.setval('programas_id_seq', 7, true);
SELECT pg_catalog.setval('roles_id_seq', 4, true);
SELECT pg_catalog.setval('turnos_id_seq', 4, true);

COMMIT;
