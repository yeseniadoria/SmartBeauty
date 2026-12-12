# Sesión de aceptación con la usuaria final (UAT) — SmartBeauty

Documento de preparación, ejecución y registro de la sesión de validación con la usuaria final del salón Lina Diosa Nails. Cubre el criterio **C3 (Testing y validación)** de la rúbrica EA3.

> Este documento se completa el día de la sesión. Las tablas con celdas vacías están listas para escribirse a mano o digitalmente.

***

## 1. Objetivo y alcance

Validar que el sistema responde a la operación real del salón, observando a la usuaria final ejecutar tareas cotidianas **sin ayuda**, y recoger sus observaciones para ajustar el sistema antes de la entrega.

- **En alcance**: los flujos de reserva, confirmación, cancelación, agenda del día, tablero de rendimiento y catálogo.
- **Fuera de alcance**: pruebas de carga, seguridad ofensiva y compatibilidad exhaustiva entre dispositivos.

## 2. Datos de la sesión

| Campo                          | Valor               |
| ------------------------------ | ------------------- |
| Fecha                          |                     |
| Hora de inicio / término       |                     |
| Duración efectiva              |                     |
| Lugar / modalidad              |                     |
| Observadora (estudiante)       | Yesenia Doria López |
| Usuaria final (participante)   |                     |
| Rol de la participante         | Dueña del salón     |
| Autorización para grabar audio | Sí / No             |

## 3. Criterios de éxito

- **Lograda**: la usuaria completa la tarea sin ayuda ni dudas relevantes.
- **Lograda con dificultad**: completa la tarea sin ayuda, pero con dudas, titubeos o pasos innecesarios.
- **No lograda**: requiere ayuda o no completa la tarea.
- La sesión se considera **exitosa** si al menos 5 de 6 tareas resultan "Lograda" o "Lograda con dificultad" y no hay hallazgos de severidad Alta sin tratar.

## 4. Preparación previa (checklist)

- [ ] Entorno Docker levantado (`app`, `scheduler`, `queue`, `db`, `mailpit`).
- [ ] Base de datos migrada y sembrada con datos de demostración.
- [ ] Suite de pruebas en verde (`php artisan test`).
- [ ] Correos llegando a Mailpit (`http://localhost:8025`).
- [ ] Credenciales de demostración a mano (Admin / Especialista / Clienta).
- [ ] Este documento abierto en modo registro (digital o impreso).
- [ ] Bandeja de capturas lista (`docs/manual-usuario/capturas/`).
- [ ] Explicar a la participante que se evalúa el sistema, no a ella.

## 5. Guion de tareas

La observadora entrega cada tarea de forma oral y **no interviene** salvo bloqueo total. Se registra el resultado y las observaciones.

### T1 — Reservar una hora (perfil Clienta)

- **Indicación**: "Reserve una hora para un servicio de uñas con el diseño que prefiera."
- **Criterio de éxito**: la cita queda creada y aparece en "Mis citas" como *Pendiente de confirmación*.
- Resultado: ☐ Lograda ☐ Con dificultad ☐ No lograda
- Tiempo: \_\_\_\_\_\_
- Observaciones:

### T2 — Confirmar la cita desde el correo (perfil Clienta)

- **Indicación**: "Revise su correo y confirme la reserva desde el enlace que le llegó."
- **Criterio de éxito**: la cita pasa a *Confirmada*.
- Resultado: ☐ Lograda ☐ Con dificultad ☐ No lograda
- Tiempo: \_\_\_\_\_\_
- Observaciones:

### T3 — Cancelar una cita (perfil Clienta)

- **Indicación**: "Cancele una de sus citas futuras. ¿Qué cree que debería pasar con ese cupo?"
- **Criterio de éxito**: la cita queda cancelada y se clasifica según la anticipación.
- Resultado: ☐ Lograda ☐ Con dificultad ☐ No lograda
- Tiempo: \_\_\_\_\_\_
- Observaciones (incluir su respuesta sobre el cupo):

