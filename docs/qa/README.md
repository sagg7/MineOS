# MINE OS — Paquete de Auditoría QA

Auditoría integral de extremo a extremo de MINE OS (backend Laravel 13 + Filament 5 + API Sanctum). **Empieza por [`EXECUTIVE-SUMMARY.md`](EXECUTIVE-SUMMARY.md).**

## Veredicto: 🟡 CONDITIONAL GO
Base técnica sólida (140/140 pruebas verde). Bloqueos = decisiones de negocio + configuración de roles/MFA, no ingeniería. Detalle en el resumen ejecutivo.

## Comando único para ejecutar todo

```bash
cd mining-erp-backend
php artisan migrate --force && php artisan db:seed --force
php artisan test                    # 140/140
php artisan serve                   # http://127.0.0.1:8000  (admin@mining-erp.test / password)
```

## Índice de documentos

| Doc | Fase | Contenido |
|-----|------|-----------|
| [EXECUTIVE-SUMMARY.md](EXECUTIVE-SUMMARY.md) | — | **Resumen, GO/NO-GO, bugs, estados de resultado, archivos modificados, riesgos** |
| [current-system-map.md](current-system-map.md) | 1 | Stack, módulos, jobs, notificaciones, auditoría, IA/integraciones |
| [baseline-results.md](baseline-results.md) | 1 | Línea base 120→140, evidencia RED→VERDE |
| [workflow-source-of-truth.md](workflow-source-of-truth.md) | 1 | Origen de los flujos (código), hash/versión |
| [release-risk-register.md](release-risk-register.md) | 1 | Registro de riesgos P0–P3 |
| [workflow-inventory.md](workflow-inventory.md) | 2 | 12 flujos: estados, roles, guards, efectos, auditoría |
| [workflow-state-matrix.md](workflow-state-matrix.md) | 2 | Matriz de estados/transiciones + cobertura ejecutada |
| [workflow-graph-findings.md](workflow-graph-findings.md) | 2 | Estados sin salida, transiciones ilegales, alertas sin destinatario |
| [role-permission-matrix.md](role-permission-matrix.md) | 3 | CRUD + permisos especiales, enforcement backend, mapeo de roles |
| [topography-validation.md](topography-validation.md) | 8 | Fórmula, tolerancia, valor oficial (pendientes de negocio) |
| [prepayroll-validation.md](prepayroll-validation.md) | 9 | Cálculo, firma, autorización, periodo jueves–martes |
| [procurement-validation.md](procurement-validation.md) | 10 | Gate $25k, recepción, IVA/splitting |
| [safety-and-employee-files-validation.md](safety-and-employee-files-validation.md) | 11 | Pláticas, expediente, vigencias |
| [environmental-module-validation.md](environmental-module-validation.md) | 12 | Hallazgos, ciclo, alcance ambiental |
| [warehouse-consumption-validation.md](warehouse-consumption-validation.md) | 13 | Distribuciones, inventario, reversión |
| [dashboard-and-kpi-validation.md](dashboard-and-kpi-validation.md) | 16 | KPIs trazables, fórmulas, zona horaria |
| [security-review.md](security-review.md) | 19 | Auth/MFA, IDOR, mass assignment, SQLi, CSV, SoD, concurrencia |
| [business-decisions-required.md](business-decisions-required.md) | 21 | 15 decisiones de negocio que bloquean la certificación |

## Suite de pruebas de la auditoría

`tests/Feature/Qa/` (20 pruebas, ejecutan API + BD + consola):

| Archivo | Verifica |
|---------|----------|
| `BlastingReportBusinessRulesTest` | Reglas de barrenación (fix QA-F01) |
| `WorkflowReminderIdempotencyTest` | Idempotencia de alertas (fix QA-F02) |
| `ProcurementGateTest` | Gate de compra + umbral configurable (fix QA-F03) |
| `WarehouseConsumptionAllocationTest` | Invariante de distribuciones |
| `PermissionEnforcementApiTest` | RBAC backend + IDOR + conflicto de revisión |

```bash
php artisan test tests/Feature/Qa       # solo la batería de la auditoría
```

## Reglas respetadas
Solo local/staging · datos sintéticos · comunicaciones simuladas (mail=log, sin WhatsApp real) · datos existentes preservados (migraciones aditivas, sin `migrate:fresh`) · sin deploy/push/merge · prueba fallida registrada antes de cada corrección · solo se corrigieron defectos técnicos inequívocos · reglas ambiguas registradas como decisiones pendientes.
