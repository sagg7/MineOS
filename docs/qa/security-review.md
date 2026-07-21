# MINE OS — Revisión de Seguridad (Fase 19)

Alcance: backend Laravel + API + Filament. Cada vulnerabilidad confirmada tiene prueba reproducible antes de proponer corrección.

## Resumen

| ID | Sev | Área | Estado |
|----|-----|------|--------|
| QA-F06 | P1 | MFA declarada pero no implementada | Confirmado (documentado) |
| QA-F08 | P1/P2 | Sin aislamiento multi-mina/proyecto/sitio | Confirmado (arquitectura) |
| SoD | P2 | Separación de funciones no forzada | Confirmado |
| QA-F13 | P2/P3 | CSV: sin neutralización de fórmulas (riesgo futuro) | Parcial |
| QA-F31 | P2 | Token de firma de prenómina sin expiración | Confirmado |
| — | — | IDOR/BOLA, mass assignment, authz, SQLi, throttling | **Sin hallazgos** (fortalezas) |

## 1. Autenticación

- **Password:** `Hash::check` (bcrypt), `password` casteado `hashed`. ✅
- **Usuario inactivo:** bloqueado en login web y API. ✅ (probado)
- **Throttling:** `throttle:login` en login web y API. ✅
- **Sanctum:** tokens API; `auth:sanctum` en todas las rutas v1 salvo health/login. ✅
- **QA-F06 (P1) — MFA no implementada.** `config('security.require_mfa_for_admins') = true` pero **no existe código MFA/2FA/TOTP/OTP** (`grep` sin resultados en `app/`). Login es de un solo factor (web `LoginController` + API `AuthController`). El `SecurityConfigTest` solo asserta el valor de config → **falsa sensación de cumplimiento** (QA-F12). Para cuentas admin con RBAC total esto es material.
- **QA-F11 (P3):** `Auth::login($user, remember: true)` fuerza remember-me ignorando el checkbox.

## 2. Autorización (RBAC) — FORTALEZA

- API: middleware `permission:*` por ruta. UI: `canX()` en los 32 Resources. Probado backend-enforced (`PermissionEnforcementApiTest`): 401 sin auth, 403 sin permiso.
- "Ocultar botón ≠ autorización": confirmado que el backend rechaza.

## 3. IDOR / BOLA — FORTALEZA (con excepción arquitectónica)

- **Object ownership:** `ShiftController::ensureEvidenceBelongsToShift` (404 si evidencia no es del turno), `closeSegment` valida `segment.shift_id === shift.id`, `relinkEvidence`/`storeEvidence` validan que la incidencia sea del mismo turno. Probado: descarga de evidencia por turno ajeno → 404.
- **QA-F08 (P1/P2) — Sin multi-tenancy.** No hay `mine_id`/`site_id`/`project_id` en shifts/fronts/crews. Un usuario con `shift.capture.view` ve **todos** los turnos de **todas** las minas. No hay forma de aislar por sitio/proyecto/área. Si la operación es multi-mina, cualquier usuario cruza fronteras por diseño. **BOLA a nivel de tenant no prevenible** sin rediseño. `payroll_periods`/`employees` sí tienen `project_code` pero no se usa como frontera de seguridad.

## 4. Mass assignment

- Modelos usan `$fillable` explícito. `Shift` incluye `status`/`closed_by` en fillable, **pero** el alta pasa por `StoreShiftRequest` (no incluye `status`) y `CreateOperationalShift`; el cierre usa `forceFill` controlado. No se detectó ruta que permita al cliente setear `status`/`closed_by` arbitrariamente. ✅
- `User` usa atributo `#[Fillable]` con `is_active` — la gestión de usuarios está tras `users.*`/`system.admin`. Revisar que el formulario Filament de usuario no exponga `is_active` a roles no-admin (mitigado por `canX`).

## 5. Inyección SQL / XSS / CSRF

- **SQLi:** consultas vía Eloquent/Query Builder con binding. `selectRaw`/`orderByRaw` en `OperationsReportingAggregator` y `WorkflowNotifier` usan **literales estáticos** (no interpolan input de usuario). ✅ Sin hallazgos.
- **XSS:** Blade escapa por defecto; Filament sanitiza. No se auditó cada vista, pero no se detectó `{!! !!}` con input crudo en las revisadas.
- **CSRF:** rutas web bajo middleware `web` (token CSRF de Laravel). API stateless con Sanctum token. ✅
- **CORS:** no se revisó config de CORS en detalle → verificar `config/cors.php`/allowed origins antes de exponer API pública (P3).

