# Sistema de Gestión Escolar SEA

Sistema web para **Servicios de Educación Avanzada (SEA)**, hecho en PHP. Funciona con **PostgreSQL (Supabase)** o con **MySQL / MariaDB**. Lleva el control de alumnos, inscripciones, grupos, asistencia, calificaciones, examen oficial, cobranza con recibos, y listados para imprimir.

## Requisitos

- PHP 8.1 o superior con `mbstring` y la extensión del motor que uses:
  - `pdo_pgsql` para Supabase / PostgreSQL 13+ (en XAMPP viene incluida, pero hay que activarla; ver abajo).
  - `pdo_mysql` para MySQL 5.7+ o MariaDB 10.4+.
- No necesita internet: Bootstrap, los íconos, las gráficas y las tipografías vienen incluidos en `assets/vendor`.

## Base de datos en Supabase (PostgreSQL)

GitHub solo guarda el código. El PHP se ejecuta en tu computadora (XAMPP) o en un hosting, y se conecta a la base de datos de Supabase por internet.

1. **Crear la base.** En el proyecto de Supabase, abre **SQL Editor** y ejecuta, en este orden:
   - `sql/schema_pgsql.sql`: crea las tablas y activa la protección (RLS) para que la API pública de Supabase no pueda leer los datos.
   - `sql/catalogos_pgsql.sql`: carga roles, permisos, institución, niveles, turnos, programas con costos y el ciclo actual.
2. **Activar PostgreSQL en XAMPP.** Abre `C:\xampp\php\php.ini`, busca las líneas `;extension=pdo_pgsql` y `;extension=pgsql`, y quítales el `;` del principio. Guarda y reinicia **Apache** en el XAMPP Control Panel.
3. **Copiar el sistema.** Copia la carpeta del repositorio a `C:\xampp\htdocs\sea-escolar`.
4. **Datos de conexión.** En Supabase, pulsa **Connect** (arriba en el proyecto) → **Session pooler**. Ahí están el host (termina en `pooler.supabase.com`), el puerto `5432`, la base `postgres` y el usuario (`postgres.xxxxxxxx`). La contraseña es la que pusiste al crear el proyecto. Si no la recuerdas, cámbiala en **Project Settings → Database**.
5. **Instalar.** Abre `http://localhost/sea-escolar/instalar.php`, elige **PostgreSQL / Supabase**, captura esos datos y crea tu usuario administrador. Como la base ya tiene los catálogos, el instalador solo crea al administrador. Si la base estuviera vacía, también crearía las tablas.
6. Borra `instalar.php` al terminar.

> La contraseña de la base se guarda solo en `config.php`, en tu computadora o en tu hosting. Ese archivo está en `.gitignore` y **nunca debe subirse a GitHub**.

## Instalación local con MySQL (XAMPP en Windows)

1. Instala XAMPP y abre el **XAMPP Control Panel**. Inicia **Apache** y **MySQL**.
2. Copia la carpeta `sea-escolar` dentro de `C:\xampp\htdocs\`.
3. En el navegador abre `http://localhost/sea-escolar/instalar.php`.
4. Llena el formulario:
   - **Base de datos:** motor «MySQL / MariaDB», servidor `localhost`, base `sea_escolar`, usuario `root`, contraseña vacía (lo normal en XAMPP).
   - **Administrador:** tu nombre, el usuario y una contraseña de al menos 8 caracteres.
   - Marca **«Cargar datos de demostración»** solo si quieres probar con alumnos ficticios.
5. Pulsa **Instalar**. Después **borra el archivo `instalar.php`**.
6. Entra en `http://localhost/sea-escolar/` con tu usuario.

> Si probaste con datos de demostración y quieres empezar en limpio: en phpMyAdmin borra la base `sea_escolar`, borra los archivos `config.php` e `instalado.lock`, y vuelve a correr el instalador.

## Instalación en hosting (cPanel u otro)

> Con Supabase no necesitas el paso 1: usa los datos de conexión de Supabase en el instalador y confirma que el hosting tenga la extensión `pdo_pgsql`.

1. En cPanel crea una base MySQL y un usuario con todos los permisos sobre ella. Anota el nombre completo de ambos (suelen llevar un prefijo, por ejemplo `cuenta_sea`).
2. Sube el contenido de `sea-escolar` a una carpeta del dominio (por ejemplo `public_html/escolar`).
3. Abre `https://tudominio.com/escolar/instalar.php` y captura los datos de esa base.
4. Borra `instalar.php` al terminar.
5. Usa siempre **https** (certificado SSL activo en el hosting).

## Módulos

