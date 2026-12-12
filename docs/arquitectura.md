# Arquitectura — SmartBeauty Core System

Documento de arquitectura final del sistema. Complementa el [README](../README.md) y el modelo de datos (`MER_SmartBeauty.mmd` / `MER_SmartBeauty.svg`).

***

## 1. Nivel 1 — Diagrama de contexto (C4)

```mermaid
flowchart LR
    admin["Administradora<br/>(ADMIN)"]
    prof["Profesional<br/>(PROFESIONAL)"]
    cli["Clienta<br/>(CLIENTE)"]

    sys["SmartBeauty Core System<br/>Aplicación web monolítica modular<br/>PHP 8 · Laravel 11 · MySQL 8.0"]

    smtp["SMTP<br/>Mailpit (local) / cPanel (producción)"]
    sched["Scheduler<br/>schedule:work — cada 60 s"]

    admin -->|HTTPS| sys
    prof -->|HTTPS| sys
    cli -->|HTTPS| sys
    sys -->|SMTP/TLS| smtp
    sched -->|CLI| sys
```

**Interacciones de contexto**

| Origen         | Destino | Propósito                                                                   | Protocolo |
| -------------- | ------- | --------------------------------------------------------------------------- | --------- |
| Administradora | Sistema | Configurar catálogo, puestos y parámetros; consultar métricas y bitácora.   | HTTPS     |
| Profesional    | Sistema | Consultar su agenda; registrar el estado de atención.                       | HTTPS     |
| Clienta        | Sistema | Reservar, confirmar, cancelar y unirse a la lista de espera.                | HTTPS     |
| Sistema        | SMTP    | Despachar correos transaccionales (Mailpit en local, cPanel en producción). | SMTP/TLS  |
| Scheduler      | Sistema | Disparar tareas programadas cada 60 s (`schedule:work`).                    | CLI       |

***

## 2. Nivel 2 — Diagrama de contenedores lógicos (C4)

```mermaid
flowchart TB
    subgraph SYS["SmartBeauty Core System (una unidad de despliegue)"]
        direction LR
        P["[3] Presentación<br/>Blade + Tailwind + JS<br/>mobile-first"]
        A["[2] Capa de aplicación<br/>Routes → Middleware RBAC<br/>Controllers → Services → Models<br/>Jobs / Queue (database)"]
        D["[1] Persistencia<br/>MySQL 8.0<br/>esquema relacional 3FN"]
        P --> A --> D
    end
    SCH["[4] Programador de tareas<br/>php artisan schedule:work"]
    WRK["[5] Worker de cola<br/>php artisan queue:work database"]
    SCH --> A
    WRK --> A
```

| # | Contenedor         | Tecnología                                  | Responsabilidad                                                                                      |
| - | ------------------ | ------------------------------------------- | ---------------------------------------------------------------------------------------------------- |
| 1 | Persistencia       | MySQL 8.0                                   | Entidades relacionales: puestos, clientas, profesionales, citas, lista de espera, incidentes.        |
| 2 | Capa de aplicación | PHP 8 + Laravel (MVC estricto)              | Rutas, autenticación RBAC, motor de agenda, temporizador de lista de espera, orquestación de tareas. |
| 3 | Presentación       | Blade + Tailwind CSS + JavaScript           | Vistas web responsivas servidas por el mismo motor monolítico.                                       |
| 4 | Programador        | `schedule:work` (local) / Cron (producción) | Expiración de ofertas, recordatorios de cita y ciclos de retoque.                                    |
| 5 | Cola de trabajos   | Laravel Queue (`database`)                  | Despacho asíncrono de correos con reintentos y registro en `correo_log`.                             |

### Topología Docker Compose (runtime del prototipo)

| Servicio    | Imagen                   | Función                                                       |
| ----------- | ------------------------ | ------------------------------------------------------------- |
| `app`       | `smartbeauty_php:latest` | Apache + Laravel; sirve la aplicación web (puerto 8000).      |
| `scheduler` | `smartbeauty_php:latest` | `php artisan schedule:work` (dispara las tareas cada minuto). |
| `queue`     | `smartbeauty_php:latest` | `php artisan queue:work database` (correos con reintentos).   |
| `db`        | `mysql:8.0`              | Base de datos (puerto host 3307).                             |
| `mailpit`   | `axllent/mailpit`        | SMTP de captura con bandeja web (puerto 8025).                |

Los tres servicios PHP comparten una única imagen construida desde `docker/php/Dockerfile`, lo que garantiza versiones idénticas del runtime.

