# MINE OS — Inventario de Flujos (QA)

Flujos descubiertos desde API (`routes/api.php`), Web (`routes/web.php` + Resources Filament), modelos de dominio y comando de deadlines. **12 flujos** operativos principales.

Leyenda de estado de resultado (Fase 22): `IMPL+PROBADO` · `IMPL c/DEFECTOS` · `IMPL sin PRUEBAS` · `PARCIAL` · `NO IMPL` · `BLOQUEADO x NEGOCIO`.

---

## WF-01 · Alta y ciclo de turno operativo
- **Módulo:** Operations · **Iniciador:** Supervisor (`shift.capture.create`)
- **Evento inicial:** `POST /api/v1/shifts` o `/shift-operations/start`; UI Filament `ShiftResource`.
- **Precondiciones:** frente y cuadrilla activos existentes; supervisor autenticado.
- **Datos:** front_id, crew_name, supervisor_name, [segments], [previous_measurement]. `shift_code` autogenerado (`TUR-YYYYMMDD-####`).
- **Estados:** `open → closed`. (Reapertura: no hay transición `closed→open` vía API; corrección requiere flujo de conflicto/revisión.)
- **Transiciones:** crear (→open); cerrar `POST /shifts/{id}/close` (open→closed, requiere segmentos cerrados; `shift.capture.close`).
- **Validaciones:** front/crew existen; no cerrar dos veces (422 `already_closed`); no cerrar con segmentos abiertos.
- **Efectos:** genera `shift_code`; registra `operational_events`; base para prenómina, topografía, barrenación.
- **Auditoría:** `operations.shift_created`, `operations.shift_closed`, `operations.shift_segment_closed`.
- **Estado:** **IMPL+PROBADO** (baseline + PermissionEnforcementApiTest).

## WF-02 · Captura operativa (producción / incidencia / evidencia)
- **Módulo:** Operations · **Iniciador:** Supervisor (`shift.capture.production/incident/evidence`)
- **Precondición:** turno `open`. **Concurrencia:** `client_revision` → 409 si obsoleta.
- **Validaciones:** producción/incidencia solo en turno abierto (422); evidencia debe referir incidencia del mismo turno (IDOR guard).
- **Efectos:** archivos en `storage/shift-evidences/{shift}`; auditoría por evento.
- **Estado:** **IMPL+PROBADO** (ShiftProductionStoreTest, ShiftIncidentTest, ShiftEvidenceStoreTest, PermissionEnforcementApiTest).

## WF-03 · Barrenación (cierre técnico del frente)
- **Módulo:** Operations · **Iniciador:** Supervisor (`shift.capture.production`)
- **Datos:** blast_hole_count, blast_hole_type (avance|tumbe), loaded_hole_count, fired (bool), foto opcional.
- **Reglas:** enteros ≥0; **cargados ≤ realizados**; **disparado ⇒ cargados>0** (corregido esta auditoría).
- **Efectos:** `updateOrCreate` (1 por turno); auditoría `shift_blasting_report_recorded`.
- **Estado:** **IMPL+PROBADO** (tras fix QA-F01). Pendiente negocio: gate de autorización de disparo por Seguridad (QA-BD5).

## WF-04 · Acarreo scoop tram / bajo perfil
- **Módulo:** Operations · **Iniciador:** Supervisor (`shift.capture.production`)
- **Datos:** equipment_type (scooptram|low_profile), operator_name, front_id, bucket/trip_count, `lines[]` (origin/destination type ∈ {front,yard,truck}).
- **Modelo:** operación de equipo (no columna por trabajador) ✅ acorde a Fase 6.
- **Estado:** **PARCIAL** — funciona; falta definición de negocio de destinos válidos de bajo perfil (QA-BD4) y validaciones de duplicado operador/equipo simultáneo no explícitas.

## WF-05 · Validación / conciliación de turno
- **Módulo:** Operations · **Iniciador:** Validador (`shift.validation.review`)
- **Estados de validación:** decisión `approved` / atención; persistida con revisor + fecha.
- **Reglas:** solo turnos cerrados; aprobar requiere producción; incidencias requieren evidencia suficiente; 409 si revisión obsoleta.
- **Estado:** **IMPL+PROBADO** (ShiftValidationReviewTest, ValidationReviewWebTest).

