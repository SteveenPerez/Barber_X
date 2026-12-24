<!-- Guia para instalar, configurar y usar Barber X. POO: no aplica; este archivo es documentacion. -->
# Barber X

**Barber X** es un sistema web para gestionar una barbería: administración de clientes y barberos, catálogo de servicios, agenda de citas, reportes y atención de errores o sugerencias.

## Características

### Administración
- Inicio con indicadores y gráficos de actividad.
- Gestión de clientes y barberos.
- Creación, edición y desactivación de servicios.
- Consulta y administración de citas.
- Generación y descarga de reportes.
- Registro y seguimiento de errores y sugerencias.
- Gestión del manual de usuario y del video explicativo.
- Consulta de documentación técnica, esquema SQL, modelo entidad-relación y materiales de calidad.

### Clientes
- Registro e inicio de sesión.
- Consulta del catálogo de servicios.
- Reserva de citas por barbero, fecha y horario disponible.
- Reprogramación y cancelación de citas.
- Consulta del historial de reservas.
- Visualización del manual y del video explicativo.
- Envío de sugerencias o reportes de errores.

### Roles
- **Administrador:** administra el negocio y consulta la información general.
- **Cliente:** reserva y consulta sus citas.
- **Barbero:** consulta su actividad y las citas asignadas.

## Tecnologías

- PHP 8.1 o superior
- MySQL / MariaDB
- HTML5 y CSS3
- JavaScript
- PDO
- Composer
- XAMPP para desarrollo local

## Arquitectura

El proyecto está organizado siguiendo responsabilidades separadas:

```text
Barber_X/
├── index.html
├── Backend/
│   ├── Config/          # Configuración y carga de variables de entorno
│   ├── Controllers/     # Endpoints HTTP y respuestas JSON
│   ├── Repositories/    # Acceso a MySQL y consultas preparadas
│   └── Services/        # Reglas de negocio
├── Frontend/
│   ├── CSS/             # Estilos y diseño adaptable
│   ├── JS/              # Interacción y consumo de la API
│   ├── Images/          # Recursos gráficos
│   └── partials/        # Vistas parciales
├── Database/
│   └── schema.sql       # Creación de base de datos y estructura inicial
├── Docs/                # SRS, PAC, informe técnico y modelo ER
├── .env.example         # Ejemplo de configuración local
└── composer.json
```

## Requisitos previos

- Windows 10 u 11
- XAMPP con Apache y MySQL
- PHP 8.1 o superior
- Composer
- Navegador web actualizado

## Instalación en XAMPP

### 1. Ubicar el proyecto

Coloca el repositorio dentro de la carpeta `htdocs` de XAMPP:

```text
C:\xampp\htdocs\ST\Barber_X
```

Si usas Git:

```powershell
cd C:\xampp\htdocs\ST
git clone https://github.com/SteveenPerez/Barber_X.git
cd Barber_X
```

### 2. Configurar el entorno

Copia el archivo de ejemplo y reemplázalo por `.env`:

```powershell
Copy-Item .env.example .env
```

Configuración predeterminada para XAMPP:

```env
APP_ENV=local
DB_HOST=localhost
DB_PORT=3306
DB_NAME=barber_x
DB_USER=root
DB_PASS=
```

Modifica los valores de `.env` si tu instalación de MySQL utiliza credenciales distintas.

### 3. Crear la base de datos

Inicia **Apache** y **MySQL** desde el panel de XAMPP.

Luego abre:

```text
http://localhost/phpmyadmin
```

Selecciona la pestaña **Importar**, elige `Database/schema.sql` e inicia la importación.

El script crea la base `barber_x` y las tablas necesarias. También puede ejecutarse desde la consola:

```powershell
& "C:\xampp\mysql\bin\mysql.exe" -u root -e "source C:/xampp/htdocs/ST/Barber_X/Database/schema.sql"
```

