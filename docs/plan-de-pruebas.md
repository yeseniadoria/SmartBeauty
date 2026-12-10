# Plan de pruebas — SmartBeauty Core System

Documento de estrategia y casos de prueba del proyecto. Registra los niveles de prueba, el entorno, los casos formales y el resultado de la última ejecución.

***

## 1. Objetivo

Verificar que el sistema implementa los requisitos funcionales definidos en la EA1, que las reglas de negocio se cumplen, que la lógica de dominio está respaldada por pruebas automatizadas con cobertura suficiente y que los flujos principales fueron validados con la usuaria final.

## 2. Alcance

**En alcance**

- Los 9 requisitos funcionales (RF-01 a RF-09) y sus reglas de negocio (RN).
- El control de acceso por rol (`ADMIN`, `PROFESIONAL`, `CLIENTE`).
- La lógica de dominio: motor de disponibilidad, lista de espera, cancelaciones, ciclos de retoque y catálogo.
- Validación de datos de entrada en todos los formularios.

**Fuera de alcance**

- Pruebas de carga y latencia (RNF-01). Quedan como trabajo futuro del sprint 5.
- Pruebas de seguridad ofensiva (pentesting).
- Compatibilidad exhaustiva entre navegadores y dispositivos.

## 3. Niveles de prueba

| Nivel                 | Objetivo                                                                                       | Herramienta             | Ubicación                                                         |
| --------------------- | ---------------------------------------------------------------------------------------------- | ----------------------- | ----------------------------------------------------------------- |
| Unitario de dominio   | Verificar reglas de negocio aisladas: motor de agenda, lista de espera, retoque y catálogo.    | PHPUnit 11              | `tests/Feature/AgendaServiceTest.php`, `AdicionalServiceTest.php` |
| Integración (feature) | Verificar el camino HTTP completo: ruta, middleware RBAC, validación, servicio y persistencia. | Pruebas HTTP de Laravel | `tests/Feature/*AdminTest.php`                                    |
| Aceptación (UAT)      | Validar los flujos reales del salón con la usuaria final.                                      | Guion de sesión y acta  | Este documento, sección 7                                         |

## 4. Entorno y herramientas

- **Base de datos de pruebas**: SQLite en memoria, forzada en `Tests\TestCase::createApplication`. Las pruebas no tocan la base MySQL de desarrollo.
- **Aislamiento**: cada prueba usa el trait `RefreshDatabase`, por lo que parte siempre de un esquema limpio.
- **Determinismo temporal**: las pruebas que dependen de la hora fijan el reloj con `Carbon::setTestNow()`.
- **Cobertura**: medidor `pcov`, sin depurador asociado.

```bash
docker compose exec app php artisan test                 # ejecución completa
docker compose exec app php artisan test --coverage      # reporte por archivo
```

## 5. Casos de prueba automatizados

La columna **Prueba automatizada** indica el archivo de la suite que implementa el caso; el detalle de cada método está en el propio código de prueba.

### RF-01 — Autenticación y control de acceso

| ID    | Caso                                                      | Resultado esperado                                        | Prueba automatizada                 |
| ----- | --------------------------------------------------------- | --------------------------------------------------------- | ----------------------------------- |
| CP-01 | Registro público de una clienta con datos válidos         | Se crea el usuario con rol `CLIENTE` y queda autenticado  | `RegistroClienteTest`               |
| CP-02 | Registro con correo ya existente                          | Error de validación sobre el correo                       | `RegistroClienteTest`               |
| CP-03 | Recuperación de contraseña con enlace firmado             | El enlace permite definir una nueva contraseña            | `RecuperarContrasenaTest`           |
| CP-04 | Cambio de contraseña estando autenticada                  | La contraseña se actualiza y exige la clave actual        | `CambiarContrasenaTest`             |
| CP-05 | Gestión de usuarios y especialistas por la administradora | Alta, edición y deshabilitación sin exponer la contraseña | `UsuarioAdminTest`                  |
| CP-06 | Acceso de un rol sin permiso a un módulo administrativo   | Respuesta 403                                             | *(verificado en cada `*AdminTest`)* |