### T4 — Registrar una inasistencia (perfil Especialista)

- **Indicación**: "Revise su agenda del día y registre que una clienta no se presentó."
- **Criterio de éxito**: la cita queda marcada como *No asistió* y se refleja en la agenda del negocio.
- Resultado: ☐ Lograda ☐ Con dificultad ☐ No lograda
- Tiempo: \_\_\_\_\_\_
- Observaciones:

### T5 — Consultar el tablero (perfil Administradora)

- **Indicación**: "Revise el rendimiento del mes y dígame qué le dicen estas cifras."
- **Criterio de éxito**: interpreta correctamente ocupación e inasistencia y comenta la utilidad de las métricas.
- Resultado: ☐ Lograda ☐ Con dificultad ☐ No lograda
- Tiempo: \_\_\_\_\_\_
- Observaciones (¿las métricas le resultan útiles? ¿qué indicador agregaría?):

### T6 (opcional) — Registrar un servicio (perfil Administradora)

- **Indicación**: "Agregue un servicio nuevo con su precio y duración."
- **Criterio de éxito**: el servicio queda en el catálogo y disponible al reservar.
- Resultado: ☐ Lograda ☐ Con dificultad ☐ No lograda
- Tiempo: \_\_\_\_\_\_
- Observaciones:

## 6. Observaciones generales

Preguntas de cierre a la usuaria:

- ¿Qué le resultó más claro del sistema?
- ¿Qué le costó más entender o hacer?
- ¿Cambiaría algo de cómo se ve o cómo se opera?
- ¿El sistema reemplaza lo que hoy hace a mano? ¿Qué le falta para el día a día?

Notas de la sesión:

## 7. Registro de hallazgos

Clasifique cada hallazgo y defina su tratamiento. Los cambios que no se alcancen a aplicar se registran como trabajo futuro.

| ID   | Descripción del hallazgo | Tarea | Tipo | Severidad | Requisito / RN | Acción | Estado |
| ---- | ------------------------ | ----- | ---- | --------- | -------------- | ------ | ------ |
| H-01 |                          |       |      |           |                |        |        |
| H-02 |                          |       |      |           |                |        |        |
| H-03 |                          |       |      |           |                |        |        |
| H-04 |                          |       |      |           |                |        |        |
| H-05 |                          |       |      |           |                |        |        |

Tipo: `Error` · `Usabilidad` · `Requerimiento nuevo` · `Comentario`
Severidad: `Alta` · `Media` · `Baja`
Acción: `Corregido` · `Ajuste de texto` · `Trabajo futuro` · `Sin acción`
Estado: `Pendiente` · `En tratamiento` · `Cerrado`

## 8. Acuerdos y próximos pasos

| Acuerdo | Responsable | Plazo | Estado |
| ------- | ----------- | ----- | ------ |
|         |             |       |        |

## 9. Conformidad

La usuaria final declara haber participado en la sesión de validación del sistema SmartBeauty y que lo observado refleja su experiencia de uso.

|                            |   |
| -------------------------- | - |
| Nombre de la usuaria final |   |
| Firma                      |   |
| Fecha                      |   |

## 10. Evidencia recolectada

- [ ] Capturas de las tareas ejecutadas (guardadas en `docs/manual-usuario/capturas/`).
- [ ] Correos recibidos (capturas de Mailpit).
- [ ] Acta firmada.
- [ ] (Opcional) Grabación de audio de la sesión.

## 11. Trazabilidad tarea → hallazgo → requisito

| Tarea | Resultado | Hallazgos asociados | Requisito / RN |
| ----- | --------- | ------------------- | -------------- |
| T1    |           |                     | RF-03          |
| T2    |           |                     | RF-07          |
| T3    |           |                     | RF-04 / RF-05  |
| T4    |           |                     | RF-04          |
| T5    |           |                     | RF-09          |
| T6    |           |                     | RF-02          |

***

> <br />
