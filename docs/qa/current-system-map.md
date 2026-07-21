# MINE OS — Mapa del Sistema (QA)

**Fecha de auditoría:** 2026-07-16 · **Entorno:** local (Windows 11 + Laravel Herd) · **Rama:** `main`

> Este documento describe el sistema **tal como está construido**, no como lo describen las guías previas. Donde la guía funcional (`GUIA_FUNCIONAL_Y_PRUEBAS_MANUALES.md`) quedó desactualizada, se anota.

## 1. Arquitectura y stack

| Capa | Tecnología | Versión detectada |
|------|-----------|-------------------|
| Backend | Laravel Framework | 13.18.0 |
| Panel admin/UI web | Filament | 5.6.7 |
| Auth API | Laravel Sanctum | ^4.0 |
| PDF export | barryvdh/laravel-dompdf | ^3.1 |
| Runtime PHP | PHP (Herd) | 8.4.21 (composer platform fijado a 8.3.31) |
| Base de datos | SQLite | `mining-erp-backend/database/database.sqlite` |
| Colas / Cache / Sesión | driver `database` | (no Redis) |
| Correo | `MAIL_MAILER=log` | simulado — no envía correos reales |
| Mobile | Flutter | `mining-erp-mobile/` (no auditado en esta corrida) |

**Superficies de ejecución:**
- **Web/UI:** Panel Filament en `/admin` (login `/admin/login`). Rutas `/operations/*`, `/reporting/*`, `/system/*` redirigen a páginas/recursos Filament.
- **API v1:** `/api/v1/*` (Sanctum). Consumida por la app Flutter.
- **Enlace público:** `/payroll/acknowledgements/{token}` (firma de prenómina sin login).

## 2. Comandos (verificados)

```bash
# Setup (dir: mining-erp-backend)
composer install
cp .env.example .env         # ya existe .env local
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force

# Ejecutar app
php artisan serve --host=127.0.0.1 --port=8000

# Motor de SLA / recordatorios (NO es un job en cola; es un comando programado hourly)
php artisan mineos:process-workflow-deadlines

# Suite de pruebas (BD :memory:, aislada del dev)
php artisan test
```

Scheduler: `routes/console.php` registra `Schedule::command(ProcessWorkflowDeadlines::class)->hourly();`. Requiere que `php artisan schedule:work` (o cron) esté activo — **si nadie corre el scheduler, no hay recordatorios ni escalaciones**.

## 3. Autenticación, roles y permisos

- **Modelo RBAC data-driven:** tablas `roles`, `permissions`, `permission_role`, `role_user`. ~150 permisos sembrados (`DatabaseSeeder`).
- **Enforcement API:** middleware `permission:<name>` por ruta (`routes/api.php`).
- **Enforcement UI:** cada uno de los 32 Resources Filament define `canViewAny/canCreate/canEdit/canDelete` consultando `hasPermission()` (backend, no solo ocultar botón).
- **Acceso al panel:** `User::canAccessPanel()` = activo + ≥1 permiso. Cualquier usuario activo con algún permiso entra a `/admin`; la granularidad la aplica cada Resource.
- **Usuarios sembrados:** `admin@mining-erp.test` / `password` (rol `admin`, todos los permisos) y `inactive@mining-erp.test` (rol `shift-supervisor`, inactivo).
- **Roles sembrados:** SOLO `admin` y `shift-supervisor`. Los ~13 roles operativos del negocio (Residente, Topografía, Nómina, Compras, Almacén, Seguridad, Medio Ambiente, Dirección, Auditor…) **no están configurados** (ver `role-permission-matrix.md`).
- **MFA:** `config/security.php` declara `require_mfa_for_admins => true` pero **no hay implementación MFA** (login de un solo factor). Ver `security-review.md`.

## 4. Módulos (código real)

`app/Modules/` (modular monolith):

