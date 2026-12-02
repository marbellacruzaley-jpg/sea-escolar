-- =====================================================================
--  Sistema de Gestión Escolar SEA — Servicios de Educación Avanzada
--  Base de datos MySQL / MariaDB (utf8mb4)
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------- Institución y estructura académica ----------
CREATE TABLE IF NOT EXISTS instituciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(160) NOT NULL,
  siglas VARCHAR(20) NULL,
  tipo ENUM('Centro de capacitación','Institución avaladora','Sede') NOT NULL DEFAULT 'Centro de capacitación',
  rvoe VARCHAR(80) NULL,
  cct VARCHAR(30) NULL,
  direccion VARCHAR(255) NULL,
  telefono VARCHAR(60) NULL,
  correo VARCHAR(120) NULL,
  estado ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo',
  creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ciclos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL,
  fecha_inicio DATE NULL,
  fecha_fin DATE NULL,
  estado ENUM('Activo','Cerrado') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS niveles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  estado ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS turnos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  modalidad ENUM('Presencial','En línea','Mixta') NOT NULL DEFAULT 'Presencial',
  horario VARCHAR(120) NULL,
  estado ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS programas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  institucion_id INT NULL,
  nivel_id INT NULL,
  nombre VARCHAR(160) NOT NULL,
  duracion VARCHAR(60) NULL,
  sesiones INT NOT NULL DEFAULT 0,
  inscripcion DECIMAL(10,2) NOT NULL DEFAULT 0,
  num_pagos INT NOT NULL DEFAULT 0,
  monto_pago DECIMAL(10,2) NOT NULL DEFAULT 0,
  periodicidad ENUM('Quincenal','Mensual','Semanal') NOT NULL DEFAULT 'Quincenal',
  estado ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo',
  FOREIGN KEY (institucion_id) REFERENCES instituciones(id),
  FOREIGN KEY (nivel_id) REFERENCES niveles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS materias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  programa_id INT NOT NULL,
  clave VARCHAR(20) NULL,
  nombre VARCHAR(120) NOT NULL,
  orden INT NOT NULL DEFAULT 0,
  estado ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo',
  FOREIGN KEY (programa_id) REFERENCES programas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Personal ----------
CREATE TABLE IF NOT EXISTS docentes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  apellidos VARCHAR(120) NOT NULL,
  curp VARCHAR(18) NULL,
  especialidad VARCHAR(120) NULL,
  cedula VARCHAR(30) NULL,
  telefono VARCHAR(40) NULL,
  correo VARCHAR(120) NULL,
  estado ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS administrativos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  apellidos VARCHAR(120) NOT NULL,
  curp VARCHAR(18) NULL,
  cargo VARCHAR(80) NULL,
  telefono VARCHAR(40) NULL,
  correo VARCHAR(120) NULL,
  estado ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS grupos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ciclo_id INT NULL,
  programa_id INT NOT NULL,
  turno_id INT NULL,
  docente_id INT NULL,
  nombre VARCHAR(120) NOT NULL,
  fecha_inicio DATE NULL,
  fecha_examen DATE NULL,
  cupo INT NOT NULL DEFAULT 30,
  estado ENUM('Abierto','En curso','Concluido','Cancelado') NOT NULL DEFAULT 'Abierto',
  FOREIGN KEY (ciclo_id) REFERENCES ciclos(id),
  FOREIGN KEY (programa_id) REFERENCES programas(id),
  FOREIGN KEY (turno_id) REFERENCES turnos(id),
  FOREIGN KEY (docente_id) REFERENCES docentes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS asignaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  grupo_id INT NOT NULL,
  materia_id INT NOT NULL,
  docente_id INT NOT NULL,
  UNIQUE KEY uq_grupo_materia (grupo_id, materia_id),
  FOREIGN KEY (grupo_id) REFERENCES grupos(id),
  FOREIGN KEY (materia_id) REFERENCES materias(id),
  FOREIGN KEY (docente_id) REFERENCES docentes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Seguridad ----------
