# Informe Técnico — BARBER X

> **Versión:** 3.0 · **Fecha:** Diciembre de 2026  
> **Proyecto:** Sistema de Gestión Web para Barbería (`BARBER X`)  
> **Idioma y localización:** Español (`es-CO`), moneda COP (`$`)

---

## 1. Información general y stack tecnológico

**BARBER X** es una aplicación web cliente-servidor diseñada para centralizar la operación diaria de una barbería: registro y autenticación de usuarios por rol, catálogo de servicios, agendamiento en tiempo real sin colisiones, seguimiento automático de citas, panel del barbero, administración integral, reportes consolidados, recuperación de contraseña por correo y soporte integrado (manual, video tutorial y cola de calidad/sugerencias).

| Capa | Tecnología | Detalle |
| --- | --- | --- |
| **Backend** | PHP 8.1+ (POO, sin framework) | Arquitectura por capas con interfaces y tipado estricto (`strict_types=1`). |
| **Base de datos** | MySQL 8.x / MariaDB 10.4+ | Motor InnoDB, codificación `utf8mb4_unicode_ci`, acceso exclusivo vía **PDO**. |
| **Frontend** | HTML5, CSS3, JavaScript ES6+ | Interfaz modular sin dependencias pesadas de build ni frameworks SPA. |
| **Correo transaccional** | SMTP nativo (`SmtpMailer.php`) | Configurado para **Brevo SMTP** mediante variables de entorno en `.env`. |
| **Entorno local** | Apache + PHP + MySQL (XAMPP) | Despliegue estándar compatible con LAMP / WAMP / XAMPP. |

---

## 2. Arquitectura por capas

El backend separa responsabilidades en tres capas principales más configuración transversal:

```text
[ Navegador (HTML5 / CSS3 / JS ES6+) ]
                │  HTTP + JSON + Cookie PHPSESSID + X-CSRF-Token
                ▼
[ Backend/Controllers/*.php ]   ← Entrada HTTP, ApiResponse.php (sesión, 8h, session_version, CSRF)
                │
                ▼
[ Backend/Services/*.php ]      ← Reglas de negocio, validaciones, transacciones, correos, rate limiting
                │
                ▼
[ Backend/Repositories/*.php ]  ← Único acceso SQL mediante PDO parametrizado (interfaces + impl.)
                │
                ▼
[ MySQL / MariaDB (barber_x) ]  ← 12 tablas InnoDB consolidadas en Database/schema.sql
```

- **`Backend/Config/`**: `Autoloader.php` y `EnvLoader.php` (carga segura de `.env` sin librerías externas).
- **`Backend/Controllers/`**: `ApiResponse.php` centraliza encabezados JSON, parámetros de cookie de sesión (`HttpOnly`, `SameSite=Lax`, `Secure` bajo HTTPS, `lifetime` 8 h), verificación de expiración en servidor, validación de `session_version`, validación obligatoria de `X-CSRF-Token` en mutaciones (`POST`, `PUT`, `DELETE`) y serialización de `ApiResponseException`.
- **`Backend/Services/`**: concentra validaciones de negocio, control de permisos por rol, manejo de transacciones, generación de códigos temporales, envío SMTP, control de intentos de login y registro de errores de calidad.
- **`Backend/Repositories/`**: abstrae todas las consultas SQL detrás de interfaces (`*RepositoryInterface.php`) e implementaciones concretas (`*Repository.php`) sobre `ConexionBaseDatos.php`.

---

## 3. Estructura real del proyecto

