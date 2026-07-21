# MINE OS — Validación de Seguridad y Expediente del Empleado (Fase 11)

**Modelos:** `SafetyTalk`, `TrainingSession` (+ `training_attendance`), `Employee`, `EmployeeDocument` · **UI:** `SafetyTalkResource`, `TrainingSessionResource`, `EmployeeResource` (con RelationManagers de documentos y capacitaciones) · **Pruebas:** `ExtendedModuleWorkflowTest` (metadata/attendance, onboarding).

## 1. Qué funciona (IMPL + PROBADO)

- **Plática de seguridad diaria:** `SafetyTalk` (talk_date, topic, summary, evidencia con metadata automática de archivo, responsable, created_by). Evidencia fotográfica real soportada.
- **Capacitación:** `TrainingSession` (training_type, title, `is_onboarding`, evidencia). Asistencia por `training_attendance` con **unicidad (`training_session_id`, `employee_id`)** → evita asistente duplicado ✅.
- **Expediente:** `Employee` con `EmployeeDocument` (document_type, title, archivo, documented_at) y capacitaciones vinculadas, visibles en el perfil (RelationManagers).
- **Onboarding:** nuevo empleado + documento + capacitación de inducción enlazados (`test_employee_training_and_documents_are_linked_for_onboarding`).
- **Reporting de cumplimiento:** `ComplianceReportingAggregator` cuenta pláticas, asistencia de onboarding, vínculos topográficos.

## 2. Casos de la Fase 11

| Caso | Estado |
|------|--------|
| Plática diaria | ✅ registrable |
| Plática faltante | ⚠ **sin alerta** de "no hubo plática hoy" (no hay deadline policy para pláticas) |
| Evidencia faltante | permitida (evidencia opcional) |
| Asistente duplicado | ✅ bloqueado (unique) |
| Empleado inexistente/inactivo | FK a employees; status manejado en `employees.status` |
| Nuevo empleado sin capacitación | ⚠ **sin alerta**/bloqueo — no se fuerza inducción |
| Capacitación duplicada | permitida |
| Documento vencido | ⚠ **sin vigencia** — `employee_documents` no tiene `valid_until`; sin alertas de vencimiento |
| Modificación/eliminación/corrección de evidencia | edición directa (sin reversión auditable) |
| Acceso no autorizado | RBAC `safety.talks.*`, `employee.documents.*` (enforced en Resource) |
| Consulta por Dirección/Seguridad | vía permisos de vista |
| Alertas de vencimiento | ❌ **no implementadas** |

## 3. Gaps relevantes

### QA-F23 (P1) — Sin vigencias ni alertas de vencimiento de documentos
La Fase 11 pide "Vigencias", "Estatus", "Alertas de vencimiento". `employee_documents` no modela `valid_until`/estatus de vigencia; no hay política de deadline para documentos por vencer. Para expediente regulatorio esto es material.

### QA-F24 (P2) — Sin obligación de inducción para nuevo ingreso
"Todo empleado nuevo debe recibir capacitación de nuevo ingreso" no se **enforce** (no hay guard que impida operar sin inducción, ni alerta de falta).

### QA-F25 (P2) — Firma/confirmación de plática no implementada
La Fase 11 menciona "Firma o confirmación cuando esté implementada" — hoy la asistencia se registra sin firma del asistente.

## 4. Cumplimiento regulatorio — advertencia explícita

**No se declara cumplimiento regulatorio.** El módulo funciona **técnicamente** (captura, evidencia, agregados), pero cumplimiento de NOM/STPS/ambiental requiere: vigencias, alertas de vencimiento, firmas verificables y retención documental — parcialmente ausentes. La validación **legal** es responsabilidad de negocio/legal, no de esta auditoría técnica.

## 5. Estado de resultado

**PARCIAL.** Captura y expediente funcionan y están probados; faltan vigencias, alertas de vencimiento, obligación de inducción y firmas — necesarios para uso como expediente de cumplimiento.
