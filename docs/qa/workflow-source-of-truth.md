# MINE OS — Fuente de Verdad de los Flujos (QA)

**Pregunta de la Fase 1.5:** ¿de dónde provienen los flujos cargados? **Respuesta: del CÓDIGO**, no de una base de datos de definiciones ni de un motor de workflow configurable.

## 1. Naturaleza de los flujos

MINE OS **no tiene un "workflow engine" con definiciones cargables** (no hay JSON/YAML de estados, ni tabla `workflow_definitions`, ni BPMN). Los flujos están **codificados** como:

- **Máquinas de estado implícitas** en métodos de modelo (`PurchaseRequest::order/receive/cancel/approve`, `PayrollRun::approveForDirection/authorize`, `EnvironmentalFinding::closeFinding/reopen`, `Shift::close`…).
- **Guards de transición** en controladores/FormRequests (`ShiftController`, `EnsureShiftRevisionMatches`).
- **Efectos secundarios** disparados por Eloquent model events (`booted()::saving/created`) y por el comando `ProcessWorkflowDeadlines`.
- **Autorización** por middleware de ruta (API) y `canX()` en Resources (UI).

Lo único **parametrizable en datos** es:

| Configurable en datos | Dónde | Sembrado por |
|-----------------------|-------|--------------|
| Políticas de deadline (umbral horas, recordatorio) | tabla `workflow_deadline_policies` | migración `2026_06_26_120000` |
| Reglas de tarifa de prenómina | tabla `payroll_rate_rules` | `DatabaseSeeder` |
| Catálogos (frentes, cuadrillas, categorías) | tablas `shift_fronts/crews/incident_categories` | `DatabaseSeeder` |
| Roles y permisos | tablas `roles/permissions` | `DatabaseSeeder` |
| Umbral de compra | `config/purchasing.php` (nuevo) + env | — (default 25000) |

**Implicación de QA:** un flujo se prueba ejecutando el **código** de esa versión del repo. No existe un artefacto de definición separado que versionar; la "definición" es el commit de Git.

## 2. Exportación sanitizada de definiciones cargadas

Como no hay definiciones en datos, la "exportación" son los **artefactos de código** que definen cada flujo. Inventario en `workflow-inventory.md`. Datos de configuración sembrados (sanitizados, sintéticos):

- **Frentes:** FR-01 (Norte), FR-02 (Sur), FR-03 (Planta).
- **Cuadrillas:** CREW-NORTE, CREW-SUR, CREW-MANTTO.
- **Categorías de incidencia:** safety (sensible por defecto), operations, maintenance.
- **Políticas de deadline:** `missing_shift_report` (umbral 20 h), `unsigned_payroll_acknowledgement` (recordatorio 12 h).
- **Reglas de tarifa:** FR-01/CREW-NORTE loads@75+bono50, FR-02/CREW-SUR loads@70+bono45, MANTTO hours@20+bono60.

Ninguno contiene datos reales/PII de producción.

## 3. Versión / hash de cada definición probada

Como la definición vive en código, el identificador reproducible es el **hash del archivo fuente** en el momento de la prueba. Regenerar con:

```bash
cd mining-erp-backend
git rev-parse HEAD                       # commit auditado
# Hash por archivo de flujo (ejemplo):
git hash-object app/Modules/Purchasing/Models/PurchaseRequest.php
git hash-object app/Console/Commands/ProcessWorkflowDeadlines.php
git hash-object app/Http/Requests/Operations/StoreShiftBlastingReportRequest.php
```

> Recomendación operativa: al certificar un release, guardar `git rev-parse HEAD` + salida de `php artisan about` como sello de la versión probada. La auditoría se ejecutó sobre el árbol de trabajo derivado del commit `74bf6fc` con los fixes de esta corrida aplicados (ver `EXECUTIVE-SUMMARY.md` §Archivos modificados).

## 4. Base de datos de la corrida

- **Dev:** `mining-erp-backend/database/database.sqlite` (datos sintéticos preexistentes; **preservados**). Se aplicaron 2 migraciones **aditivas** pendientes (`refine_topography_and_supply_chain_workflows`, `add_weekly_configuration_to_payroll_periods`) y `db:seed` idempotente. No se ejecutó `migrate:fresh` ni se borró información.
- **Test:** SQLite `:memory:` (efímera, recreada por `RefreshDatabase`).
