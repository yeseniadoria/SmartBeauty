# Despliegue en producción (cPanel)

Documento que explica cómo el sistema construido y validado en Docker pasa a funcionar en el hosting cPanel. Complementa el [README](../README.md) y el documento de [arquitectura](arquitectura.md).

***

## 1. Principio

Docker **no es parte de la aplicación**, es el entorno donde se construyó y validó el prototipo. La aplicación es un monolito Laravel estándar: necesita PHP, un servidor web y MySQL. Docker entrega esas tres piezas de forma reproducible en el equipo de desarrollo; cPanel las entrega ya instaladas en el servidor.

En consecuencia:

- **Se despliega la carpeta `src/` completa**, sin modificar una línea de código.
- Lo específico del entorno se resuelve por **variables de `.env`** (Laravel lee `env()` únicamente dentro de `config/`, por lo que es seguro cachear la configuración).
- Los **parámetros de negocio** (nombre y logo del negocio, ventana de oferta, umbral de cancelación tardía, horizonte de retoque, granularidad del slot y días de atención) no van en `.env`: viven en la tabla `configuraciones` y se administran desde la pantalla **Configuración**.

## 2. Equivalencia de componentes

| En Docker (prototipo)                                                                                    | En cPanel (producción)                                                            |
| -------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------- |
| Servicio `app` = `php:8.2-apache`                                                                        | PHP 8.2 activado desde **MultiPHP Manager** + el Apache del hosting               |
| Extensiones del `docker/php/Dockerfile`: `pdo_mysql`, `mbstring`, `gd`, `zip`, `bcmath`, `exif`, `pcntl` | Se activan en **Select PHP Version → Extensions** (cPanel ya las trae compiladas) |
| `APACHE_DOCUMENT_ROOT` hacia `public/`                                                                   | **DocumentRoot** del (sub)dominio apuntando a `.../src/public`                    |
| Servicio `db` = `mysql:8.0`                                                                              | **MySQL Databases**: base y usuario creados en cPanel, host `localhost`           |
| Servicio `queue` = `queue:work database`                                                                 | **Cron cada minuto** con `queue:work --stop-when-empty`                           |
| Servicio `scheduler` = `schedule:work`                                                                   | **Cron cada minuto** con `schedule:run`                                           |
| Servicio `mailpit` (SMTP 1025)                                                                           | Cuenta de correo del dominio (`mail.linadiosanails.cl`, SMTP 587)                 |
| `npm run build` en el equipo de desarrollo                                                               | Los assets se compilan **antes de subir**, ya generados en `public/build`         |
| `pcov`                                                                                                   | No aplica: es exclusivo de los reportes de cobertura                              |

## 3. Artefactos que no se despliegan

`docker-compose.yml`, la carpeta `docker/` y el servicio `mailpit` son herramientas de desarrollo. cPanel en hosting compartido **no ejecuta Docker**; solo un servidor con acceso root podría hacerlo, y no es el escenario previsto.

Sí se desplazan sin cambios: `app/`, `routes/`, `resources/views/`, `database/migrations/`, `public/` (incluido su `.htaccess`) y `bootstrap/app.php`.

## 4. Variables de entorno en producción

Se reemplaza el `.env` de desarrollo por uno de producción. Los únicos valores que cambian respecto del entorno local:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://linadiosanails.cl
APP_TIMEZONE=America/Santiago

DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=cuenta_smartbeauty
DB_USERNAME=cuenta_smartbeauty
DB_PASSWORD=…

