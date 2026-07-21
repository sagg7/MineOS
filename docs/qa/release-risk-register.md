# MINE OS — Registro de Riesgos de Release (QA)

Clasificación: **P0** bloquea operación/publicación · **P1** corregir antes del piloto · **P2** corregible después · **P3** mejora futura.

Estado: ✅ corregido en esta auditoría · 📄 documentado (requiere decisión/negocio) · ⏳ pendiente técnico.

| ID | Sev | Riesgo | Área | Estado | Evidencia / Doc |
|----|-----|--------|------|--------|-----------------|
| QA-F01 | P1 | Barrenación aceptaba `cargados > realizados` y `disparado` sin cargados (datos operativos imposibles) | Turnos/Barrenación | ✅ | `BlastingReportBusinessRulesTest`, fix en FormRequest + modelo |
| QA-F02 | P1 | Recordatorio de turno faltante se duplicaba en cada corrida horaria (spam, no idempotente) | Notificaciones/SLA | ✅ | `WorkflowReminderIdempotencyTest`, `WorkflowNotifier::deduplicate` |
| QA-F06 | P1 | MFA declarada en `config/security.php` pero **no implementada**; login de un solo factor (web + API) | Seguridad | 📄 | `security-review.md` §Auth |
| QA-F04 | P1 | Topografía se concilia contra el **encabezado del turno** (`shift_id`), no contra la asignación/segmento como exige el negocio | Topografía | 📄 | `topography-validation.md` |
| QA-F09 | P1 | Solo 2 roles configurados (`admin`, `shift-supervisor`); faltan Residente, Topografía, Nómina, Compras, Almacén, Seguridad, Ambiente, Dirección, Auditor | RBAC | 📄 | `role-permission-matrix.md` |
| QA-BD1 | P1 | Periodo de prenómina: código genera ventana de **7 días**; negocio dice "jueves a martes" (6 días, excluye miércoles) | Prenómina | 📄 | `business-decisions-required.md` #1 |
| QA-BD2 | P1 | Fórmula de volumen topográfico, tolerancia y valor oficial de avance sin definir | Topografía | 📄 | `business-decisions-required.md` #2 |
| QA-F08 | P2 | Sin scoping multi-tenant por mina/proyecto/sitio en el modelo (shifts/fronts/crews globales); no hay aislamiento cross-mina | Arquitectura/Seguridad | 📄 | `security-review.md` §Aislamiento |
| QA-F03 | P2 | Umbral de compra $25k estaba hardcodeado | Compras | ✅ | `ProcurementGateTest`, `config/purchasing.php` |
| QA-F05 | P2 | Doble vínculo topográfico solo prevenido en UI; sin constraint global de `shift_id` | Topografía | 📄 | `topography-validation.md` |
| QA-F07 | P2 | Deadlines notifican pero **no escalan** a responsable; cadena de escalación no configurada | Notificaciones/SLA | 📄 | `business-decisions-required.md` #8 |
| QA-BD3 | P2 | Compra: monto antes/después de IVA, alcance del gate y detección de compras divididas sin definir | Compras | 📄 | `business-decisions-required.md` #6 |
| QA-BD4 | P2 | Destinos válidos de bajo perfil no definidos (validador acepta front/yard/truck genérico) | Scoop/Bajo perfil | 📄 | `business-decisions-required.md` #4 |
| QA-BD5 | P2 | Autorización de disparos por Seguridad no modelada (`fired` es un simple booleano sin gate) | Seguridad/Barrenación | 📄 | `business-decisions-required.md` #5 |
| QA-F12 | P2 | `SecurityConfigTest` da falsa confianza: asserta config MFA pero no hay enforcement | Calidad de pruebas | 📄 | `security-review.md` |
| QA-F13 | P2 | Exportación CSV de reporting: revisar neutralización de fórmulas (CSV injection) en campos de texto libre | Reporting/Seguridad | ⏳ | `security-review.md` §CSV |
| QA-F10 | P3 | `WorkflowNotifier` carga todos los usuarios activos y evalúa `hasPermission` por usuario (N+1) | Rendimiento | 📄 | `security-review.md` §Rendimiento |
| QA-F11 | P3 | `Auth::login(remember: true)` ignora el checkbox "Recordarme" | Auth/UX | 📄 | `security-review.md` |
| QA-F14 | P3 | Sin E2E de navegador ni regresión visual (Playwright) en el repo | Cobertura | 📄 | `EXECUTIVE-SUMMARY.md` §Fase 15 |
| QA-F15 | P3 | IA del producto ("plataforma con IA") no implementada en backend | Alcance | 📄 | `EXECUTIVE-SUMMARY.md` §Fase 18 |
| QA-F32 | P3 | Análisis estático rojo: **489 errores** PHPStan nivel 7 (pre-existentes, mayormente `property.notFound`/`missingType.generics`). `composer analyse`/`qa` no pasa limpio | Calidad/CI | ⏳ | `php artisan`→`vendor/bin/phpstan analyse` |

## Concentración de riesgo

- **Mayor riesgo residual:** decisiones de negocio sin resolver (prenómina jueves–martes, fórmula/tolerancia topográfica, IVA/compras divididas) — bloquean **certificación**, no funcionamiento técnico.
- **Mayor riesgo de seguridad:** MFA no implementada (QA-F06) + ausencia de scoping multi-sitio (QA-F08) si la operación abarca varias minas.
- **Corregido en esta corrida:** 3 defectos técnicos inequívocos (QA-F01, F02, F03).