***

## 3. Decisiones técnicas y justificación

- **Monolito modular sobre hosting cPanel**: se aplica el principio **KISS** según la escala operativa (pyme). Una única unidad de despliegue resuelve el dominio `.cl`, SSL y correo corporativo con costo fijo anual, sin tarifas variables.
- **MVC estricto con separación de capas** (Controllers → Services → Models) para desacoplar la lógica de negocio de la persistencia (**SOLID**: responsabilidad única e inversión de dependencias).
- **Portabilidad de despliegue**: **Docker Compose es el runtime canónico del prototipo**; el mismo código es portable a cPanel en producción y la diferencia se aísla en el archivo `.env`.
- **Bloqueo pesimista** (`SELECT ... FOR UPDATE`) dentro de transacciones ACID para impedir la sobreventa del último puesto (mitigación del riesgo RT-01).
- **Correo asíncrono con reintentos**: la reserva nunca se revierte por una falla de SMTP; el evento se registra como incidente `FALLA_CORREO`.
- **Precio congelado**: el precio del servicio y de cada adicional se copia a la cita al confirmarla, de modo que los cambios de catálogo no alteran citas ya creadas.

***

## 4. Cambios respecto a la EA1

La arquitectura base (monolito modular, MVC, C4 niveles 1–2) se mantiene respecto a la EA1. Los ajustes de detalle surgidos durante el desarrollo, con su motivo e impacto:

| Cambio                                                                                                                | Motivo                                                                        | Impacto                                                                                                            |
| --------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------ |
| Runtime del prototipo en Docker Compose (`app` + `queue` + `db` + `mailpit` + `scheduler`) en lugar de hosting cPanel | No se dispone de acceso a cPanel en la etapa de prototipo                     | Misma base de código; solo cambia `.env`. El correo se captura en Mailpit y las tareas corren con `schedule:work`. |
| Congelar el precio al momento de la oferta (`ofertas_espera.precio_ofertado_clp`)                                     | Los ingresos recuperados deben valorizarse con el precio vigente al ofertar   | Nueva columna consumida por la métrica RF-09.                                                                      |
| Atención 7 días a la semana                                                                                           | El salón atiende todos los días                                               | `horarios_laborales` admite los 7 días; el horizonte de retoque se calcula sobre el calendario configurable.       |
| Excepciones de calendario (`excepciones_calendario`)                                                                  | Feriados, cierres y aperturas especiales                                      | Nueva tabla; el motor de disponibilidad las respeta.                                                               |
| Antelación mínima para ofertar cupos (`WAITLIST_MIN_LEAD_MINUTES=30`)                                                 | Evitar ofertas de cupos que la clienta no alcanza a tomar                     | Nueva regla en el motor de lista de espera.                                                                        |
| Nivel de diseño modelado como *add-on* (`adicionales` + `adicionales_servicio`)                                       | La lista del local cobra el diseño como recargo sobre la técnica              | Precio exacto por servicio mediante tabla pivote.                                                                  |
| Catálogo real del local                                                                                               | Adoptar la lista de precios de referencia                                     | Reemplaza el catálogo semilla.                                                                                     |
| Puesto físico fijo por profesional (`profesionales.puesto_id`)                                                        | Reflejar la operación real del salón (cada especialista usa su propio puesto) | La reserva asigna el puesto de la profesional en lugar de buscar uno libre.                                        |
| Identidad del negocio configurable (`configuraciones`: `BUSINESS_NAME` y `BUSINESS_LOGO_PATH`)                        | El local necesita cambiar su nombre y logo sin tocar código                   | El nombre aparece en la interfaz, los títulos de pestaña y los correos; el logo se renderiza con el componente `brand-logo` y se sirve desde el disco `public` (requiere `storage:link`). |

***

## 5. Seguridad y privacidad

- **RBAC** por middleware `auth` + `role:...` y Policy por recurso (bitácora append-only).
- **Hashing** de contraseñas con bcrypt (costo 12).
- **Cifrado en reposo** del teléfono de la clienta (cast `encrypted`) y **enmascaramiento** en presentación para roles distintos de ADMIN.
- **Enlaces firmados** (`signedRoute`) con expiración para acciones de un clic desde el correo.
- **CSRF** en todos los formularios POST y **rate limiting** en login y endpoints públicos firmados.
- **Bitácora inmutable**: sin endpoints de escritura o edición desde la interfaz.