### 4. Instalar dependencias de Composer

Desde la raíz del proyecto:

```powershell
composer install
```

Composer configura el cargado automático de las clases PHP declaradas en `composer.json`.

### 5. Ejecutar el sistema

Abre en el navegador:

```text
http://localhost/ST/Barber_X/
```

## Uso

1. Abre la aplicación desde el navegador.
2. Crea una cuenta de cliente o inicia sesión con una cuenta existente.
3. En el perfil de cliente podrás consultar servicios, agendar o reprogramar citas y enviar sugerencias.
4. Accede con una cuenta administrativa para consultar indicadores, gestionar usuarios, servicios y citas, generar reportes y revisar registros de calidad.

Las cuentas de demostración no están documentadas en este README. Los usuarios pueden consultarse o administrarse desde la base de datos y desde la interfaz disponible.

## Base de datos

El esquema principal incluye las siguientes tablas:

- `cliente`
- `barbero`
- `cuenta_barbero`
- `servicio`
- `cita`
- `cita_servicio`
- `manual_usuario`
- `video_tutorial`
- `reporte_generado`
- `registro_calidad`

Las relaciones se encuentran documentadas en `Database/schema.sql` y en el modelo entidad-relación dentro de `Docs/modelo_entidad_relacion.svg`.

## Documentación del proyecto

Los materiales técnicos y de calidad se encuentran en `Docs/`:

- `SRS_Barber_X.docx`: especificación de requisitos (v3.0).
- `INFORME_ANALISIS.docx`: informe de análisis (viabilidad, AS-IS/TO-BE, trade-offs, DOFA y hoja de ruta).
- `PAC.docx`: plan de aseguramiento de calidad (v3.1, independiente).
- `INSTRUMENTOS_CALIDAD.docx`: instrumentos operativos de calidad (v3.0: checklists, casos de prueba, formato de defectos y KPIs).
- `Informe_tecnico.md`: informe técnico actualizado de arquitectura, código, seguridad y despliegue.
- `modelo_entidad_relacion.svg`: diagrama actualizado de la base de datos (12 tablas).

También pueden consultarse desde el módulo **Anexos** del panel administrativo.

## Seguridad

- Las contraseñas se almacenan mediante hashes generados por PHP.
- Las consultas SQL sensibles utilizan sentencias preparadas con PDO.
- La configuración de base de datos se carga desde `.env`.
- Las sesiones PHP controlan la autenticación y los permisos por rol.
- Las solicitudes a controladores HTTP incluyen protección CSRF en las operaciones que la requieren.

No subas el archivo `.env` al repositorio ni publiques contraseñas reales.

## Pruebas automatizadas

Para verificar la sintaxis de todos los archivos PHP y ejecutar la suite de pruebas de servicios:

```powershell
composer test
```

O directamente con PowerShell:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File tests/run.ps1
```

## Solución de problemas

### Apache o MySQL no inicia
- Cierra programas que estén utilizando los puertos 80 o 3306.
- Ejecuta XAMPP como administrador.
- Cambia el puerto o detén los servicios de Windows que estén en conflicto.

### La página no se abre o no refleja cambios recientes
- Confirma que Apache esté iniciado.
- Verifica que el proyecto esté dentro de `C:\xampp\htdocs\ST\Barber_X`.
- Comprueba que la URL sea `http://localhost/ST/Barber_X/`.
- Presiona **`Ctrl + F5`** para recargar estilos y scripts sin caché vieja.

### Error de conexión a MySQL o zona horaria
- Confirma que MySQL esté iniciado.
- Verifica `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` y `APP_TIMEZONE=America/Bogota` en `.env` (copia desde `.env.example`).
- Importa `Database/schema.sql` en phpMyAdmin (contiene las 12 tablas y datos semilla limpios).

### Composer no reconoce las clases
Desde la raíz del proyecto ejecuta:

```powershell
composer dump-autoload
```
