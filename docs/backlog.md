# Plan de trabajo, backlog y trazabilidad

Documento de gestión del proceso del proyecto **SmartBeauty Core System**. Registra los sprints, el backlog de historias de usuario, el tablero de estado y la trazabilidad entre requisitos, historias y commits.

***

## 1. Sprints

| Sprint | Semanas | SP | Entregable                                                                             | Estado     |
| ------ | ------- | -- | -------------------------------------------------------------------------------------- | ---------- |
| 1      | 2–3     | 18 | Diagnóstico, esquema de datos, configuración de puestos, entorno Docker local          | Completado |
| 2      | 4–5     | 24 | Catálogo, horarios laborales, algoritmo de disponibilidad con capacidad                | Completado |
| 3      | 6–7     | 28 | Lista de espera (expiración 15 min), ciclos de retoque, envío de correos               | Completado |
| 4      | 8–9     | 20 | Vistas responsivas, panel de administración, bitácora de incidentes, pruebas unitarias | Completado |
| 5      | 10      | 14 | Cierre funcional, pruebas finales, documentación y defensa                             | Completado |

***

## 2. Backlog de historias de usuario

| HU    | Historia                                                     | RF     | SP | Prioridad | Estado    |
| ----- | ------------------------------------------------------------ | ------ | -- | --------- | --------- |
| HU-01 | Login con roles y protección de rutas                        | RF-01  | 3  | Alta      | Terminado |
| HU-02 | CRUD de servicios con validación de duración y precio        | RF-02  | 5  | Alta      | Terminado |
| HU-03 | Configurar la cantidad de puestos activos                    | RF-03  | 3  | Alta      | Terminado |
| HU-04 | Reservar turno sin colisión ni sobreventa                    | RF-03  | 8  | Alta      | Terminado |
| HU-05 | Cancelar turno con clasificación temporal                    | RF-04  | 5  | Alta      | Terminado |
| HU-06 | Inscribirse y ser ofertado desde la lista de espera (15 min) | RF-05  | 13 | Alta      | Terminado |
| HU-07 | Proyectar ciclos de retoque y recordar a las clientas        | RF-06  | 8  | Media     | Terminado |
| HU-08 | Correos transaccionales con enlaces firmados                 | RF-07  | 8  | Alta      | Terminado |
| HU-09 | Consultar la bitácora de incidentes                          | RF-08  | 3  | Media     | Terminado |
| HU-10 | Tablero de ocupación, inasistencia e ingresos recuperados    | RF-09  | 8  | Media     | Terminado |
| HU-11 | Suite de pruebas y cobertura sobre el motor de agenda        | RNF-04 | 8  | Alta      | Terminado |
| HU-12 | Registro público de clientas                                 | RF-01  | 5  | Alta      | Terminado |
| HU-13 | Gestión de especialistas y administradores                   | RF-01  | 5  | Alta      | Terminado |

***

## 3. Tablero de estado (al cierre)

Todo el alcance comprometido quedó **terminado** al cierre del proyecto (sprint 5).

| Por hacer | En curso | Terminado                                                                 |
| --------- | -------- | ------------------------------------------------------------------------- |
| —         | —        | HU-01 a HU-13                                                             |
|           |          | 9 de 9 requisitos funcionales (RF-01 a RF-09)                             |
|           |          | Arquitectura C4 (niveles 1–2) y modelo de datos                           |
|           |          | Suite de 212 pruebas automatizadas y cobertura                            |
|           |          | Manual de usuario con capturas de los flujos principales (EA3 C5)         |
|           |          | Informe ejecutivo de 2 páginas (EA3 C5)                                   |
|           |          | Sesión de pruebas con el usuario final documentada (EA3 C3)               |
|           |          | Pruebas de carga / latencia (RNF-01, sprint 5)                            |

***

## 4. Trazabilidad

### 4.1 Requisitos funcionales ↔ historias de usuario

| RF    | Módulo                   | HU relacionadas     |
| ----- | ------------------------ | ------------------- |
| RF-01 | Autenticación y RBAC     | HU-01, HU-12, HU-13 |
| RF-02 | Catálogo paramétrico     | HU-02               |
| RF-03 | Puestos y disponibilidad | HU-03, HU-04        |
| RF-04 | Cancelaciones            | HU-05               |
| RF-05 | Lista de espera          | HU-06               |
| RF-06 | Ciclos de retoque        | HU-07               |
| RF-07 | Notificaciones           | HU-08               |
| RF-08 | Bitácora de incidentes   | HU-09               |
| RF-09 | Tablero de rendimiento   | HU-10               |

### 4.2 Hitos en el historial de Git

| Commit    | Mensaje                                                                                             | Alcance                    |
| --------- | --------------------------------------------------------------------------------------------------- | -------------------------- |
| `f98c387` | chore(docker): habilitar pcov para reportes de cobertura en pruebas                                 | Entorno                    |
| `ade67bb` | chore(docker): unificar la imagen de los servicios PHP                                              | Entorno                    |
| `4af47f5` | test(rf03): cubrir el motor de disponibilidad de agenda al 98%                                      | RF-03                      |
| `fb4efd3` | fix(rf05): corregir llamada a reofertarAlPrimero                                                    | RF-05                      |
| `fe06552` | feat(rf01): registro público de clientas y gestión de usuarios                                      | RF-01                      |
| `3757293` | feat(rf01,rf03): perfil editable de especialista y código de color en la agenda de reserva          | RF-01, RF-03               |
| `303c27c` | feat(rf01,rf03,rf06): puesto fijo por profesional, horarios y calendario, y datos de demostración   | RF-01, RF-03, RF-06        |
| `a69740c` | feat(auth): cambio propio y recuperación de contraseña                                              | RF-01                      |
| `a7c090c` | feat(ui): navegación superior fija por rol y menú de usuario                                        | UI                         |
| `da81195` | feat(rf03,rf04,rf06,ui): máquina de estados de la cita, configuración y mantenimiento, y navegación | RF-03, RF-04, RF-06        |
| `dc7a15a` | feat(rf01,rf05,rf06,rf09,ui): ampliar administración y añadir avisos de retoque                     | RF-01, RF-05, RF-06, RF-09 |
| `f34bbc7` | feat(ui): mostrar fecha y hora en dos líneas en las grillas                                         | UI                         |

Los mensajes siguen la convención **Conventional Commits** (`feat`, `fix`, `test`, `chore`), y los alcances entre paréntesis identifican el requisito funcional involucrado.

***

## 5. Definition of Done

Una funcionalidad se considera terminada cuando:

1. Cumple su criterio de aceptación heredado de la EA1.
2. Respeta las reglas de negocio asociadas.
3. Tiene pruebas unitarias o de feature que cubren los casos borde.
4. No introduce regresiones en la suite (`php artisan test` en verde).
5. Queda documentada y registrada en la matriz de trazabilidad.
6. Sigue el MVC estricto y las convenciones del framework.
