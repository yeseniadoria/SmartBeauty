# SmartBeauty Core System

Sistema web de gestión de agenda y reservas para el salón de manicure **Lina Diosa Nails**.

Proyecto de título **TIP-INF-401 — Taller de Integración Profesional**, Ingeniería en Informática, Instituto Profesional San Sebastián.

Aplicación **monolítica modular** (PHP 8.2 · Laravel 11 · MySQL 8.0) que resuelve el agendamiento de servicios de uñas: reserva de turnos sin sobreventa, confirmación y cancelación con enlaces firmados por correo, lista de espera con reasignación automática, proyección de ciclos de retoque y tablero de rendimiento operativo.

---

## Funcionalidades

| RF | Módulo | Descripción | Rol principal |
|----|--------|-------------|---------------|
| RF-01 | Autenticación y RBAC | Login, registro público de clientas, recuperación de contraseña y control de acceso por rol (`ADMIN` / `PROFESIONAL` / `CLIENTE`). | Todos |
| RF-02 | Catálogo paramétrico | CRUD de servicios (precio, duración en múltiplos de 15 min) y de adicionales, con precio exacto por servicio. | ADMIN |
| RF-03 | Puestos y disponibilidad | Configuración de estaciones físicas y motor de reserva con bloqueo pesimista (sin sobreventa ni cruce de profesional). | ADMIN / CLIENTE |
| RF-04 | Cancelaciones | Clasificación automática en `CANCELADA_A_TIEMPO` o `CANCELACION_TARDIA` según umbral configurable (2 h). | CLIENTE / ADMIN |
| RF-05 | Lista de espera | Oferta automática de cupos liberados con ventana de 15 min y reasignación al siguiente de la cola. | CLIENTE / ADMIN |
| RF-06 | Ciclos de retoque | Proyección del retorno de la clienta según técnica y emisión de recordatorios. | Automático |
| RF-07 | Notificaciones | Correos transaccionales (confirmación, recordatorio, retoque, oferta, restablecimiento) con enlaces firmados y reintentos. | Automático |
| RF-08 | Bitácora de incidentes | Registro inmutable y auditable de eventos operacionales, con filtros. | ADMIN |
| RF-09 | Tablero de rendimiento | Ocupación efectiva, tasa de inasistencia e ingresos recuperados por lista de espera. | ADMIN |

Detalle funcional completo, reglas de negocio y criterios de aceptación: ver [docs/arquitectura.md](docs/arquitectura.md) y el backlog en [docs/backlog.md](docs/backlog.md).

---

## Stack

| Capa | Tecnología |
|------|-----------|
| Lenguaje | PHP 8.2 |
| Framework | Laravel 11 (MVC estricto: Controllers → Services → Models) |
| Base de datos | MySQL 8.0 |
| Presentación | Blade + Tailwind CSS + JavaScript (mobile-first) |
| Cola de trabajos | Laravel Queue (`database`) |
| Correo | SMTP (Mailpit en local) |
| Pruebas | PHPUnit 11 + pcov |
| Entorno | Docker Compose (`app`, `scheduler`, `queue`, `db`, `mailpit`) |

---

## Requisitos

- **Docker Desktop** con Docker Compose v2.
- **Node.js 18+ y npm** — se ejecutan en el **host**, no dentro del contenedor PHP.
- **Git**.

---

## Instalación y ejecución

### 1. Clonar el repositorio

```bash
git clone https://github.com/yeseniadoria/SmartBeauty.git
cd SmartBeauty
```

### 2. Crear el archivo de entorno

```bash
cp src/.env.example src/.env
```

> El `.env.example` trae los valores por defecto de Laravel (SQLite/UTC). Reemplázalos por los del bloque siguiente para que coincidan con los servicios de `docker-compose.yml`:

```dotenv
APP_NAME=SmartBeauty
APP_ENV=local
APP_KEY=                 # se genera en el paso 4 con key:generate
APP_DEBUG=true
APP_TIMEZONE=America/Santiago
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=smartbeauty
DB_USERNAME=smartbeauty
DB_PASSWORD=secret

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_FROM_ADDRESS="no-reply@linadiosanails.cl"
```

> Los **parámetros de negocio** no se configuran por `.env`: se almacenan en la tabla `configuraciones` (los carga `ConfiguracionSeeder`) y se administran desde la pantalla **Configuración** del rol ADMIN.

| Parámetro | Valor por defecto | Controla |
|-----------|-------------------|----------|
| `BUSINESS_NAME` | `Lina Diosa Nails` | Nombre comercial mostrado en la interfaz, los títulos de pestaña y los correos |
| `BUSINESS_LOGO_PATH` | *(vacío)* | Ruta del logo dentro del disco `public`; se llena al subir la imagen (no se edita a mano) |
| `SLOT_GRANULARITY_MIN` | 15 | Granularidad de los bloques de agenda (minutos) |
| `WAITLIST_OFFER_MINUTES` | 15 | Vigencia de la oferta de un cupo liberado |
| `WAITLIST_MIN_LEAD_MINUTES` | 30 | Antelación mínima para ofertar un cupo |
| `WAITLIST_ALLOW_REOFFER` | true | Reoferta al siguiente de la cola si la oferta expira |
| `CANCELLATION_LATE_THRESHOLD_HOURS` | 2 | Horas de antelación que separan cancelación a tiempo de tardía |
| `RETOUCH_ALERT_HORIZON_DAYS` | 3 | Días de antelación del aviso de retoque |
| `BUSINESS_DAYS_PER_WEEK` | 7 | Días de atención semanales (7 = sin festivos fijos) |