CREATE TABLE IF NOT EXISTS roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  descripcion VARCHAR(200) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permisos (
  rol_id INT NOT NULL,
  modulo VARCHAR(40) NOT NULL,
  ver TINYINT(1) NOT NULL DEFAULT 0,
  crear TINYINT(1) NOT NULL DEFAULT 0,
  editar TINYINT(1) NOT NULL DEFAULT 0,
  eliminar TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (rol_id, modulo),
  FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  rol_id INT NOT NULL,
  docente_id INT NULL,
  nombre VARCHAR(120) NOT NULL,
  usuario VARCHAR(60) NOT NULL UNIQUE,
  correo VARCHAR(120) NULL,
  password_hash VARCHAR(255) NOT NULL,
  estado ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo',
  intentos INT NOT NULL DEFAULT 0,
  bloqueado_hasta DATETIME NULL,
  ultimo_acceso DATETIME NULL,
  FOREIGN KEY (rol_id) REFERENCES roles(id),
  FOREIGN KEY (docente_id) REFERENCES docentes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Estudiantes e inscripciones ----------
CREATE TABLE IF NOT EXISTS estudiantes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  matricula VARCHAR(20) NULL UNIQUE,
  nombre VARCHAR(80) NOT NULL,
  apellidos VARCHAR(120) NOT NULL,
  curp VARCHAR(18) NULL UNIQUE,
  fecha_nacimiento DATE NULL,
  sexo ENUM('Mujer','Hombre','Otro') NULL,
  telefono VARCHAR(40) NULL,
  correo VARCHAR(120) NULL,
  direccion VARCHAR(255) NULL,
  tutor VARCHAR(120) NULL,
  telefono_tutor VARCHAR(40) NULL,
  doc_secundaria TINYINT(1) NOT NULL DEFAULT 0,
  doc_curp TINYINT(1) NOT NULL DEFAULT 0,
  doc_ine TINYINT(1) NOT NULL DEFAULT 0,
  notas TEXT NULL,
  estado ENUM('Activo','Baja','Egresado') NOT NULL DEFAULT 'Activo',
  creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inscripciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  folio VARCHAR(20) NULL UNIQUE,
  estudiante_id INT NOT NULL,
  grupo_id INT NOT NULL,
  fecha DATE NOT NULL,
  descuento DECIMAL(5,2) NOT NULL DEFAULT 0,
  guia_completa TINYINT(1) NOT NULL DEFAULT 0,
  fecha_examen DATE NULL,
  estado ENUM('Activa','Concluida','Baja') NOT NULL DEFAULT 'Activa',
  notas TEXT NULL,
  creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_est_grupo (estudiante_id, grupo_id),
  FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id),
  FOREIGN KEY (grupo_id) REFERENCES grupos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Cobranza ----------
CREATE TABLE IF NOT EXISTS cuotas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  inscripcion_id INT NOT NULL,
  numero INT NOT NULL DEFAULT 0,
  concepto VARCHAR(80) NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  pagado DECIMAL(10,2) NOT NULL DEFAULT 0,
  vencimiento DATE NOT NULL,
  estado ENUM('Pendiente','Parcial','Pagada','Cancelada') NOT NULL DEFAULT 'Pendiente',
  FOREIGN KEY (inscripcion_id) REFERENCES inscripciones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pagos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  folio VARCHAR(20) NULL UNIQUE,
  inscripcion_id INT NOT NULL,
  fecha DATE NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  metodo ENUM('Efectivo','Transferencia','Tarjeta','Depósito') NOT NULL DEFAULT 'Efectivo',
  referencia VARCHAR(80) NULL,
  notas VARCHAR(255) NULL,
  usuario_id INT NULL,
  cancelado TINYINT(1) NOT NULL DEFAULT 0,
  creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (inscripcion_id) REFERENCES inscripciones(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pago_detalle (
  pago_id INT NOT NULL,
  cuota_id INT NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (pago_id, cuota_id),
  FOREIGN KEY (pago_id) REFERENCES pagos(id) ON DELETE CASCADE,
  FOREIGN KEY (cuota_id) REFERENCES cuotas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Asistencia ----------
CREATE TABLE IF NOT EXISTS sesiones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  grupo_id INT NOT NULL,
  fecha DATE NOT NULL,
  tema VARCHAR(160) NULL,
  UNIQUE KEY uq_grupo_fecha (grupo_id, fecha),
  FOREIGN KEY (grupo_id) REFERENCES grupos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS asistencias (
  sesion_id INT NOT NULL,
  inscripcion_id INT NOT NULL,
  presente TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (sesion_id, inscripcion_id),
  FOREIGN KEY (sesion_id) REFERENCES sesiones(id) ON DELETE CASCADE,
  FOREIGN KEY (inscripcion_id) REFERENCES inscripciones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Calificaciones ----------
CREATE TABLE IF NOT EXISTS evaluaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  grupo_id INT NOT NULL,
  materia_id INT NULL,
  nombre VARCHAR(120) NOT NULL,
  tipo ENUM('Simulacro','Examen interno','Parcial','Tarea') NOT NULL DEFAULT 'Examen interno',
  fecha DATE NULL,
  valor_max DECIMAL(5,2) NOT NULL DEFAULT 10,
  FOREIGN KEY (grupo_id) REFERENCES grupos(id) ON DELETE CASCADE,
  FOREIGN KEY (materia_id) REFERENCES materias(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS calificaciones (
  evaluacion_id INT NOT NULL,
  inscripcion_id INT NOT NULL,
  calificacion DECIMAL(5,2) NULL,
  PRIMARY KEY (evaluacion_id, inscripcion_id),
  FOREIGN KEY (evaluacion_id) REFERENCES evaluaciones(id) ON DELETE CASCADE,
  FOREIGN KEY (inscripcion_id) REFERENCES inscripciones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS examenes_oficiales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  inscripcion_id INT NOT NULL,
  fecha DATE NULL,
  sede VARCHAR(160) NULL,
  folio VARCHAR(60) NULL,
  resultado ENUM('Programado','Aprobado','No aprobado','No se presentó') NOT NULL DEFAULT 'Programado',
  puntaje VARCHAR(30) NULL,
  observaciones VARCHAR(255) NULL,
  FOREIGN KEY (inscripcion_id) REFERENCES inscripciones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