```text
Barber_X/
├── index.html                          # Documento principal y vistas del sistema
├── .env                                # Variables de entorno locales (no versionado)
├── .env.example                        # Plantilla de variables de entorno
├── .gitignore                          # Excluye .env y temporales
├── composer.json                       # Metadatos del proyecto PHP
├── README.md                           # Guía rápida de instalación y uso
├── Backend/
│   ├── Config/
│   │   ├── Autoloader.php
│   │   └── EnvLoader.php
│   ├── Controllers/
│   │   ├── ApiResponse.php             # Respuesta JSON, sesión, expiración, CSRF y session_version
│   │   ├── barberos.php
│   │   ├── calidad.php
│   │   ├── citas.php
│   │   ├── manual.php                  # Manual de usuario y descarga segura de anexos (lista blanca)
│   │   ├── personas.php
│   │   ├── recuperacion.php
│   │   ├── reportes.php
│   │   ├── servicios.php
│   │   ├── sesion.php
│   │   └── video.php
│   ├── Services/
│   │   ├── BarberoService.php          (+ barberos.php)
│   │   ├── CalidadLogger.php           (+ calidad_logger.php)
│   │   ├── CalidadService.php          (+ calidad.php)
│   │   ├── CitaService.php             (+ citas.php)
│   │   ├── LoginRateLimiter.php        # Límite independiente: 5/cuenta y 15/IP en 15 min
│   │   ├── ManualService.php           (+ manual.php)
│   │   ├── PersonaService.php          (+ personas.php)
│   │   ├── RecuperacionService.php     # Flujo de recuperación de contraseña en 3 pasos
│   │   ├── ReporteService.php          (+ reportes.php)
│   │   ├── ServicioService.php         (+ servicios.php)
│   │   ├── SesionService.php           (+ sesion.php)
│   │   ├── SmtpMailer.php              # Cliente SMTP nativo (TLS/STARTTLS para Brevo)
│   │   └── VideoService.php            (+ video.php)
│   └── Repositories/
│       ├── ConexionBaseDatos.php
│       ├── BarberoRepository.php       (+ Interface)
│       ├── CalidadRepository.php       (+ Interface)
│       ├── CitaRepository.php          (+ Interface)
│       ├── ManualRepository.php        (+ Interface)
│       ├── PersonaRepository.php       (+ Interface)
│       ├── RecuperacionRepository.php  (+ Interface)
│       ├── ServicioRepository.php      (+ Interface)
│       ├── SesionRepository.php        (+ Interface)
│       └── VideoRepository.php         (+ Interface)
├── Database/
│   └── schema.sql                      # Esquema único consolidado (12 tablas + datos iniciales)
├── Docs/
│   ├── Informe_tecnico.md              # Este informe técnico
│   ├── SRS_Barber_X.docx               # Especificación de Requisitos de Software (v3.0)
│   ├── PAC.docx                        # Plan de Aseguramiento de Calidad
│   └── modelo_entidad_relacion.svg     # Diagrama ER actualizado (12 tablas)
├── Frontend/
│   ├── CSS/
│   │   ├── styles.css                  # Variables, tema oscuro neón, tipografía y base
│   │   ├── components.css              # Botones, formularios, tarjetas y tablas base
│   │   ├── components-modals.css       # Modales y diálogos de confirmación
│   │   ├── modules.css                 # Anexos, toasts, recuperación, pull-to-refresh y hover states
│   │   └── responsive.css              # Breakpoints móviles, menú overlay y layout adaptativo
│   ├── JS/
│   │   ├── api.js                      # Cliente HTTP JSON y cabecera X-CSRF-Token
│   │   ├── appointments.js             # Calendario, bloques 60 min, historial y reprogramación
│   │   ├── barbers.js                  # Panel y métricas del barbero
│   │   ├── common.js                   # Eventos globales, paginación, toasts, sticky header y PTR
│   │   ├── manual.js                   # Manual ilustrado y carga de anexos (SQL / Informe Técnico)
│   │   ├── people.js                   # CRUD de clientes y barberos
│   │   ├── quality.js                  # Cola de errores y sugerencias
│   │   ├── recovery.js                 # UI de recuperación de contraseña (3 pasos)
│   │   ├── reports.js                  # KPIs, gráficos, historial y descargas
│   │   ├── services.js                 # Catálogo cliente y CRUD de servicios admin
│   │   ├── session.js                  # Login, registro, logout y navegación por rol
│   │   ├── validation.js               # Validaciones en línea, ojo de contraseña y medidor de fuerza
│   │   └── video.js                    # Reproductor y carga MP4 con barra de progreso
│   ├── Images/                         # Capturas del manual y recursos visuales
│   └── partials/
│       ├── admin-annexes.html          # Módulo de Anexos del panel administrador
│       └── client-barber-views.html    # Vistas de Cliente y Barbero
└── videos/                             # Video tutorial MP4 administrable
```

