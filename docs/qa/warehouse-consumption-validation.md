# MINE OS — Validación de Consumos de Almacén (Fase 13)

**Modelos:** `EquipmentConsumption`, `WarehouseConsumptionAllocation` · **UI:** `EquipmentConsumptionResource` · **Pruebas:** `WarehouseConsumptionAllocationTest` (nuevo), `ExtendedModuleWorkflowTest`.

## 1. Invariante central (IMPL + PROBADO)

`cantidad_retirada = Σ distribuciones`, con destino obligatorio y cantidad > 0. Enforced por `EquipmentConsumption::assertValidAllocations()`:

| Caso | Resultado | Prueba |
|------|-----------|--------|
| 100 = 40 + 60 | acepta | ✅ |
| 100 ≠ 40 + 50 (suma menor) | rechaza | ✅ |
| 100 ≠ 70 + 60 (suma mayor) | rechaza | ✅ |
| distribución en 0 o negativa | rechaza | ✅ |
| destino sin referencia | rechaza | ✅ |
| lista de distribuciones vacía | rechaza | ✅ |
| varios frentes | acepta (ejemplo 40/60) | ✅ ExtendedModuleWorkflowTest |

Campos manejados: artículo (`supply_name`), equipo (`equipment_name`), cantidad, unidad, frente, proyecto (front_id), responsable (`created_by`), destinos+distribuciones, notas, timestamps, evidencia (`evidence_notes`).

## 2. Casos de la Fase 13

| Caso | Estado | Nota |
|------|--------|------|
| Suma exacta / menor / mayor | ✅ probado | |
| Cantidad negativa / cero | ✅ rechaza (qty>0 por distribución; total via UI) | |
| Stock insuficiente | ⚠ **no validado** — no hay verificación de existencia contra `supply_items` |
| Artículo inactivo | ⚠ **no validado** — `supply_name` es texto libre, no FK a `supply_items` |
| Unidad incompatible | ⚠ no validado (unit es texto libre) |
| Destino obligatorio faltante | ✅ rechaza |
| Equipo inexistente | ⚠ `equipment_name` texto libre, no catálogo |
| Doble clic / salida repetida | ⚠ sin idempotencia por token/clave |
| Cancelación / reversión | ⚠ **no hay reversión auditable** modelada |
| Edición posterior | permitida sin restricción de cierre |
| Actualización de inventario | ❌ **no descuenta stock** — no hay libro de inventario/kardex |

## 3. Gaps relevantes

### QA-F20 (P1) — No hay contabilidad de inventario real
`equipment_consumptions` registra la **salida** pero **no descuenta existencias** de ningún saldo de almacén. `supply_items` es solo catálogo (code/name/unit/category), sin campo de stock ni movimientos. La Fase 13 pide "Existencia", "Stock insuficiente", "Actualización de inventario" — **no implementado**. Los consumos son un registro documental, no un control de inventario.
- **Impacto:** no se puede prevenir sobre-consumo ni conocer saldo; los reportes de inventario no reflejan salidas.
- **Estado:** **PARCIAL / NO IMPLEMENTADO** (control de inventario). Requiere modelo de kardex → decisión de alcance.

### QA-F21 (P2) — Reversión auditable ausente
La Fase 13 exige: *"Una salida confirmada debe corregirse mediante reversión auditable, evitando modificaciones silenciosas."* Hoy el registro se **edita/borra** directamente (Filament) sin reversión ni versión. Gap de auditoría de correcciones.

### QA-F22 (P2) — Artículo/equipo como texto libre
`supply_name`/`equipment_name` no son FK a catálogos → no se valida activo/existente. Permite typos y datos inconsistentes que rompen reportes agregados.

## 4. Seguridad — Fórmulas maliciosas en exportaciones (Fase 13)
Los campos de texto libre (`notes`, `evidence_notes`, `destination_reference`) pueden contener `=cmd()`/`+`/`-`/`@` que Excel interpreta como fórmula (CSV injection) al exportar. Ver `security-review.md` §CSV — **pendiente de verificar/neutralizar** la exportación CSV de reporting.

## 5. Estado de resultado

**IMPLEMENTADO + PROBADO** (invariante de distribución) **/ PARCIAL** (sin control de inventario ni reversión auditable). El "consumo" es documental, no transaccional sobre stock.
