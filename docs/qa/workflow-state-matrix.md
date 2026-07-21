# MINE OS — Matriz de Estados y Transiciones (QA)

Estados terminales en **negrita**. Guard = condición que el backend exige para la transición.

## WF-01 Turno (`shifts.status`)

| Desde | Evento | Hacia | Rol/Permiso | Guards |
|-------|--------|-------|-------------|--------|
| — | crear | `open` | shift.capture.create | front/crew existen; supervisor_name |
| open | `POST /close` | **closed** | shift.capture.close | no segmentos abiertos; no ya cerrado; revisión vigente |

_No hay transición `closed → open` (reapertura) expuesta. Corrección post-cierre depende del protocolo de conflictos offline (solo `close` auto-retry)._

## WF-03 Barrenación (`shift_blasting_reports`)
| Desde | Evento | Hacia | Guards |
|-------|--------|-------|--------|
| — | recordar (updateOrCreate) | registrado | turno open; loaded≤blast; fired⇒loaded>0 (✅ fix) |

## WF-05 Validación (`shift_validations.decision`)
| Desde | Evento | Hacia | Rol | Guards |
|-------|--------|-------|-----|--------|
| sin validar | upsert | `approved` | shift.validation.review | turno closed; hay producción; incidencias con evidencia |
| sin validar | upsert | atención/rechazo | shift.validation.review | turno closed |
| cualquiera | re-upsert | actualizado | shift.validation.review | revisión vigente (409 si obsoleta) |

## WF-07 Corrida de prenómina (`payroll_runs.status`)
| Desde | Evento | Hacia | Guards |
|-------|--------|-------|--------|
| — | crear | `draft` | — |
| draft | `approveForDirection` | `pending_direction` | genera acuses |
| pending_direction | `authorize` | **authorized** | **todos los acuses `signed`** (bloquea si hay pendientes) |

## WF-07b Acuse de firma (`payroll_acknowledgements.status`)
| Desde | Evento | Hacia | Guards |
|-------|--------|-------|--------|
| — | ensureAcknowledgements | `pending` | token UUID; delivered_at |
| pending | `sign` (enlace público) | **signed** | token válido; registra ip/ua |
| pending | `remind` (12 h) | pending (reminder_count++) | idempotente por ventana |

## WF-08 Solicitud de compra (`purchase_requests.status`)
| Desde | Evento | Hacia | Rol | Guards |
|-------|--------|-------|-----|--------|
| pending | `approve` | `approved` | residente | — (setea approved_at) |
| approved | `approveManagement` | approved (gate liberado) | gerencia | requerido si total ≥ umbral |
| approved | `order` | `ordered` | compras | approved_at presente; si ≥umbral, management_approved_at |
| ordered | `receive` | **received** | almacén | evidencia (notes) presente |
| pending/approved/ordered | `cancel` | **cancelled** | — | ⚠ sin guard de estado previo (ver graph-findings) |

## WF-09 Consumo con distribuciones
| Invariante | Guard |
|-----------|-------|
| Σ distribuciones = cantidad total | `EquipmentConsumption::assertValidAllocations` (destino oblig., qty>0, suma exacta) |

## WF-10 Hallazgo ambiental (`environmental_findings.status`)
| Desde | Evento | Hacia | Guards |
|-------|--------|-------|--------|
| — | crear | `open` | severidad critical ⇒ alerta danger |
| open/in_progress | (edición) | `in_progress` | — |
| in_progress | `closeFinding` | **closed** | evidencia + acción correctiva; setea closed_at |
| closed | `reopen` | `in_progress` | limpia closed_at |

## WF-12 Deadlines
| Fuente | Condición | Acción | Idempotencia |
|--------|-----------|--------|--------------|
| Turno open | sin captura tras `hour_threshold` | alerta `operations/warning` | ✅ dedupe por título+dominio no leído |
| Acuse pending | tras `reminder_after_hours` | recordatorio `payments/warning` | ✅ throttle por `last_reminded_at` |

## Cobertura de transiciones ejecutadas

| Flujo | Transiciones definidas | Ejecutadas en pruebas |
|-------|------------------------|------------------------|
| WF-01 Turno | 2 | 2 (100%) |
| WF-03 Barrenación | 1 (+2 reglas) | 3 (100%) |
| WF-05 Validación | 3 | 3 (100%) |
| WF-07 Prenómina | 3 | 3 (100%) |
| WF-08 Compra | 5 | 4 de 5 (falta `cancel` desde estado inválido — ver graph-findings) |
| WF-10 Ambiental | 4 | 4 (100%) |
| WF-12 Deadlines | 2 | 2 (100%) |