---

## 4. Controladores y endpoints HTTP (`Backend/Controllers/`)

| Controlador | Métodos | Función principal | Acceso |
| --- | --- | --- | --- |
| `sesion.php` | `GET`, `POST` | Consultar sesión/CSRF; `login`, `logout`, `registro` de cliente (exige términos aceptados). | Público / Autenticado |
| `recuperacion.php` | `GET`, `POST` | Flujo de 3 pasos: solicitar código, verificar (6 dígitos) y definir nueva contraseña. | Público (sesión temporal) |
| `personas.php` | `GET`, `POST`, `PUT`, `DELETE` | CRUD de clientes y barberos (crea/edita `cuenta_barbero` y estado `activo`). | Solo Administrador |
| `barberos.php` | `GET` | Listado de barberos activos para selección en reservas. | Autenticado |
| `servicios.php` | `GET`, `POST`, `PUT` | Consulta catálogo (activos para cliente) y CRUD administrativo (`duracion` 5–720 min). | Autenticado / Admin |
| `citas.php` | `GET`, `POST`, `PUT` | Horarios (`?accion=horarios`), autocompletado al consultar, creación, reprogramación y cancelación. | Cliente / Barbero / Admin |
| `reportes.php` | `GET`, `POST` | KPIs, registros de clientes, historial (`?accion=lista`), descarga (`?id=X`) y generación. | Solo Administrador |
| `calidad.php` | `GET`, `POST`, `PUT` | Registro de sugerencias/errores (cliente) y seguimiento de estados (admin). | Cliente / Admin |
| `manual.php` | `GET`, `PUT`, `DELETE` | Lectura/edición del manual en BD y descarga controlada de anexos (`?recurso=srs\|pac\|diagrama\|documentacion`). | Autenticado / Admin |
| `video.php` | `GET`, `POST`, `DELETE` | Metadatos/reproducción del tutorial y subida/eliminación de archivo MP4. | Autenticado / Admin |

---

## 5. Base de datos (`Database/schema.sql`)

La base de datos `barber_x` está consolidada en un **único archivo** `Database/schema.sql` (sin migraciones separadas), con motor `InnoDB` y **12 tablas reales** reflejadas en `Docs/modelo_entidad_relacion.svg`:

| Tabla | Propósito | Claves / columnas destacadas |
| --- | --- | --- |
| `cliente` | Perfiles y credenciales de clientes | `PK id_clte`, `email (UQ)`, `password_hash`, `session_version`, `fecha_registro` |
| `barbero` | Perfil profesional de cada barbero | `PK id_barbero`, `email (UQ)`, `especialidad`, `activo` |
| `cuenta_barbero` | Credenciales y autorización del barbero | `PK/FK id_barbero → barbero (CASCADE)`, `password_hash`, `autorizada_por_admin`, `session_version` |
| `recuperacion_codigo` | Códigos temporales con hash | `PK id_codigo`, `email_hash`, `tipo_usuario`, `id_usuario`, `codigo_hash`, `intentos`, `expira_en`, `usado_en`, `anulado_en` |
| `recuperacion_envio` | Control de tasa de envíos SMTP | `PK id_envio`, `email_hash`, `creado_en` |
| `servicio` | Catálogo comercial de servicios | `PK id_serv`, `nombre (UQ)`, `precio`, `duracion`, `activo` |
| `cita` | Reservas principales | `PK id_cita`, `FK id_clte`, `FK id_barbero`, `fecha_hora`, `estado`, `metodo_pago`, `precio`, `notas` |
| `cita_servicio` | Detalle servicio–cita y precio aplicado | `PK id_cs`, `FK id_cita`, `FK id_serv`, `cantidad`, `precio` |
| `manual_usuario` | Manual editable de la aplicación | `PK id_manual`, `titulo`, `contenido`, `actualizado_en` |
| `video_tutorial` | Metadatos y archivo del video MP4 | `PK id_video`, `titulo`, `descripcion`, `archivo`, `actualizado_en` |
| `reporte_generado` | Snapshot histórico de reportes | `PK id_reporte`, `generado_en`, `generado_por`, `total_citas`, `total_clientes`, `ingresos`, `datos_json` |
| `registro_calidad` | Errores automáticos y sugerencias | `PK id_registro`, `tipo`, `origen`, `titulo`, `detalle`, `severidad`, `estado`, `FK id_cliente (SET NULL)` |

