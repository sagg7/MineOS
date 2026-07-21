# MINE OS — Validación de Topografía (Fase 8)

**Modelo:** `App\Modules\Topography\Models\TopographyConciliation` · **UI:** `TopographyConciliationResource` · **Pruebas:** `ExtendedModuleWorkflowTest` (difference calc, recommend shift ids, sync pivot).

## 1. Qué funciona (IMPL + PROBADO)

- Selección de frente → `availableShiftOptions()` y `recommendedShiftIdsForFront()` listan turnos del frente **aún no conciliados** (`whereDoesntHave('topographyConciliations')`).
- Suma del avance/volumen reportado por supervisores: `calculateReportedVolumeForShifts()` = Σ `shift_productions.quantity` donde `metric_type='volume'`.
- Cálculo automático de diferencia: `difference_volume = round(measured_volume − reported_volume, 2)` en `saving()`.
- Conserva ambos valores (`measured_volume`, `reported_volume`) por separado ✅.
- Registra responsable (`responsible_name`, `created_by`) y timestamp (`measured_at` con fecha+hora).
- Multi-turno vía pivote `topography_conciliation_shift` (`syncRelatedShifts`).

## 2. Defectos / gaps

### QA-F04 (P1) — Conciliación contra el encabezado del turno, no la asignación
La Fase 8 exige: *"La relación debe realizarse contra la asignación o reporte del frente, no únicamente contra el encabezado general del turno."* El pivote actual es `conciliation ↔ shift` (encabezado). Un turno puede tener **varios segmentos/asignaciones** (diferentes frentes/cuadrillas); la conciliación no puede apuntar a una asignación específica.
- **Impacto:** en turnos multi-asignación, el avance reportado se agrega a nivel turno, no por asignación; la trazabilidad frente↔medición es más gruesa de lo requerido.
- **Estado:** **PARCIAL**. Corrección = cambio de modelo (pivote a `shift_segments`) + migración → **decisión de arquitectura/negocio**, no auto-corregido.

### QA-F05 (P2) — Doble vínculo solo prevenido en UI
El pivote tiene `unique(conciliation_id, shift_id)` — evita vincular el mismo turno a la **misma** conciliación dos veces, pero **no** impide vincularlo a **dos conciliaciones distintas**. La exclusión de turnos ya conciliados vive solo en `recommendedShiftIdsForFront` (recomendación de UI). Una llamada que pase IDs arbitrarios puede duplicar la relación.
- **Recomendación:** constraint/validación global de `shift_id` único en el pivote **si** el negocio confirma que un turno nunca se re-mide. Ligado a la regla de corrección (abajo).

### QA-F17 (P3) — `status` de conciliación huérfano
`status` (default `pending`) nunca cambia por código. No hay confirmación/rechazo de la medición (coherente con la fórmula pendiente).

## 3. Documentación requerida ANTES de certificar (Fase 8) — PENDIENTE DE NEGOCIO

El audit exige documentar estos valores. **No se inventan.** Marcados como decisiones obligatorias:

| Ítem | Estado en el código | Decisión requerida |
|------|---------------------|--------------------|
| **Fórmula usada** | `difference = measured_volume − reported_volume` (resta simple) | ¿Es la oficial? ¿Se compara volumen o avance en metros? |
| **Datos de entrada** | `measured_volume`, Σ `productions(volume)` | ¿El reportado debe incluir avance en metros además de volumen? |
| **Tolerancia permitida** | **NO definida** (no hay umbral) | Definir % o valor absoluto de tolerancia aceptable |
| **Valor considerado oficial** | **NO definido** (se guardan ambos, ninguno marcado "oficial") | ¿Manda el medido por topografía o el reportado? |
| **Responsable de atender diferencias** | `responsible_name` es quien mide, no quien concilia diferencias | Definir rol que resuelve discrepancias fuera de tolerancia |
| **Regla para corregir mediciones** | edición directa del registro (sin reapertura/versión) | Definir si la corrección requiere autorización + versión auditable |

→ Registrado en `business-decisions-required.md` #2.

## 4. Estado de resultado

**IMPLEMENTADO CON DEFECTOS + BLOQUEADO POR DEFINICIÓN DE NEGOCIO.** El motor de conciliación calcula y persiste, pero (a) vincula a nivel de turno y no de asignación, y (b) la semántica oficial (fórmula/tolerancia/valor oficial) no está definida, por lo que **no puede certificarse** como fuente de verdad topográfica.
