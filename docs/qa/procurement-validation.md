# MINE OS — Validación de Requisición, Compra y Recepción (Fase 10)

**Modelos:** `WarehouseRequisition`, `PurchaseRequest` · **UI:** `WarehouseRequisitionResource` (con `PurchaseRequestsRelationManager`), `PurchaseRequestResource` · **Pruebas:** `ProcurementGateTest` (nuevo), `ExtendedModuleWorkflowTest`.

## 1. Flujo y estados (IMPL + PROBADO)

`pending → approved → ordered → received` (+ `cancelled`). Gates:

| Etapa | Guard backend | Notificación |
|-------|---------------|--------------|
| approve (residente) | setea `approved_at` | si ≥ umbral → alerta a gerencia |
| approveManagement (gerencia) | requerido si total ≥ umbral | alerta a compras/almacén |
| order (compras) | exige `approved_at`; si ≥umbral exige `management_approved_at` | alerta de OC emitida |
| receive (almacén) | exige evidencia (`notes`) | — |

`currentBlockerStage()` expone la etapa/bloqueo actual (resident_approval, management_approval, buyer_ordering, warehouse_reception, completed, cancelled) → alimenta la vista visual de seguimiento (`SupplyChainReportingAggregator` agrupa bloqueos por etapa).

## 2. Umbral de gerencia (QA-F03 — CORREGIDO)

Antes: `requiresManagementApproval()` **hardcodeaba** `>= 25000`. Ahora: `config('purchasing.management_approval_threshold', 25000)` (env `PURCHASING_MANAGEMENT_APPROVAL_THRESHOLD`). Default sin cambio (25000). Probado en `ProcurementGateTest::test_threshold_is_configurable`.

## 3. Casos probados (Fase 10)

| Caso | Resultado | Prueba |
|------|-----------|--------|
| Exactamente $25,000 | requiere gerencia (gate inclusivo) | ✅ ProcurementGateTest |
| $24,999.99 | no requiere gerencia | ✅ |
| $25,000.01 | requiere gerencia | ✅ |
| Cambio de precio tras aprobar que supera umbral | re-evalúa gate; `order()` bloquea | ✅ |
| Orden sin aprobación de residente | ValidationException | ✅ |
| Orden ≥umbral sin gerencia | ValidationException | ✅ |
| Recepción sin evidencia | ValidationException | ✅ ExtendedModuleWorkflowTest |
| Requisición aprobada→despachada→recibida | OK | ✅ |
| OC ordenada→recibida→cancelada | OK (ver gap G-01) | ✅ |

## 4. Gaps / decisiones

### QA-BD3 (P2) — Semántica del umbral (DECISIÓN DE NEGOCIO)
No definido / no implementado:
- ¿El monto se evalúa **antes o después de IVA**? (hoy `estimated_total = quantity × unit_price`, sin IVA).
- ¿El gate aplica por **requisición, orden, proveedor o periodo**? (hoy por OC individual).
- **Detección de compras divididas** (splitting) para evadir el gate: **NO implementada**. Alguien puede partir una compra de $40k en dos de $20k y evitar la autorización de gerencia.

→ `business-decisions-required.md` #6.

### G-01 (P2) — Transiciones desde estado terminal sin guard
`cancel()`/`approve()` no verifican estado previo; un `received` puede cancelarse. Ver `workflow-graph-findings.md`.

### Recepciones parciales
La Fase 10 pide recepciones parciales y "productos pendientes". El modelo `PurchaseRequest` maneja recepción **total** (`received_at`), sin cantidad recibida parcial ni backorder. → **PARCIAL**: recepción parcial real no modelada (solo estado binario recibido/no). Gap P2.

## 5. Vista visual de seguimiento (Almacén/Compras)

`currentBlockerStage()` + `SupplyChainReportingAggregator::groupBlockersByStage` proveen: etapa, responsable implícito, producto, cantidad, bloqueo, estado final. Cubre lo esencial de la Fase 10 (Kanban/timeline). **Falta:** "tiempo en etapa" y "atraso" (no se calcula antigüedad por etapa) → mejora P3.

## 6. Estado de resultado

**IMPLEMENTADO + PROBADO** (flujo técnico y gate) **/ PARCIAL** (recepción parcial) **/ BLOQUEADO POR NEGOCIO** (IVA, alcance del gate, anti-splitting).