### RF-02 — Catálogo paramétrico

| ID    | Caso                                                        | Resultado esperado                                                       | Prueba automatizada    |
| ----- | ----------------------------------------------------------- | ------------------------------------------------------------------------ | ---------------------- |
| CP-07 | Alta de un servicio con precio, duración y ciclo de retoque | El servicio queda registrado con esos valores                            | `ServicioAdminTest`    |
| CP-08 | Duración que no es múltiplo de 15 minutos (RN-03)           | Error de validación sobre `duracion_min`; no se persiste                 | `ServicioAdminTest`    |
| CP-09 | Tipo de técnica fuera del conjunto permitido                | Error de validación sobre `tipo_tecnica`                                 | `ServicioAdminTest`    |
| CP-10 | Edición y deshabilitación de un servicio                    | Se actualizan los valores y el servicio deja de ofrecerse sin eliminarse | `ServicioAdminTest`    |
| CP-11 | Alta de un adicional con tipo válido                        | El adicional queda registrado                                            | `AdicionalAdminTest`   |
| CP-12 | Precio de un adicional negativo                             | Error de validación; no se crea el registro de precio                    | `AdicionalAdminTest`   |
| CP-13 | Precio y duración del adicional por servicio                | Se guarda una fila por servicio con precio y duración                    | `AdicionalServiceTest` |
| CP-14 | Actualización posterior solo del precio                     | El precio cambia y la duración existente se conserva                     | `AdicionalServiceTest` |
| CP-15 | Re-sincronización del mismo servicio                        | No se duplica la fila de precio                                          | `AdicionalServiceTest` |
| CP-16 | Código de puesto repetido                                   | Error de validación sobre `codigo`                                       | `PuestoAdminTest`      |
| CP-17 | Edición de un puesto conservando su propio código           | Se actualiza sin error de unicidad                                       | `PuestoAdminTest`      |

### RF-03 — Puestos, disponibilidad y reserva

| ID    | Caso                                         | Resultado esperado                                                       | Prueba automatizada            |
| ----- | -------------------------------------------- | ------------------------------------------------------------------------ | ------------------------------ |
| CP-18 | Granularidad del slot desde la configuración | El motor usa el valor configurado y nunca baja de 5 minutos              | `AgendaServiceTest`            |
| CP-19 | Capacidad efectiva de atención               | Solo cuenta profesionales activos con puesto asignado                    | `AgendaServiceTest`            |
| CP-20 | Cotización de un servicio con adicionales    | El total suma los adicionales activos vinculados al servicio             | `AgendaServiceTest`            |
| CP-21 | Reserva en un horario ya ocupado             | Se rechaza: no hay sobreventa ni cruce de profesional                    | `AgendaServiceTest`            |
| CP-22 | Confirmación de una cita pendiente           | La cita pasa a `CONFIRMADA`                                              | `ConfirmacionCitaTest`         |
| CP-23 | Registro de la atención y del no-show        | La cita pasa a `EN_ATENCION` o `NO_SHOW` según corresponda               | `AtencionTest`                 |
| CP-24 | Bloques horarios por profesional (RN-22)     | Alta, edición y eliminación con hora de término posterior a la de inicio | `HorarioLaboralAdminTest`      |
| CP-25 | Excepciones de calendario                    | El motor respeta feriados y aperturas especiales                         | `ExcepcionCalendarioAdminTest` |

### RF-04 — Cancelaciones

| ID    | Caso                                              | Resultado esperado                                             | Prueba automatizada |
| ----- | ------------------------------------------------- | -------------------------------------------------------------- | ------------------- |
| CP-26 | Cancelación con antelación mayor al umbral        | Estado `CANCELADA_A_TIEMPO` y liberación del cupo              | `CancelarCitaTest`  |
| CP-27 | Cancelación dentro del umbral (RN-11)             | Estado `CANCELACION_TARDIA` y registro del incidente           | `CancelarCitaTest`  |
| CP-28 | Cancelación de una cita cuya hora ya pasó         | Se rechaza                                                     | `CancelarCitaTest`  |
| CP-29 | Cancelación administrativa de una cita programada | Se cancela en cualquier estado, siempre que la hora sea futura | `AgendaAdminTest`   |
| CP-30 | Cancelación administrativa de una cita vencida    | Se rechaza con mensaje de error                                | `AgendaAdminTest`   |

