# MINE OS — Matriz de Roles y Permisos (QA)

## 1. Hallazgo central (P1)

El **motor RBAC está implementado y se aplica en backend** (API por middleware `permission:*`; UI por `canViewAny/Create/Edit/Delete` en los 32 Resources Filament). Sin embargo, **solo hay 2 roles configurados** en el seeder:

| Rol sembrado | Permisos |
|--------------|----------|
| `admin` | TODOS (~150) |
| `shift-supervisor` | Subconjunto de captura + vistas operativas (ver seeder) |

Los ~13 roles que el negocio requiere (**Residente, Supervisor, Topografía, Nómina, Empleado, Compras, Almacén, Gerencia, Dirección, Seguridad, Medio Ambiente, Auditor, Administrador**) **no existen como roles**. Los *permisos* granulares para cada función SÍ existen; falta el mapeo rol→permisos. Esto es **configuración incompleta**, no un defecto de código: los roles/permisos se administran desde `/admin` (RoleResource, PermissionResource, UserResource).

> **Consecuencia para la certificación:** no se puede certificar "cada rol ve solo lo suyo" porque los roles operativos no están definidos. **BLOQUEADO por configuración** hasta que negocio defina el mapeo. Abajo se propone un mapeo de referencia.

## 2. Enforcement verificado (backend, no solo UI)

Probado en `tests/Feature/Qa/PermissionEnforcementApiTest.php` y suite base:

| Escenario | Resultado esperado | Verificado |
|-----------|-------------------|-----------|
| Petición sin autenticar a `/api/v1/shifts` | 401 | ✅ |
| Usuario solo-lectura crea turno (`POST /shifts`) | 403 | ✅ |
| Usuario solo-lectura cierra turno | 403 | ✅ |
| Descargar evidencia por turno ajeno (IDOR) | 404 | ✅ |
| Escritura con revisión obsoleta | 409 | ✅ |
| Admin accede a ruta admin | 200 | ✅ (PermissionTest) |
| Gestión de catálogos sin permiso | 403 | ✅ (ShiftCatalogAdminTest) |
| Revisión de validación sin permiso | 403 | ✅ (ShiftValidationReviewTest) |

**"Ocultar un botón no es autorización":** confirmado que el backend rechaza (no solo la UI oculta). Los Resources llaman `hasPermission()` que consulta la BD.

## 3. Matriz CRUD por módulo (permisos existentes en el seeder)

La consola de seguridad (`/system/security`, `SecurityCenter`) enumera módulos con columnas Crear/Leer/Actualizar/Eliminar. Permisos presentes:

| Módulo / Sección | Ver | Crear | Actualizar | Eliminar |
|------------------|-----|-------|------------|----------|
| Usuarios | users.view | users.create | users.update | users.delete |
| Roles | roles.view | roles.create | roles.update | roles.delete |
| Permisos | permissions.view | permissions.create | permissions.update | permissions.delete |
| Turnos | shifts.view | shifts.create | shifts.update | shifts.delete |
| Producciones | productions.view | productions.create | productions.update | productions.delete |
| Incidencias | incidents.view | incidents.create | incidents.update | incidents.delete |
| Evidencias | evidences.view | evidences.create | evidences.update | evidences.delete |
| Validaciones | validations.view | validations.create | validations.update | validations.delete |
| Segmentos | shift_segments.* | ✓ | ✓ | ✓ |
| Mediciones de avance | advance_measurements.* | ✓ | ✓ | ✓ |
| Barrenación | blasting_reports.* | ✓ | ✓ | ✓ |
| Acarreo | haulage_records.* | ✓ | ✓ | ✓ |
| Frentes | catalogs.fronts.* | ✓ | ✓ | ✓ |
| Cuadrillas | catalogs.crews.* | ✓ | ✓ | ✓ |
| Categorías incidencia | catalogs.incident_categories.* | ✓ | ✓ | ✓ |
| Topografía | topography.conciliations.* | ✓ | ✓ | ✓ |
| Pagos operativos | payments.operational.* | ✓ | ✓ | ✓ |
| Reglas de tarifa | payments.rates.* | ✓ | ✓ | ✓ |
| Periodos prenómina | payroll.periods.* | ✓ | ✓ | ✓ |
| Corridas prenómina | payroll.runs.* | ✓ | ✓ | ✓ |
| Firmas prenómina | payroll.acknowledgements.* | ✓ | ✓ | ✓ |
| Equipo y consumos | equipment.consumptions.* | ✓ | ✓ | ✓ |
| Asignaciones de consumo | warehouse.allocations.* | ✓ | ✓ | ✓ |
| Requisiciones | warehouse.requisitions.* | ✓ | ✓ | ✓ |
| Solicitudes de compra | purchases.requests.* | ✓ | ✓ | ✓ |
| Catálogo de insumos | supply.items.* | ✓ | ✓ | ✓ |
| Hallazgos ambientales | environment.findings.* | ✓ | ✓ | ✓ |
| Empleados | employees.* | ✓ | ✓ | ✓ |
| Documentos empleado | employee.documents.* | ✓ | ✓ | ✓ |
| Pláticas de seguridad | safety.talks.* | ✓ | ✓ | ✓ |
| Capacitaciones | training.sessions.* | ✓ | ✓ | ✓ |
| Políticas de deadline | workflow.policies.* | ✓ | ✓ | ✓ |