| Módulo | Modelos clave | Propósito |
|--------|---------------|-----------|
| **Operations** | Shift, ShiftSegment, ShiftIncident, ShiftEvidence, ShiftProduction, ShiftBlastingReport, HaulageRecord/HaulageLine, AdvanceMeasurement, ShiftValidation, ShiftFront, ShiftCrew, ShiftIncidentCategory | Turnos, asignaciones (segmentos), barrenación, acarreo (scoop/bajo perfil), validación |
| **Topography** | TopographyConciliation | Conciliación avance reportado vs. medido |
| **Payments** | OperationalPayment, PayrollPeriod, PayrollRun, PayrollRunLine, PayrollBonus, PayrollAcknowledgement, PayrollRateRule | Prenómina, bonos, firma, autorización a Dirección |
| **Purchasing** | PurchaseRequest | Requisición→OC→recepción con gate de gerencia |
| **Warehouse** | WarehouseRequisition, SupplyItem, WarehouseConsumptionAllocation | Catálogo insumos, requisiciones, distribuciones de consumo |
| **Assets** | EquipmentConsumption | Consumos por equipo con distribuciones |
| **Environment** | EnvironmentalFinding | Hallazgos ambientales (abrir/cerrar/reabrir) |
| **Compliance** | (Aggregator) Employee, EmployeeDocument, SafetyTalk, TrainingSession | Expediente, pláticas, capacitaciones |
| **SupplyChain** | (Aggregator) | Reporte de abasto por etapa |

## 5. Jobs, eventos, notificaciones, auditoría

- **Jobs en cola:** **ninguno** (`app/Jobs` no existe). Toda la lógica es síncrona o vía comando programado.
- **Motor de deadlines/SLA:** `app/Console/Commands/ProcessWorkflowDeadlines.php` (recordatorio de turno faltante + firma de prenómina). Se ejecuta `hourly`.
- **Notificaciones:** `WorkflowNotifier` → tabla `workflow_notifications` (in-app) + `WorkflowEmailNotification` (mailer=log). No hay WhatsApp/SMS real — los canales `whatsapp_link`/`internal_link` solo generan un enlace; el envío es simulado.
- **Auditoría estructurada:** `OperationalEventRecorder` → tabla `operational_events` (event, module, actor, request_id, context JSON, occurred_at). Consumida por `AuditTrail` (web).
- **Logs:** `X-Request-Id` en cada respuesta; `request_id` en contexto de log. Consola `SystemLogBoard` parsea `storage/logs/laravel*.log`.

## 6. Dashboards / reporting

Páginas Filament: `OperationsReporting`, `PayrollReporting`, `SupplyChainReporting`, `ComplianceReporting`, `ValidationBoard`, `ConflictMonitor`, `AuditTrail`, `SecurityCenter`, `SystemLogBoard`, `ActionCenter`, `NotificationsInbox`. Widgets: `OperationsOverview`, `ShiftStatusChart`, `ExtendedModulesOverview`. Agregadores en `Support/*ReportingAggregator`.

## 7. IA e integraciones externas

- **IA:** No se detectó ninguna función de IA/LLM en el backend (sin SDK Anthropic/OpenAI, sin llamadas a modelos, sin prompts). El "con IA" del enunciado del producto **no está implementado en el backend auditado**. Ver `EXECUTIVE-SUMMARY.md`.
- **Integraciones externas:** ninguna activa (correo = log; sin WhatsApp/SMS/pasarelas). Todo simulado, adecuado para staging.

## 8. Desviaciones vs. guía previa

- La guía describe MINE OS como "captura de turnos + reporting". El sistema real es **mucho más amplio**: prenómina completa, compras con gate, ambiental, seguridad/expediente, consumos, topografía, políticas de deadline. La guía funcional está desactualizada respecto al alcance actual.
- La guía menciona "Centro de conflictos", "Auditoría" y "Catálogos" como módulos web propios; en el build actual son páginas/recursos Filament bajo `/admin`.