## WF-06 · Conciliación topográfica
- **Módulo:** Topography · **Iniciador:** Topografía (`topography.conciliations.*`)
- **Flujo:** selecciona frente → sistema sugiere turnos sin conciliar → captura avance/volumen medido → calcula diferencia (medido − reportado).
- **Estado:** **PARCIAL / IMPL c/DEFECTOS** — vincula encabezado de turno, no la asignación (QA-F04); doble-vínculo solo prevenido en UI (QA-F05); fórmula/tolerancia sin definir (QA-BD2). Ver `topography-validation.md`.

## WF-07 · Prenómina (cálculo → firma → autorización)
- **Módulo:** Payments · **Iniciador:** Nómina (`payroll.runs.*`)
- **Estados run:** `draft → pending_direction → authorized`.
- **Flujo:** generar líneas desde pagos operativos → bonos → acuses (`ensureAcknowledgements`, canal whatsapp_link/internal_link + token UUID) → firma pública `/payroll/acknowledgements/{token}` → autorizar (bloqueado si hay acuses sin firmar).
- **Efectos:** recordatorio de firma cada 12 h (`ProcessWorkflowDeadlines`, idempotente vía `last_reminded_at`).
- **Estado:** **IMPL c/DEFECTOS de negocio** — motor probado; bloqueado por definición de periodo jueves–martes (QA-BD1). Ver `prepayroll-validation.md`.

## WF-08 · Requisición → Orden de compra → Recepción
- **Módulo:** Warehouse + Purchasing · **Iniciador:** Compras/Residente/Gerencia
- **Estados PurchaseRequest:** `pending → approved → ordered → received` (+ `cancelled`).
- **Gates:** aprobación de residente antes de ordenar; **autorización de gerencia si total ≥ umbral** (configurable, default $25k); recepción requiere evidencia (notes).
- **Estado:** **IMPL+PROBADO** técnicamente (ProcurementGateTest, ExtendedModuleWorkflowTest). Bloqueado por negocio: IVA/alcance/compras divididas (QA-BD3). Ver `procurement-validation.md`.

## WF-09 · Consumos de almacén / equipo con distribuciones
- **Módulo:** Assets + Warehouse · **Iniciador:** Almacén (`equipment.consumptions.*`, `warehouse.allocations.*`)
- **Regla:** `cantidad_retirada = Σ distribuciones`; destino obligatorio; cantidades >0.
- **Estado:** **IMPL+PROBADO** (WarehouseConsumptionAllocationTest). Ver `warehouse-consumption-validation.md`.

## WF-10 · Hallazgos ambientales
- **Módulo:** Environment · **Iniciador:** Medio Ambiente (`environment.findings.*`)
- **Estados:** `open → in_progress → closed` (+ `reopen`→in_progress).
- **Reglas:** cerrar requiere evidencia + acción correctiva; severidad `critical` genera alerta `danger` a compliance (en `created`).
- **Estado:** **IMPL+PROBADO** técnicamente. Separar funcionamiento de validación regulatoria. Ver `environmental-module-validation.md`.

## WF-11 · Seguridad y expediente del empleado
- **Módulo:** Compliance · **Iniciador:** Seguridad (`safety.talks.*`, `training.sessions.*`, `employee.documents.*`)
- **Flujo:** plática diaria + evidencia; capacitación de nuevo ingreso (attendance única por empleado); expediente con documentos/vigencias.
- **Estado:** **PARCIAL** — captura y agregados probados; alertas de vencimiento de documentos y firma de asistencia no implementadas. Ver `safety-and-employee-files-validation.md`.

## WF-12 · Deadlines / recordatorios (motor SLA)
- **Módulo:** System · **Iniciador:** Scheduler (`ProcessWorkflowDeadlines`, hourly)
- **Flujo:** turnos `open` sin captura tras umbral → alerta (idempotente, corregido QA-F02); acuses de prenómina sin firmar tras 12 h → recordatorio.
- **Estado:** **IMPL+PROBADO** (tras fix). Escalación a responsable **no** implementada (QA-F07).

---

### Flujos de soporte (CRUD administrativos, sin máquina de estado)
Catálogos (frentes/cuadrillas/categorías), usuarios/roles/permisos, insumos, reglas de tarifa, políticas de deadline, pagos operativos, periodos. Todos con enforcement `canX()` en Resources. Ver `role-permission-matrix.md`.
