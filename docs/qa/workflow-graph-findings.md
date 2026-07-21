# MINE OS — Análisis de Grafos de Flujo (QA)

Análisis estático de las máquinas de estado (codificadas en modelos/controladores) buscando estados inalcanzables, sin salida, transiciones huérfanas, ciclos, saltos de aprobación y alertas sin destinatario.

## Hallazgos

### G-01 · Estados terminales sin protección contra transiciones ilegales (P2) — Compras
`PurchaseRequest::cancel()`, `approve()`, `approveManagement()`, `receive()` **no verifican el estado previo**. Un `received` (terminal) puede recibir `cancel()` → `cancelled`, o `approve()` → `approved`, revirtiendo un flujo cerrado. La UI Filament oculta las acciones según etapa, pero **el modelo no lo enforce**; una llamada directa (API futura, tinker, acción mal ordenada) puede corromper el estado.
- **Impacto:** historial inconsistente; una compra recibida podría "cancelarse" sin reversión de inventario.
- **Recomendación:** agregar guards de transición (p. ej. `cancel()` solo desde `pending|approved`, no desde `received`). Requiere confirmar reglas de negocio de cancelación/reapertura → registrado en `business-decisions-required.md` #7. **No auto-corregido** (ambigüedad de negocio).

### G-02 · Turno cerrado es un callejón sin salida (P1) — Operations
`shifts` solo tiene `open → closed`. **No existe transición de reapertura autorizada.** La Fase 5 exige: "Una modificación posterior requiere reapertura autorizada. Una reapertura conserva la auditoría." Hoy, tras cerrar, no hay forma soportada de reabrir para corregir; la corrección depende del protocolo de conflictos offline (solo `close` tiene auto-retry).
- **Impacto:** correcciones post-cierre no tienen ruta auditable de primera clase.
- **Recomendación:** modelar `closed → open` con permiso dedicado (p. ej. `shift.reopen`) + evento de auditoría. Registrado como decisión/gap (P1).

### G-03 · Campo de estado huérfano en Topografía (P3)
`topography_conciliations.status` (default `pending`) **no tiene transiciones codificadas**: ningún método lo cambia a `confirmed/rejected`. Es un campo muerto que sugiere un sub-flujo de confirmación no implementado (coherente con la fórmula de volumen pendiente, QA-BD2).

### G-04 · Alerta potencialmente sin destinatario (P2) — Deadlines
`ProcessWorkflowDeadlines` notifica a titulares de `shift.capture.create`. Si **ningún usuario activo** tiene ese permiso (o el de admin), la alerta se descarta silenciosamente: no se registra "sin destinatarios" ni se escala. Igual para hallazgos críticos ambientales (`environment.findings.view`/`reporting.compliance.view`).
- **Recomendación:** log de "cero destinatarios" + fallback a admin/dirección. Ligado a QA-F07 (escalación).

### G-05 · SLA sin cadena de escalación (P2)
Confirmado: los deadlines solo generan un recordatorio de primer nivel. No hay escalación temporizada al siguiente responsable (residente → gerencia → dirección). La Fase 7/17 lo exige. La cadena es una **decisión de negocio** (`business-decisions-required.md` #8).

## Verificaciones sin hallazgos (grafo sano)

| Riesgo buscado | Resultado |
|----------------|-----------|
| Estados inalcanzables | Ninguno en WF-01/05/07/08/10 |
| Ciclos infinitos | Ninguno; el único ciclo (ambiental closed↔in_progress) es intencional y finito |
| Transiciones duplicadas | Ninguna |
| **Caminos que evitan aprobaciones** | **Ninguno** — `PurchaseRequest::order()` re-verifica gate de gerencia aun si se editó el precio tras aprobar (probado en `ProcurementGateTest`); `PayrollRun::authorize()` bloquea si hay acuses sin firmar |
| Estados terminales con jobs activos | N/A (no hay jobs en cola) |
| Roles inexistentes referenciados | Los permisos referenciados existen en el seeder; los **roles** operativos no están sembrados (QA-F09) pero los permisos sí |
| Acciones de UI sin endpoint | No detectadas; Resources Filament mapean a modelos con persistencia real |
| Endpoints sin representación en UI | `blasting-report`, `haulage-records`, `segments/close` existen en API y también como Resources Filament (paridad razonable) |

## Resumen de severidad

| ID | Sev | Título |
|----|-----|--------|
| G-02 | P1 | Turno cerrado sin reapertura autorizada |
| G-01 | P2 | Transiciones ilegales desde estado terminal (compras) |
| G-04 | P2 | Alerta sin destinatario no registrada/escalada |
| G-05 | P2 | SLA sin escalación |
| G-03 | P3 | Estado huérfano en topografía |