---

## 6. Reglas operativas principales

- **Horario y bloques:** las citas se programan en bloques fijos de **60 minutos (1 hora)** entre las **7:00 AM** y las **8:00 PM** inclusive (la cita de las 8:00 PM finaliza a las 9:00 PM). Las duraciones del catálogo están alineadas (30, 35, 40, 45 y 60 min; *Corte + barba* ajustado a 60 min).
- **Anticolisión por barbero:** al crear o reprogramar, `CitaService` abre transacción, bloquea la fila del barbero (`FOR UPDATE`) y verifica que no exista traslape de 60 minutos en citas no canceladas (`HTTP 409` en conflicto). Dos barberos distintos sí pueden atender a la misma hora.
- **Finalización 100% automática:** `CitaRepository::completarCitasVencidas()` marca automáticamente como `Completada` toda cita en estado `Pendiente`/`Confirmada` cuya `fecha_hora + duración <= NOW()`. Las citas `Cancelada` nunca se sobrescriben. El panel de **Administrador** (Agenda de clientes en *Inicio*) y el de **Barbero** son de **solo lectura**, sin controles manuales para alterar estados.
- **Refresco automático:** las vistas visibles se actualizan silenciosamente cada **60 segundos** (`setInterval` en `common.js`), además del botón *Actualizar* y el gesto móvil *pull-to-refresh*.
- **Gestión del cliente:** el cliente puede reprogramar sus propias citas futuras en estado `Pendiente` y cancelarlas únicamente hasta **1 día antes** de la fecha programada (validado en frontend y backend).
- **Errores y sugerencias:** módulo independiente en la barra lateral izquierda de Administrador (`registro_calidad`) con tres estados oficiales: **`En revisión`**, **`En proceso`** y **`Descartado`**.
- **Autorización de barberos:** únicamente el administrador puede crear, autorizar o inactivar cuentas de barbero; un barbero inactivo o desautorizado pierde acceso inmediatamente.

---

## 7. Seguridad implementada

1. **Roles en servidor:** todos los endpoints protegidos verifican `$_SESSION['usuario']['rol']` y pertenencia de datos en el backend (`401` sin sesión, `403` sin permiso).
2. **Consultas parametrizadas:** 100% de acceso a datos mediante sentencias preparadas **PDO** en `Backend/Repositories/`.
3. **Contraseñas:** mínimo 8 caracteres validado en cliente y servidor; hash seguro con `password_hash(..., PASSWORD_DEFAULT)` (bcrypt) y migración automática si existiera algún registro heredado en texto plano.
4. **Sesión y CSRF:**
   - Sin tokens de sesión en `localStorage` ni `sessionStorage`.
   - Cookie `PHPSESSID` con `HttpOnly`, `SameSite=Lax`, `path=/`, `lifetime=28800` (**8 horas**) y `Secure` bajo HTTPS.
   - Verificación de expiración en servidor (`$_SESSION['expira_en']`) con destrucción de sesión y expiración de cookie al vencer.
   - Regeneración de ID (`session_regenerate_id(true)`) y rotación de `csrf_token` en cada login.
   - Cabecera `X-CSRF-Token` obligatoria en `POST`, `PUT` y `DELETE` autenticados (`hash_equals`).
   - Invalidación de otras sesiones abiertas al cambiar la contraseña mediante `session_version`.