### RF-05 — Lista de espera

| ID    | Caso                                        | Resultado esperado                                                | Prueba automatizada    |
| ----- | ------------------------------------------- | ----------------------------------------------------------------- | ---------------------- |
| CP-31 | Inscripción en la lista de espera           | La solicitud queda en cola con su posición                        | `ListaEsperaTest`      |
| CP-32 | Oferta automática de un cupo liberado       | Se genera la oferta con vencimiento de 15 minutos                 | `ListaEsperaTest`      |
| CP-33 | Oferta vencida                              | Se expira y se reoferta al siguiente de la cola                   | `ListaEsperaAdminTest` |
| CP-34 | Antelación mínima del cupo ofertado (RN-23) | No se ofertan cupos que distan menos de la antelación configurada | `ListaEsperaTest`      |

### RF-06 — Ciclos de retoque

| ID    | Caso                                            | Resultado esperado                                      | Prueba automatizada    |
| ----- | ----------------------------------------------- | ------------------------------------------------------- | ---------------------- |
| CP-35 | Proyección del próximo retoque según la técnica | Se calcula la fecha a partir del ciclo del servicio     | `RetoqueTest`          |
| CP-36 | Aviso dentro del horizonte configurado          | El ciclo queda recordado solo cuando el correo se envía | `RetoqueTest`          |
| CP-37 | Recordatorio de cita 24 horas antes             | Se encola el correo correspondiente                     | `RecordatorioCitaTest` |

### RF-07 — Notificaciones

| ID    | Caso                                           | Resultado esperado                                                  | Prueba automatizada    |
| ----- | ---------------------------------------------- | ------------------------------------------------------------------- | ---------------------- |
| CP-38 | Enlace firmado de confirmación desde el correo | Confirma la cita sin exigir sesión                                  | `ConfirmacionCitaTest` |
| CP-39 | Falla de envío de correo                       | Se registra el incidente y el ciclo no queda marcado como recordado | `RecordatorioCitaTest` |

### RF-08 — Bitácora de incidentes

| ID    | Caso                              | Resultado esperado                                            | Prueba automatizada |
| ----- | --------------------------------- | ------------------------------------------------------------- | ------------------- |
| CP-40 | Consulta y filtrado de incidentes | Solo la administradora accede; el listado respeta los filtros | `IncidenteTest`     |

### RF-09 — Tablero de rendimiento

| ID    | Caso                               | Resultado esperado                                | Prueba automatizada |
| ----- | ---------------------------------- | ------------------------------------------------- | ------------------- |
| CP-41 | Cálculo de ocupación efectiva      | Horas agendadas sobre horas disponibles del rango | `DashboardTest`     |
| CP-42 | Cálculo de la tasa de inasistencia | No-show sobre el total de citas del rango         | `DashboardTest`     |

### Parámetros, mantenimiento e inicio

| ID    | Caso                                       | Resultado esperado                                          | Prueba automatizada     |
| ----- | ------------------------------------------ | ----------------------------------------------------------- | ----------------------- |
| CP-43 | Edición de parámetros del sistema          | Se guardan y el motor los consume en la siguiente operación | `ConfiguracionTest`     |
| CP-44 | Consulta del estado de colas y del sistema | Solo la administradora accede                               | `MantenimientoTest`     |
| CP-45 | Inicio según el rol autenticado            | Cada rol ve su resumen correspondiente                      | `PanelTest`             |
| CP-46 | Edición del perfil de la especialista      | Se actualizan especialidad, color de agenda y puesto        | `PerfilProfesionalTest` |

## 6. Pruebas manuales de extremo a extremo (guion de la demo)

Se ejecutan sobre el entorno Docker con los datos de demostración cargados.

