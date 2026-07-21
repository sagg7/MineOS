# MINE OS — Resultados de Línea Base (QA)

**Fecha:** 2026-07-16 · **Comando:** `php artisan test` (PHPUnit 12.5, BD SQLite `:memory:`)

## 1. Baseline inicial (antes de la auditoría)

| Métrica | Valor |
|---------|-------|
| Suites | Architecture, Unit, Feature, Integration |
| Archivos de prueba | 38 |
| **Resultado** | **120 passed / 0 failed** |
| Aserciones | 527 |
| Duración | ~66 s (primera corrida en frío) |

**Conclusión de baseline:** el proyecto llega a la auditoría con la suite existente **100 % verde**. Cobertura previa concentrada en: auth, captura de turnos (API), consolas web Filament, reporting agregado, workflow extendido (compras, ambiental, prenómina, consumos, deadlines) y config de seguridad.

## 2. Estado tras la auditoría (fixes + suite QA nueva)

| Métrica | Valor |
|---------|-------|
| **Resultado** | **140 passed / 0 failed** |
| Aserciones | 560 |
| Duración | ~14 s (caché tibia) |
| Pruebas nuevas QA | 20 (carpeta `tests/Feature/Qa/`) |

Las 20 pruebas nuevas ejecutan flujos reales contra API + BD + comando de consola. Ninguna prueba existente se rompió con los fixes.

## 3. Suite QA agregada (`tests/Feature/Qa/`)

| Archivo | Fase | Qué ejecuta | Estado |
|---------|------|-------------|--------|
| `BlastingReportBusinessRulesTest` | 5 | Reglas de barrenación vía API (loaded≤blast, fired⇒loaded>0) | PASS (tras fix) |
| `WorkflowReminderIdempotencyTest` | 7/17/20 | Comando de deadlines 2× → 1 sola alerta | PASS (tras fix) |
| `ProcurementGateTest` | 10 | Gate $25k en frontera, order/receive, umbral configurable | PASS |
| `WarehouseConsumptionAllocationTest` | 13 | Invariante suma_distribuciones = total | PASS |
| `PermissionEnforcementApiTest` | 3/19 | 401/403 backend, IDOR evidencia, conflicto por revisión 409 | PASS |

## 4. Evidencia de estado ROJO → VERDE (defecto-antes-de-corregir)

Cumpliendo la regla "registra una prueba fallida antes de corregir", se capturó el estado ROJO:

```
FAIL  Tests\Feature\Qa\BlastingReportBusinessRulesTest
  ⨯ loaded holes cannot exceed drilled holes   Expected 422 but received 201
  ⨯ fired requires at least one loaded hole     Expected 422 but received 201
FAIL  Tests\Feature\Qa\WorkflowReminderIdempotencyTest
  ⨯ overdue shift reminder is not duplicated    Failed asserting that 2 is identical to 1
```

Tras aplicar los fixes (`StoreShiftBlastingReportRequest` + guarda de modelo `ShiftBlastingReport`; `WorkflowNotifier` deduplicate), las mismas pruebas pasan a VERDE. Detalle en `EXECUTIVE-SUMMARY.md` §Bugs corregidos.

## 5. Cómo reproducir

```bash
cd mining-erp-backend
php artisan test                          # suite completa (140)
php artisan test tests/Feature/Qa         # solo la batería de la auditoría (20)
php artisan test --filter=BlastingReport  # un caso específico
```

## 6. Advertencias sobre la línea base

- La suite corre en `:memory:` (SQLite). Diferencias de motor con producción (MySQL/Postgres) **no** están cubiertas: comportamiento de `decimal`, locking, índices únicos parciales y zonas horarias pueden variar. Ver `release-risk-register.md`.
- No hay pruebas E2E de navegador (Playwright) ni de regresión visual en el repo. Ver `EXECUTIVE-SUMMARY.md` §Fase 15.
- Cobertura de la app **Flutter** no se ejecutó en esta corrida (fuera de alcance de tiempo; el foco fue backend + API + web).