5. **Control de fuerza bruta (`LoginRateLimiter.php`):** bloqueo temporal de **15 minutos** (`HTTP 429`) con dos contadores independientes: máximo **5 intentos fallidos por cuenta** y **15 por IP**. Mensaje genérico: `"Correo o contraseña incorrectos."`.
6. **Recuperación de contraseña (`RecuperacionService.php` + `SmtpMailer.php`):** código numérico de 6 dígitos con hash, vigencia de **10 minutos**, uso único, máximo **5 intentos fallidos**, anulación de códigos previos, límites de reenvío de **1 por minuto y 5 por hora** por correo (exista o no), respuesta neutra y pantalla 3 protegida en servidor.
7. **Secretos y archivos:** credenciales de BD, administrador y SMTP Brevo almacenadas únicamente en `.env` (excluido en `.gitignore`). Los anexos en `Docs/` se sirven solo por lista blanca en `manual.php` con cabecera `X-Content-Type-Options: nosniff`. El archivo `.htaccess` en la raíz deshabilita listado de directorios, bloquea acceso web directo a `.env*`, `Docs/`, `tests/`, `Backend/Config|Services|Repositories/` y añade cabeceras `X-Content-Type-Options`, `X-Frame-Options` y `Referrer-Policy`.
8. **Zona horaria explícita:** PHP (`date_default_timezone_set('America/Bogota')` vía `APP_TIMEZONE`) y MySQL (`SET time_zone = '-05:00'`) garantizan exactitud en autocompletado y plazos de cancelación.
9. **XSS:** el frontend escapa los textos dinámicos antes de insertarlos en el DOM (`escapeHtml`).

---

## 8. Diseño, experiencia de usuario y accesibilidad

- **Identidad visual:** fondo oscuro con acento **amarillo neón (`#FFE01B`)**, transiciones fluidas (`200ms ease-out`: botones levantan `2px`, tarjetas escalan `1.02` excepto `.manual-content` para no tapar el footer).
- **Layout:** barra lateral fija de `260px` para Administrador y Cliente, cabecera sticky que se reduce de `88px` a `64px` con `backdrop-filter` tras `80px` de scroll, y vista dedicada para Barbero.
- **Móvil y responsive:** menú hamburguesa a pantalla completa con animación escalonada *fade-up*, tablas apiladas en tarjetas, gesto **pull-to-refresh** con loader circular de tijeras animado (`overscroll-behavior-y: contain`) y botón de cierre de sesión reubicado.
- **Utilidades de UI:** paginación en la parte superior de las tablas (10 registros por página), notificaciones **toast** abajo a la derecha con ícono SVG, una sola línea, cierre automático a los **4 s** y animación *slide-in*, pantalla splash omitible al clic, botón *Agendar cita* oculto cuando ya se está en la pestaña de citas y footer con acceso directo a WhatsApp, Facebook, Instagram y ubicación.
- **Accesibilidad:** atributos `ARIA` en modales, alertas, pestañas y toasts, soporte de teclado (`Escape` cierra overlays) y respeto a `prefers-reduced-motion`.

---

## 9. Documentación en `Docs/`

- `Docs/Informe_tecnico.md`: este informe técnico del proyecto.
- `Docs/INFORME_ANALISIS.docx`: Informe de Análisis (`BX-AN-001`): diagnóstico, viabilidad, AS-IS/TO-BE, trade-offs, DOFA y hoja de ruta.
- `Docs/SRS_Barber_X.docx`: Especificación de Requisitos de Software v3.0 (60 HU, 40 RF, 30 RNF, 12 RN y matriz de trazabilidad).
- `Docs/PAC.docx`: Plan de Aseguramiento de Calidad v3.1 (estrategia, estándares, roles, RACI, riesgos y KPIs).
- `Docs/INSTRUMENTOS_CALIDAD.docx`: Instrumentos de Calidad v3.1 (checklists, 40 casos de prueba, regresión, defectos y ficha de KPIs).
- `Docs/modelo_entidad_relacion.svg`: diagrama vectorial ER actualizado con las **12 tablas** y claves foráneas.

Todos los documentos pueden consultarse o descargarse desde el módulo **Anexos** del panel de Administrador.

---

## 10. Despliegue local rápido (XAMPP)

1. Copiar el proyecto en `C:\xampp\htdocs\ST\Barber_X`.
2. Iniciar **Apache** y **MySQL** en el panel de XAMPP.
3. Importar el archivo único `Database/schema.sql` en phpMyAdmin (crea `barber_x` con las 12 tablas y datos base).
4. Copiar `.env.example` como `.env` y completar credenciales de MySQL, administrador (`ADMIN_USER`, `ADMIN_PASSWORD_HASH`) y SMTP Brevo (`SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM_EMAIL`).
5. Abrir `http://localhost/ST/Barber_X/` en el navegador.