| ID     | Flujo                            | Pasos                                                                                                                 | Resultado esperado                                                     |
| ------ | -------------------------------- | --------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------- |
| E2E-01 | Reserva de una clienta           | Iniciar sesión como CLIENTE → Reservar → elegir servicio, adicionales y profesional → seleccionar horario → confirmar | La cita queda en `PENDIENTE_CONFIRMACION` y llega el correo a Mailpit  |
| E2E-02 | Confirmación desde el correo     | Abrir el enlace firmado del correo                                                                                    | La cita pasa a `CONFIRMADA`                                            |
| E2E-03 | Cancelación y liberación de cupo | Cancelar una cita futura → revisar la lista de espera                                                                 | Se clasifica la cancelación y se emite la oferta al primero de la cola |
| E2E-04 | Día operativo de la especialista | Iniciar sesión como PROFESIONAL → Mi agenda → marcar atención y no-show                                               | Los estados se actualizan en la agenda del negocio                     |
| E2E-05 | Supervisión de la administradora | Agenda → cancelar una cita futura → revisar incidentes y el tablero                                                   | La cancelación queda auditada y las métricas se recalculan             |
| E2E-06 | Gestión del catálogo             | Catálogo → alta y edición de un servicio → Adicionales → precios por servicio                                         | Los cambios se reflejan al reservar                                    |

## 7. Pruebas de aceptación con la usuaria final (pendiente de ejecución)

**Objetivo**: validar que el sistema responde a la operación real del salón y recoger observaciones de la usuaria final.

**Participantes**: dueña del salón (usuaria final) y la estudiante responsable del proyecto.

**Guion propuesto**

1. Presentación breve del objetivo de la sesión y del alcance del sistema.
2. La usuaria final ejecuta, sin ayuda, las siguientes tareas:
   - T1: reservar una cita para una clienta.
   - T2: confirmar una cita desde el enlace del correo.
   - T3: cancelar una cita y comentar qué debería pasar con el cupo.
   - T4: revisar la agenda del día y registrar que una clienta no asistió.
   - T5: consultar el tablero de ocupación y opinar sobre las métricas.
3. Registro de observaciones: qué resultó claro, qué generó dudas y qué se propone mejorar.
4. Cierre: acuerdos y priorización de los ajustes surgidos.

**Acta de la sesión** (se completa al ejecutarla)

| Campo                       | Valor                                       |
| --------------------------- | ------------------------------------------- |
| Fecha                       |                                             |
| Duración                    |                                             |
| Participantes               |                                             |
| Tareas completadas          |                                             |
| Observaciones de la usuaria |                                             |
| Ajustes acordados           |                                             |
| Evidencia                   | Capturas de pantalla y firma de conformidad |

## 8. Criterios de entrada y salida

**Entrada**: el entorno Docker levanta; la base de datos migrada y sembrada; la suite completa en verde.

**Salida (nivel Sobresaliente)**:

- Todos los requisitos funcionales implementados y demostrables.
- Cobertura de la lógica de dominio superior al 60%.
- Suite completa sin fallos.
- Sesión de aceptación con la usuaria final documentada.

## 9. Registro de ejecución

| Fecha      | Alcance                                        | Resultado                                | Cobertura                                                                     |
| ---------- | ---------------------------------------------- | ---------------------------------------- | ----------------------------------------------------------------------------- |
| 02-12-2026 | Suite completa (`php artisan test --coverage`) | 212 pruebas / 595 aserciones, sin fallos | 80,5% global; 100% en `ServicioService`, `AdicionalService` y `PuestoService` |

### Trazabilidad requisito ↔ caso de prueba

| RF          | Casos                          |
| ----------- | ------------------------------ |
| RF-01       | CP-01 a CP-06                  |
| RF-02       | CP-07 a CP-17                  |
| RF-03       | CP-18 a CP-25, CP-46           |
| RF-04       | CP-26 a CP-30                  |
| RF-05       | CP-31 a CP-34                  |
| RF-06       | CP-35 a CP-37                  |
| RF-07       | CP-38, CP-39                   |
| RF-08       | CP-40                          |
| RF-09       | CP-41, CP-42                   |
| Transversal | CP-43 a CP-45, E2E-01 a E2E-06 |