MAIL_MAILER=smtp
MAIL_HOST=mail.linadiosanails.cl
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=no-reply@linadiosanails.cl
MAIL_PASSWORD=…
MAIL_FROM_ADDRESS="no-reply@linadiosanails.cl"

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_SECURE_COOKIE=true
```

## 5. Secuencia de despliegue

1. **Preparar el paquete local**: ejecutar `npm run build` y `composer install --no-dev --optimize-autoloader`.
2. **Subir `src/` fuera de `public_html`** (por ejemplo `/home/cuenta/smartbeauty`) por Git o File Manager, y apuntar el **DocumentRoot** del dominio o subdominio a esa carpeta `/public`.
3. **Crear la base de datos y el usuario** en cPanel (MySQL Databases) y cargar el `.env` de producción.
4. **Generar la clave y crear el esquema**:
   ```bash
   php artisan key:generate
   php artisan migrate --force
   ```
5. **Cargar los parámetros del sistema** (la siembra completa `--seed` agrega datos de demostración y solo corresponde a un entorno de prueba):
   ```bash
   php artisan db:seed --class=ConfiguracionSeeder
   ```
6. **Permisos de escritura** para `storage/` y `bootstrap/cache/`.
7. **Enlace de almacenamiento público** (necesario para servir el logo del negocio subido desde la pantalla **Configuración**):
   ```bash
   php artisan storage:link
   ```
8. **Optimizar** para producción:
   ```bash
   php artisan optimize        # config, rutas y vistas en caché
   ```
9. **Activar HTTPS** con AutoSSL y verificar que `APP_URL` use `https`.

## 6. Tareas programadas (cron)

cPanel no mantiene procesos residentes, por lo que las dos piezas que en Docker eran contenedores se reemplazan por dos líneas de cron:

```cron
* * * * * cd /home/cuenta/smartbeauty && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
* * * * * cd /home/cuenta/smartbeauty && /usr/local/bin/php artisan queue:work --stop-when-empty --max-time=55 --tries=3 >> /dev/null 2>&1
```

- El **scheduler** dispara las tareas declaradas en `routes/console.php` (expiración de ofertas de la lista de espera, proyección de retoques y recordatorios de cita).
- El **worker de cola** se ejecuta por lotes (`--stop-when-empty`) y se detiene solo antes de que el hosting corte el proceso (`--max-time=55`).
- La ruta del binario PHP depende del hosting: conviene confirmarla en MultiPHP Manager (por ejemplo `/opt/cpanel/ea-php82/root/usr/bin/php`).

## 7. Riesgos y mitigaciones

| Riesgo                                                                                                            | Mitigación                                                                                                                                    |
| ----------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| **DocumentRoot mal configurado**: si el dominio sirve la raíz del proyecto, el `.env` quedaría accesible por URL. | Apuntar el DocumentRoot a `public/`. Si el hosting obliga `public_html`, mover el contenido de `public/` y corregir las rutas en `index.php`. |
| **Extensiones PHP ausentes** (`gd`, `zip`, `bcmath`, `pdo_mysql`).                                                | Activarlas desde Select PHP Version antes de la primera petición.                                                                             |
| **Colas sin daemon**: cPanel no mantiene `queue:work` vivo.                                                       | Ejecución por cron con `--stop-when-empty`. Plan de último recurso: `QUEUE_CONNECTION=sync`, asumiendo el costo de latencia en la petición.   |
| **Límite de correos por hora** del hosting y entregabilidad.                                                      | Envío asíncrono con reintentos, registro en `correo_log`, incidente `FALLA_CORREO` y SPF/DKIM del dominio configurados.                       |
| **Assets no compilados** en el servidor (sin Node).                                                               | Compilar `public/build` antes de subir.                                                                                                       |
| **Procesos largos** cortados por el hosting.                                                                      | `--max-time` en el worker y tareas de scheduler de ejecución breve.                                                                           |

## 8. Verificación posterior al despliegue

1. `php artisan about` responde sin errores.
2. El sitio carga por HTTPS y el login de ADMIN funciona.
3. Se envía un correo de prueba (recuperación de contraseña) y llega efectivamente.
4. `php artisan schedule:list` muestra las tareas programadas; `correo_log` registra los envíos del cron.
5. La bitácora de incidentes no registra `FALLA_CORREO` ni errores de disponibilidad.

<br />