> **Identidad del negocio**: el nombre comercial (`BUSINESS_NAME`) y el logo (`BUSINESS_LOGO_PATH`) se administran desde la misma pantalla **Configuración**, en la sección de identidad. El logo se sube como archivo (PNG, JPG o WEBP, máx. 2 MB) y se guarda en el disco `public` (carpeta `branding/`); el sistema borra el anterior al reemplazarlo. Se renderiza con el componente `x-brand-logo` en las pantallas de acceso (login, registro y recuperación) y en el encabezado del panel; en los correos el logo se inserta con `Configuracion::logoUrl()` y el nombre aparece en asunto y cuerpo. Requiere `php artisan storage:link` (ver [despliegue](docs/despliegue.md)).

### 3. Construir la imagen y levantar los servicios

```bash
docker compose build          # construye smartbeauty_php:latest (PHP 8.2 + Apache + pcov)
docker compose up -d          # app, scheduler, queue, db y mailpit
```

### 4. Instalar dependencias, generar la clave y poblar la base de datos

```bash
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed     # crea el esquema y carga catálogo, usuarios y horarios
```

> `--seed` ejecuta `DatabaseSeeder` (catálogo, usuarios y horarios base). Para poblar las pantallas con datos operativos de demostración (citas, retoques, lista de espera, incidentes), ejecuta además:
>
> ```bash
> docker compose exec app php artisan db:seed --class=DatosDemoSeeder
> ```

### 5. Compilar los assets del frontend (en el host)

```bash
cd src
npm install
npm run build
cd ..
```

> `npm` no está disponible dentro del contenedor `app`; la compilación de Tailwind/Vite se ejecuta en el host.

### Servicios disponibles

| Servicio | URL / Puerto |
|----------|--------------|
| Aplicación web | http://localhost:8000 |
| Bandeja de correo (Mailpit) | http://localhost:8025 |
| MySQL | `localhost:3307` (usuario `smartbeauty`, base `smartbeauty`) |

Para detener y eliminar el entorno (incluidos los datos):

```bash
docker compose down           # conserva los datos
docker compose down -v        # elimina también el volumen de MySQL
```

---

## Credenciales de demostración

| Rol | Correo | Contraseña |
|-----|--------|------------|
| ADMIN | `admin@linadiosanails.cl` | `Admin123!` |
| PROFESIONAL | `camila@linadiosanails.cl` | `Demo1234!` |
| PROFESIONAL | `daniela@linadiosanails.cl` | `Demo1234!` |
| CLIENTE | `cliente1@demo.cl` | `Demo1234!` |
| CLIENTE | `cliente2@demo.cl` | `Demo1234!` |

---

## Pruebas

La suite se ejecuta dentro del contenedor y usa **SQLite en memoria**, por lo que no toca la base de datos de desarrollo.

```bash
docker compose exec app php artisan test              # 219 pruebas / 616 aserciones
docker compose exec app php artisan test --coverage   # reporte de cobertura por archivo
```

Cobertura de referencia del cierre: **80,7%** del código de `app/`, con el motor de agenda (`AgendaService`) sobre el 98%.

---

## Tareas programadas y colas

El contenedor `scheduler` ejecuta `php artisan schedule:work` (cada 60 s) y el contenedor `queue` procesa los correos con reintentos.

| Comando | Frecuencia | Función |
|---------|-----------|---------|
| `waitlist:expire-offers` | Cada minuto | Expira ofertas vencidas y reasigna al siguiente de la cola |
| `retouch:scan-daily` | Diario 07:00 | Proyecta ciclos de retoque y encola los recordatorios |
| `citas:send-reminders` | Diario 08:00 | Recordatorio por correo 24 h antes de la cita |
| `queue:work database` | Continuo | Procesa la cola de correos con reintentos |

Ejecución manual de un comando puntual:

```bash
docker compose exec app php artisan retouch:scan-daily
```

---

## Estructura del repositorio

```
SmartBeauty/
├── docker-compose.yml        # servicios: app, scheduler, queue, db, mailpit
├── docker/php/Dockerfile     # imagen PHP 8.2 + Apache + pcov
├── docs/                     # arquitectura, backlog, plan de pruebas y entregables
├── MER_SmartBeauty.mmd/.svg/.png  # modelo entidad-relación
├── src/                      # aplicación Laravel
│   ├── app/
│   │   ├── Http/Controllers  # Admin, Agenda, Auth, Perfil, Panel
│   │   ├── Services/         # lógica de negocio (17 servicios de dominio)
│   │   ├── Models/           # 17 entidades
│   │   ├── Jobs/  Mail/      # correo transaccional
│   │   └── Console/Commands  # tareas programadas
│   ├── database/migrations   # esquema (3FN)
│   ├── database/seeders      # datos de demostración
│   ├── resources/views       # Blade + Tailwind
│   ├── routes/web.php        # rutas y RBAC
│   └── tests/                # 28 archivos de prueba (Unit + Feature)
└── README.md
```

---

## Documentación

- [docs/arquitectura.md](docs/arquitectura.md) — diagramas C4 (nivel 1 y 2), topología Docker, decisiones técnicas justificadas y cambios respecto a la EA1.
- [docs/despliegue.md](docs/despliegue.md) — equivalencia Docker ↔ cPanel, secuencia de despliegue en producción, tareas cron y riesgos.
- [docs/backlog.md](docs/backlog.md) — sprints, backlog de historias de usuario, tablero de estado y trazabilidad RF ↔ HU ↔ commits.
- [docs/plan-de-pruebas.md](docs/plan-de-pruebas.md) — plan de pruebas: 46 casos (CP-01 a CP-46), flujos E2E, trazabilidad RF y registro de ejecución con la evidencia de cobertura (`docs/evidencias-coverage/`).
- `MER_SmartBeauty.mmd` / `MER_SmartBeauty.svg` / `MER_SmartBeauty.png` — modelo entidad-relación (17 tablas, normalización 3FN).