## 4. Permisos especiales (más allá de CRUD)

| Acción especial (Fase 3) | Permiso presente | Nota |
|--------------------------|------------------|------|
| Iniciar turno | `shift.capture.create` | ✅ |
| Cerrar turno | `shift.capture.close` | ✅ |
| Reabrir turno | — | ❌ no existe (ver G-02) |
| Aprobar / Rechazar / Autorizar (validación) | `shift.validation.review` | ✅ (una sola granularidad para aprobar y rechazar) |
| Firmar (prenómina) | enlace público con token | no es permiso RBAC; es token por empleado |
| Reasignar | — | ❌ no hay permiso de reasignación explícito |
| Agregar bonos | `payroll.runs.*` | ✅ (parte de corridas) |
| Calcular prenómina | `payroll.runs.create` | ✅ |
| Enviar a Dirección | `payroll.runs.update` | ✅ (approveForDirection) |
| Administrar artículos | `supply.items.*` | ✅ |
| Generar orden de compra | `purchases.requests.*` | ✅ |
| Recibir productos | `warehouse.requisitions.*` / purchases | ✅ |
| Registrar consumos | `equipment.consumptions.create` | ✅ |
| Ajustar inventario | — | ❌ no hay ajuste/reversión de inventario explícito |
| Exportar | reporting.*.view (CSV/PDF) | ✅ parcial |
| Administrar flujos | `workflow.policies.*` | ✅ (solo políticas de deadline) |
| Administrar usuarios y permisos | users.* / roles.* / permissions.* | ✅ |

**Gaps de permiso especial:** reabrir turno, reasignar, ajustar inventario, firmar (como rol) — no modelados.

## 5. Mapeo de roles propuesto (REFERENCIA — requiere aprobación de negocio)

> No se sembró automáticamente para no inventar reglas. Propuesta para que negocio valide antes de configurar en `/admin`:

| Rol | Permisos sugeridos (resumen) |
|-----|------------------------------|
| Residente de mina | catálogos.*, shifts.view, validations.*, purchases (approve), reporting.operations.view |
| Supervisor | shift.capture.* (create/close/incident/evidence/production), shifts.view |
| Topografía | topography.conciliations.*, shifts.view, advance_measurements.* |
| Nómina | payroll.*, payments.*, reporting.payments.view |
| Empleado | (sin acceso al panel; firma vía token público) |
| Compras | purchases.requests.*, supply.items.*, warehouse.requisitions.view |
| Almacén | warehouse.*, equipment.consumptions.*, purchases (receive) |
| Gerencia | purchases.requests.update (management gate), reporting.* |
| Dirección | reporting.*, payroll.runs.update (authorize), system.audit.view (solo lectura) |
| Seguridad | safety.talks.*, training.sessions.*, employee.documents.*, incidents.view |
| Medio Ambiente | environment.findings.*, reporting.compliance.view |
| Auditor | *.view + system.audit.view + system.logs.view (solo lectura) |
| Administrador | system.admin (todos) |

## 6. Pruebas de aislamiento cross-tenant

**No ejecutables:** el modelo de datos **no tiene** scoping por mina/proyecto/sitio en las entidades operativas (shifts, fronts, crews son globales). No hay `mine_id`/`site_id`. Por tanto "acceso entre minas/proyectos/áreas" **no aplica** al build actual (single-tenant de facto). Ver QA-F08 en `security-review.md`. Si la operación real abarca varias minas, esto es un **gap arquitectónico P1**.

## 7. Pendientes de negocio para cerrar Fase 3
- Definir y sembrar los 13 roles operativos (mapeo arriba).
- Decidir si `aprobar` y `rechazar` deben ser permisos separados (hoy comparten `shift.validation.review`).
- Modelar `reabrir turno`, `reasignar`, `ajustar inventario` si son requisitos.
- Separación de funciones (SoD): hoy nada impide que quien crea una compra la apruebe si tiene ambos permisos → ver `security-review.md` §SoD.
