# MINE OS — Validación de Dashboards y KPIs (Fase 16)

**Agregadores:** `OperationsReportingAggregator`, `PayrollReportingAggregator`, `SupplyChainReportingAggregator`, `ComplianceReportingAggregator` · **Widgets:** `OperationsOverview`, `ShiftStatusChart`, `ExtendedModulesOverview` · **Export:** `ReportingConsoleController` (CSV/PDF). **Pruebas:** `OperationsReportingTest`, `ReportingConsoleTest`.

## 1. KPIs operativos — trazables al dato real

Todos los KPIs se calculan **en vivo** desde la BD (sin caché) vía `withCount()` y agregaciones. Fuente y fórmula documentadas:

| KPI | Fuente | Fórmula | Filtros | Incluye / Excluye |
|-----|--------|---------|---------|-------------------|
| Total shifts | `shifts` | `count()` | status, front_id, date_from/to, evidence_gaps | Incluye todos los turnos del filtro |
| Closure rate | `shifts` | `round(closed / total × 100)` | idem | 0 si no hay turnos |
| Open / Closed | `shifts.status` | `count where status` | idem | — |
| Segments | `shift_segments` | `sum(segments_count)` | idem | — |
| Blasting reports | `shift_blasting_reports` | count de turnos con reporte | idem | — |
| Haulage records | `haulage_records` | `sum(haulage_records_count)` | idem | — |
| Topography links | pivote | `sum(topography_conciliations_count)` | idem | — |
| Productions / Incidents / Evidences | respectivas | `sum(*_count)` | idem | — |
| **Evidence gap** | incidents/evidences | `Σ max(0, incidents − evidences)` | idem | nunca negativo |
| Approved reviews | `shift_validations` | count `decision='approved'` | idem | — |
| Productivity (por métrica/unidad) | `shift_productions ⨝ shifts` | SUM/AVG(quantity) group by metric,unit | shiftIds del filtro | — |

**Drill-down:** `frontSummary` desglosa por frente; `trend` por día. **Periodos/fechas:** filtros `date_from`/`date_to` con `whereDate` sobre `created_at`.

## 2. Correspondencia gráfica ↔ datos

`ReportingConsoleTest::reporting console filters and exports csv` verifica que los filtros aplican y el CSV se genera. Los widgets consumen el mismo agregador que la vista, por lo que gráfica y tabla comparten fuente (sin divergencia). `trendPeak = max(1, max(productions))` escala la gráfica sin división por cero.

## 3. Observaciones / gaps

| Ítem (Fase 16) | Estado |
|----------------|--------|
| Fuente de cada indicador | ✅ documentada (arriba) |
| Fórmula | ✅ trazable en código |
| Filtros | ✅ status/front/fechas/evidence_gap |
| Drill-down | ✅ por frente y por día |
| **Zona horaria** | ⚠ agrupa por `created_at->toDateString()` en TZ del servidor; sin normalización a TZ de sitio (ver QA-F30) |
| **Cache** | sin caché — siempre en vivo. "Última actualización" = ahora. Bien para exactitud; costo por request en históricos grandes (P3) |
| Flujos atrasados | parcial: `evidence_gap` visible; atraso de reportes (deadline) no está en el KPI de reporting, solo en notificaciones |
| Registros cerrados/duplicados | closure_rate cuenta cerrados; sin doble conteo detectado |
| Exportaciones | CSV + PDF (dompdf) |
| Restricciones de Dirección | por permiso `reporting.operations.view` |

### QA-F30 (P2) — Zona horaria no normalizada
Los cortes por día (`trend`, filtros `whereDate`) usan la TZ del servidor. Turnos nocturnos cruzando medianoche pueden caer en el "día" equivocado según la TZ configurada. La Fase 16/17 pide manejo explícito de TZ y cambio de horario. **Decisión:** definir TZ oficial de operación (America/Denver por defecto en docs, pero el sitio minero puede ser otra). Registrado en `business-decisions-required.md` #10.

## 4. KPIs de otros dominios
- **Prenómina:** `PayrollReportingAggregator` — cola de firmas (pendientes/firmadas), totales de bonos. Trazable a `payroll_acknowledgements`/`payroll_bonuses`.
- **Abasto:** `SupplyChainReportingAggregator` — bloqueos por etapa (`currentBlockerStage`). Trazable a `purchase_requests`.
- **Cumplimiento:** `ComplianceReportingAggregator` — pláticas, onboarding, vínculos topográficos.

## 5. Estado de resultado

**IMPLEMENTADO + PROBADO.** KPIs operativos trazables al dato con fórmulas claras y filtros funcionales. Gaps: normalización de zona horaria (P2) y ausencia de caché para históricos grandes (P3). Sin invención de KPIs.