## 6. Exportaciones — Fórmulas maliciosas (CSV injection)

**QA-F13 (P2/P3):** `ReportingConsoleController::streamCsv` usa `fputcsv` **sin neutralizar** caracteres iniciales de fórmula (`= + - @`). En el export **actual** los campos son constrained (códigos de frente "machine-safe", enums de metric/unit, números, fechas) → **riesgo práctico bajo hoy**. Pero **no hay helper global de neutralización**, por lo que cualquier export futuro que incluya texto libre (`notes`, `justification`, `description`, `destination_reference`) sería vulnerable a ejecución de fórmula en Excel.
- **Recomendación:** prefijar `'` (apóstrofo) o `\t` a valores que empiecen con `= + - @` en todo export CSV. No auto-corregido porque el export actual no expone texto libre y la corrección ideal es un helper transversal (cambio de diseño menor).

## 7. Separación de funciones (SoD)

**P2:** Nada impide que un usuario con permisos combinados **cree y apruebe su propia solicitud** de compra, o **valide un turno que creó**. `PurchaseRequest::approve()` no verifica que `approved_by != requested_by`. La Fase 3 exige "Aprobación de solicitudes propias" como caso a bloquear. → Decisión de negocio sobre SoD (business-decisions #7). No implementado.

## 8. Sesiones, tokens, secretos

- Sesión regenerada tras login (`session()->regenerate()`), invalidada en logout. ✅
- Enlace público de firma: token **UUID v4** (no enumerable) ✅ pero **sin expiración** (QA-F31, P2) — ver `prepayroll-validation.md`.
- Secretos: `.env` fuera de VCS (`.gitignore`). `APP_KEY` presente. `MAIL_MAILER=log` (sin credenciales reales). ✅ Adecuado para staging.

## 9. Race conditions / concurrencia / jobs duplicados

- **Optimistic locking por revisión:** `EnsureShiftRevisionMatches` compara `updated_at` (client_revision) → 409 en escritura obsoleta. Mitiga doble-escritura concurrente en captura. Probado.
- **Doble cierre de turno:** guard `already_closed` (422). ✅
- **Jobs duplicados:** no hay cola; el comando de deadlines ahora es idempotente (dedupe). ✅ tras QA-F02.
- **Riesgo residual:** sin locks pesimistas ni `SELECT ... FOR UPDATE`; dos aprobaciones simultáneas de la misma compra podrían ambas pasar (ventana pequeña). En SQLite no reproducible fielmente. Ver `concurrency` en `EXECUTIVE-SUMMARY.md` §Fase 20.

## 10. Rendimiento (no seguridad, pero riesgo operativo)

**QA-F10 (P3):** `WorkflowNotifier::notifyUsersWithPermissions` carga **todos** los usuarios activos y evalúa `hasPermission()` (2+ queries por usuario) en bucle → N+1. Con muchos usuarios, cada evento crítico o corrida de deadlines es costoso. Recomendación: resolver destinatarios con un JOIN permisos→usuarios.

## 11. Auditoría / logs

- `operational_events` estructurado (event, module, actor, request_id, context, occurred_at). `X-Request-Id` en respuestas. ✅
- **Gap:** cambios de estado de compras/ambiental/topografía no siempre emiten `operational_event` dedicado (solo turnos/auth lo hacen consistentemente). Trazabilidad de auditoría **parcial** fuera de operaciones. Revisar antes de exigir "auditoría completa de acciones críticas".
- **Modificación del historial:** `operational_events` no tiene protección de inmutabilidad (un admin con acceso a BD podría alterarlo). Aceptable para app; considerar append-only/firmado si hay requisito forense.

## Conclusión de seguridad

**Base sólida** (RBAC backend-enforced, IDOR guards, optimistic locking, throttling, sin SQLi). **Bloqueantes para piloto:** MFA no implementada (QA-F06) y — si aplica multi-mina — ausencia de aislamiento por sitio (QA-F08). **Antes de producción:** neutralizar CSV, expirar token de firma, definir SoD, ampliar auditoría de cambios de estado.
