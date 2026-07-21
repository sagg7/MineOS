# MINE OS — Resumen Ejecutivo de Auditoría QA

**Fecha:** 2026-07-16 · **Auditor:** QA Architect (backend + API + web) · **Entorno:** local/staging, datos sintéticos, sin producción · **Commit base:** `74bf6fc` + fixes de esta corrida.

---

## 1. Recomendación: 🟡 CONDITIONAL GO (piloto acotado)

MINE OS es un **modular monolith Laravel 13 + Filament 5 maduro y bien probado** (140/140 pruebas verdes). El motor de cada flujo funciona y el RBAC se aplica en el backend. **No es un NO-GO** porque no hay defectos que corrompan datos ni brechas críticas explotables en el uso previsto (single-tenant, staging).

**No es GO pleno** porque la **certificación operativa depende de 15 decisiones de negocio sin resolver** (prenómina jueves–martes, fórmula/tolerancia topográfica, IVA/compras divididas, escalación de SLA) y de **2 gaps P1 de seguridad/arquitectura** (MFA no implementada; sin aislamiento multi-mina).

**Condiciones para el piloto:**
1. Resolver decisiones de negocio **P1**: periodo de prenómina (#1) y fórmula/tolerancia topográfica (#2). Sin esto, prenómina y topografía **no pagan/certifican**.
2. Definir y sembrar los roles operativos (hoy solo `admin` + `shift-supervisor`).
3. Decisión sobre MFA: implementarla o aceptar formalmente el riesgo para el piloto.
4. Confirmar alcance **single-mina** para el piloto (no hay aislamiento multi-sitio).

**Antes de producción plena:** cerrar las 15 decisiones, MFA, aislamiento multi-mina (si aplica), reversión auditable de consumos, control de inventario, expiración de token de firma, neutralización CSV, cobertura E2E/visual.

---

## 2. Qué se hizo realmente (ejecución, no solo inspección)

- **Línea base:** suite existente ejecutada → **120/120 verde**.
- **20 pruebas QA nuevas** que ejecutan flujos reales contra **API + BD + comando de consola** (`tests/Feature/Qa/`).
- **3 defectos técnicos corregidos** con el ciclo obligatorio *prueba-fallida-primero → fix → prueba-verde*.
- **App levantada** (`php artisan serve`) y verificada en navegador: health API `{"status":"ok"}`, login Filament renderiza con todos los assets (200) y Livewire cargado.
- **Suite final: 140/140 verde**, sin regresiones.

> Limitación honesta: el **submit de Livewire no se disparó** en el navegador headless de esta sesión, por lo que la navegación autenticada por UI no se recorrió clic-a-clic. La ejecución autenticada está cubierta por las pruebas feature (que sí autentican y golpean las páginas Filament, p. ej. `FilamentPanelTest`). No se configuró Playwright (ver §Fase 15).

**Calidad de código:** `vendor/bin/pint` (formato) queda limpio en los archivos modificados. `vendor/bin/phpstan` (nivel 7) reporta **489 errores pre-existentes** en todo el proyecto (mayormente `property.notFound` de propiedades Eloquent sin anotar y `missingType.generics` en relaciones) — deuda de tipos previa a esta auditoría, no bugs de runtime. Los 6 archivos de producción que modifiqué **no agregaron ningún error nuevo** (verificado archivo por archivo). Se registra como QA-F32 (P3): el gate `composer analyse` está rojo de base.

---

## 3. Bugs encontrados y CORREGIDOS (con evidencia)

| ID | Sev | Defecto | Prueba (roja→verde) | Fix |
|----|-----|---------|---------------------|-----|
| QA-F01 | P1 | Barrenación aceptaba `cargados > realizados` y `disparado` sin cargados | `BlastingReportBusinessRulesTest` (201→422) | `StoreShiftBlastingReportRequest` (`lte` + `withValidator`) + guarda de modelo `ShiftBlastingReport::assertConsistentCounts()` + claves i18n |
| QA-F02 | P1 | Recordatorio de turno faltante se duplicaba cada corrida horaria | `WorkflowReminderIdempotencyTest` (2→1) | `WorkflowNotifier` param `deduplicate` + `ProcessWorkflowDeadlines` lo activa |
| QA-F03 | P2 | Umbral de compra $25k hardcodeado | `ProcurementGateTest::threshold_is_configurable` | `config/purchasing.php` + `PurchaseRequest::managementApprovalThreshold()` |

**Evidencia RED capturada** (antes del fix), reproducible: ver `baseline-results.md` §4.

## 4. Bugs/gaps ENCONTRADOS y NO corregidos (por diseño de la política)

Se documentan y NO se tocan porque son (a) decisiones de negocio ambiguas o (b) cambios arquitectónicos que requieren aprobación. Detalle en `release-risk-register.md`:

- **P1:** MFA no implementada (QA-F06) · Topografía concilia encabezado no asignación (QA-F04) · Turno sin reapertura autorizada (G-02) · Roles operativos no configurados (QA-F09) · Sin control de inventario (QA-F20) · Sin vigencias de expediente (QA-F23).
- **P2:** Sin aislamiento multi-mina (QA-F08) · Doble-vínculo topográfico (QA-F05) · SLA sin escalación (QA-F07/G-05) · Transición ilegal desde terminal en compras (G-01) · SoD no forzada · Token de firma sin expiración (QA-F31) · Recepción parcial no modelada · Reversión de consumo no auditable (QA-F21).
- **P3:** N+1 en notificador (QA-F10) · remember-me forzado (QA-F11) · CSV sin neutralización global (QA-F13) · sin E2E/visual (QA-F14) · IA no implementada (QA-F15).

## 5. Estados de resultado por flujo (Fase 22)

| Flujo | Estado de implementación | Ejecución técnica |
|-------|--------------------------|-------------------|
| WF-01 Turno (alta/cierre) | IMPLEMENTADO Y PROBADO | PASS |
| WF-02 Captura (prod/inc/evidencia) | IMPLEMENTADO Y PROBADO | PASS |
| WF-03 Barrenación | IMPLEMENTADO Y PROBADO (tras fix) | PASS |
| WF-04 Scoop/Bajo perfil | PARCIAL | PASS WITH OBSERVATIONS (destinos sin definir) |
| WF-05 Validación de turno | IMPLEMENTADO Y PROBADO | PASS |
| WF-06 Topografía | IMPLEMENTADO CON DEFECTOS + BLOQUEADO POR NEGOCIO | FAIL (arquitectura) / BLOCKED (fórmula) |
| WF-07 Prenómina | IMPLEMENTADO CON DEFECTOS + BLOQUEADO POR NEGOCIO | PASS WITH OBSERVATIONS / BLOCKED (jueves–martes) |
| WF-08 Compras | IMPLEMENTADO Y PROBADO + BLOQUEADO POR NEGOCIO | PASS / BLOCKED (IVA, splitting) |
| WF-09 Consumos almacén | PARCIAL (sin inventario) | PASS (invariante) WITH OBSERVATIONS |
| WF-10 Ambiental | IMPLEMENTADO Y PROBADO / PARCIAL (alcance) | PASS WITH OBSERVATIONS |
| WF-11 Seguridad/Expediente | PARCIAL (sin vigencias) | PASS WITH OBSERVATIONS |
| WF-12 Deadlines/SLA | IMPLEMENTADO Y PROBADO (tras fix) / PARCIAL (escalación) | PASS WITH OBSERVATIONS |
| Roles y permisos | IMPLEMENTADO (motor) / BLOQUEADO POR CONFIG | PASS (enforcement) / BLOCKED (roles) |
| Aislamiento multi-mina | NO IMPLEMENTADO | NOT REACHABLE |
| IA / automatizaciones | NO IMPLEMENTADO | NOT REACHABLE |
| Dashboards / KPIs | IMPLEMENTADO Y PROBADO | PASS WITH OBSERVATIONS (TZ) |

## 6. Fases especiales

- **Fase 17 (Alertas/SLA):** notificaciones in-app + email (log) idempotentes (tras fix); throttle en prenómina. **Gaps:** escalación, "sin destinatario" no registrado. Ver `workflow-graph-findings.md`.
- **Fase 18 (IA):** **No hay IA implementada** en el backend (sin SDK de modelos, sin prompts, sin herramientas de agente). La promesa de producto "plataforma con IA" no está construida aquí. Prompt-injection **no aplica** (no hay IA que la sufra). Si se agrega IA, esta auditoría debe repetirse para ese componente.
- **Fase 20 (Concurrencia):** optimistic locking por revisión (409) probado; doble-cierre bloqueado; deadlines idempotentes. **No** se probó con dos workers reales / locks pesimistas (SQLite no lo reproduce). Riesgo residual de doble-aprobación simultánea → recomendación: locks pesimistas en aprobaciones antes de producción.
- **Fase 15 (E2E/Visual):** **no configurado** en el repo (no hay Playwright). App verificada en navegador a nivel smoke (login renderiza, assets 200, API OK). Recomendación: agregar Playwright + axe para las pantallas críticas antes de producción.

## 7. Archivos modificados en esta auditoría

**Correcciones (código de producción):**
- `app/Http/Requests/Operations/StoreShiftBlastingReportRequest.php` — validación cruzada barrenos.
- `app/Modules/Operations/Models/ShiftBlastingReport.php` — guarda de modelo `assertConsistentCounts()`.
- `app/Shared/Application/WorkflowNotifier.php` — parámetro `deduplicate` + `hasUnreadNotification()`.
- `app/Console/Commands/ProcessWorkflowDeadlines.php` — activa dedupe en recordatorio de turno.
- `app/Modules/Purchasing/Models/PurchaseRequest.php` — umbral configurable.
- `config/purchasing.php` — **nuevo**, umbral de gerencia.
- `lang/es/api.php`, `lang/en/api.php` — mensajes de barrenación.

**Pruebas (nuevas):**
- `tests/Feature/Qa/Concerns/BuildsQaActors.php`
- `tests/Feature/Qa/BlastingReportBusinessRulesTest.php`
- `tests/Feature/Qa/WorkflowReminderIdempotencyTest.php`
- `tests/Feature/Qa/ProcurementGateTest.php`
- `tests/Feature/Qa/WarehouseConsumptionAllocationTest.php`
- `tests/Feature/Qa/PermissionEnforcementApiTest.php`

**Infra/docs:**
- `.claude/launch.json` (raíz) — para levantar el server desde el preview.
- `docs/qa/*.md` — este paquete de auditoría (18 documentos).

**Datos:** se aplicaron 2 migraciones **aditivas** pendientes + `db:seed` idempotente sobre la BD de desarrollo. **No** se ejecutó `migrate:fresh`; datos existentes preservados. **No** hubo deploy/push/merge.

## 8. Riesgos operativos (top 5)

1. **Prenómina paga días incorrectos** si se usa antes de resolver jueves–martes (QA-BD1).
2. **Topografía no certificable** sin fórmula/tolerancia/valor oficial (QA-BD2, QA-F04).
3. **Compras divididas** evaden el gate de gerencia (QA-BD3b) — riesgo de control interno.
4. **MFA ausente** en cuentas admin con RBAC total (QA-F06).
5. **Sin aislamiento multi-mina** — todos ven todo si la operación abarca varios sitios (QA-F08).

## 9. Comandos para reproducir todo

```bash
cd mining-erp-backend
composer install
php artisan migrate --force        # aditivas, preserva datos
php artisan db:seed --force         # idempotente
php artisan test                    # 140/140 (suite completa)
php artisan test tests/Feature/Qa   # 20 pruebas de esta auditoría
php artisan serve --host=127.0.0.1 --port=8000   # app en http://127.0.0.1:8000
php artisan mineos:process-workflow-deadlines    # motor de SLA/recordatorios
```

Credenciales sintéticas: `admin@mining-erp.test` / `password`.

---

**Veredicto final: CONDITIONAL GO.** Base técnica sólida y sin defectos que corrompan datos; el bloqueo es de **definición de negocio** y **configuración de roles/seguridad**, no de ingeniería. Resueltas las condiciones del §1, MINE OS es apto para un piloto acotado a una mina.