| Área | Módulo | Qué hace |
|---|---|---|
| Inicio | **Tablero** | Alumnos activos, ingresos del mes, adeudo vencido, exámenes próximos, documentos y guías pendientes, y gráficas. |
| Académico | **Estudiantes** | Expediente con CURP validada, contacto y tutor; documentos entregados (certificado de secundaria, CURP, INE). Matrícula automática. **Importación masiva** desde CSV. |
| | **Inscripciones** | Inscribe a un alumno en un grupo y **genera solo el calendario de pagos** del programa: inscripción más quincenas, mensualidades o semanas, con descuento o beca opcional. También: guía de estudio, fecha de examen individual, bajas, estado de cuenta y **contrato** imprimible. |
| | **Asistencia** | Pasar lista por sesión y concentrado por grupo, con porcentaje por alumno. |
| | **Calificaciones** | Simulacros, exámenes internos, parciales y tareas, por materia, con promedio en escala de 10. |
| | **Examen oficial** | Fecha, sede, folio, resultado (programado, aprobado, no aprobado, no se presentó) y puntaje. |
| | **Kardex estudiantil** | Historial completo del alumno, imprimible. |
| Cobranza | **Pago de cuotas** | Cobro que se aplica a las cuotas más antiguas (acepta pagos parciales), **recibo de caja** con el importe en letra, cancelación de pagos y reporte por periodo y método de pago. |
| Reportes | **Listados e informes** | Lista de asistencia en blanco, control de documentación, aplicación de examen, avance general, adeudos vencidos, ingresos por programa y directorio. |
| Estructura escolar | **Grupos, Programas y costos, Materias, Asignación de materias, Ciclos escolares, Niveles, Turnos y modalidades, Institución** | Catálogos con buscador, filtros, paginación, Excel y PDF. |
| Personal | **Personal docente, Personal administrativo** | Datos del personal. |
| Seguridad | **Usuarios, Roles, Permisos** | Acceso con contraseña cifrada; matriz de permisos por rol (ver, crear, editar, eliminar) en cada módulo. |

Todos los listados se exportan a **Excel** (archivo CSV que Excel abre directamente) y a **PDF**: se abre una vista lista para imprimir en tamaño carta y, en la ventana de impresión, se elige «Guardar como PDF».

## Roles incluidos

- **Administrador:** acceso total.
- **Control escolar:** todo excepto la seguridad del sistema. Puede cobrar, pero no cancelar pagos.
- **Caja:** cobro, recibos y consulta.
- **Docente:** asistencia y calificaciones. Si su usuario está vinculado a un docente, solo ve sus grupos.

Los permisos se ajustan en **Seguridad → Permisos**.

## Datos que vienen precargados

- **Institución:** datos de contacto públicos de SEA.
- **Niveles y turnos:** los básicos para empezar.
- **Programas:** con los costos publicados en el sitio de SEA. **Revísalos en «Programas y costos»** antes de inscribir: el sitio tenía inconsistencias, por ejemplo la prepa de 2 años aparece con pagos quincenales en el texto y mensuales en el folleto.

## Seguridad

- Contraseñas con `password_hash`, protección CSRF en todos los formularios y consultas preparadas (PDO).
- Bloqueo de 15 minutos tras 5 intentos fallidos de inicio de sesión.
- La base guarda CURP y datos personales: publica un **aviso de privacidad** y limita quién tiene usuario.
- Haz respaldos periódicos de la base: en Supabase, **Database → Backups** (o `pg_dump`); en MySQL, phpMyAdmin → Exportar.
- En Supabase las tablas tienen RLS activado y sin permisos para los roles `anon` y `authenticated`. Si algún día publicas la llave *anon* del proyecto, no da acceso a los datos.

## Estructura de archivos

```
index.php          Enrutador principal (index.php?m=modulo&a=accion)
login.php / logout.php
instalar.php       Instalador (bórralo después de usarlo)
config.php         Lo crea el instalador (datos de conexión; no se sube a GitHub)
inc/               Núcleo: conexión, seguridad, plantilla, motor CRUD, cobranza, catálogos
modulos/           Pantallas de cada módulo
sql/schema.sql            Estructura de la base de datos (MySQL / MariaDB)
sql/schema_pgsql.sql      Estructura de la base de datos (PostgreSQL / Supabase)
sql/catalogos_pgsql.sql   Catálogos iniciales para cargar en Supabase
sql/datos_iniciales.php, sql/demo.php
assets/            Estilos SEA, logotipo, scripts y librerías locales
```

Para agregar un catálogo nuevo basta con configurarlo en `inc/catalogos.php` y añadirlo al menú en `MODULOS` (`inc/bootstrap.php`).
