# MINE OS — Validación de Prenómina (Fase 9)

**Modelos:** `PayrollRun`, `PayrollRunLine`, `PayrollBonus`, `PayrollAcknowledgement`, `PayrollPeriod`, `PayrollRateRule`, `OperationalPayment` · **Cálculo:** `OperationalPayrollCalculator`, `PayrollPeriodWindow` · **Firma pública:** `PayrollAcknowledgementController`.

## 1. Qué funciona (IMPL + PROBADO)

Cubierto por `ExtendedModuleWorkflowTest` (generate lines / apply bonus / acknowledgements / public sign / reporting / deadline reminder):

- **Selección de periodo:** semanal (con `week_starts_on` configurable) o rango personalizado (`is_custom_range`). Filtro por `project_code`.
- **Generación de líneas** desde `operational_payments` del periodo (`generateLinesFromOperationalPayments`), con `filters_hash` (sha1) para trazar la corrida.
- **Cálculo:** `OperationalPayrollCalculator` aplica `PayrollRateRule` (tarifa por metric_type/front/crew/unit con precedencia) + bono de cuadrilla; redondeo a 2 decimales.
- **Bonos:** `PayrollBonus` (importe, justificación obligatoria en schema `justification NOT NULL`, created_by, timestamps).
- **Acuses:** `ensureAcknowledgements` crea 1 por línea, canal `whatsapp_link` (si hay teléfono) o `internal_link`, **token UUID único**, `delivered_at`.
- **Enlace público de firma:** `/payroll/acknowledgements/{token}` — muestra desglose, permite firmar; registra `signed_at`, `signed_ip`, `signed_user_agent`. **Impide doble firma** (`sign()` no-op si ya `signed`; `remind()` retorna si `signed`).
- **Autorización a Dirección bloqueada** si hay acuses sin firmar (`authorize()` lanza ValidationException con conteo de pendientes). **Bloqueo de versión autorizada** (`status=authorized` + `authorized_at/by`).
- **Recordatorio a 12 h** (`ProcessWorkflowDeadlines`) con throttle idempotente por `last_reminded_at` + `reminder_count`.
- **Reporting:** `PayrollReportingAggregator` (cola de firmas, totales de bonos).

## 2. Verificación de reglas de bono (Fase 9)

| Caso a probar | Comportamiento | Nota |
|---------------|----------------|------|
| Bono sin importe | `amount` default 0 | ⚠ no rechaza importe 0 explícitamente |
| Bono negativo | schema `decimal` permite negativo | ⚠ **sin validación de ≥0** a nivel modelo — gap P2 |
| Bono sin justificación | `justification NOT NULL` en BD | ✅ rechazado |
| Bono duplicado | sin constraint de unicidad | ⚠ posible duplicar (P3) |
| Bono por usuario sin permiso | RBAC `payroll.runs.*` | ✅ enforced en Resource |
| Bono modificado tras firmar | **no invalida** la firma existente | ⚠ ver gap abajo |

### Gap QA-F18 (P2) — Modificar importes tras firma no invalida el acuse
La Fase 9 exige: *"Cuando un empleado reporta inconformidad… invalida la firma anterior… genera nueva versión."* El flujo de **inconformidad → nueva versión → invalidar firma** no está modelado: `PayrollAcknowledgement` tiene `pending/signed` pero no `rejected`/versión. Editar líneas/bonos tras firmar no revierte `signed`. → gap de versión/inconformidad. **Decisión de negocio** sobre versionado (registrado en business-decisions #9).

## 3. DECISIÓN DE NEGOCIO OBLIGATORIA — Periodo jueves a martes (QA-BD1, P1)

`PayrollPeriodWindow::fromReferenceDate($ref, $weekStartsOn)` produce **7 días** (`[$start, $start->addDays(6)]`). El enunciado del negocio dice **"jueves a martes"**, que son **6 días** (jueves, viernes, sábado, domingo, lunes, martes) y **excluye el miércoles**.

- **Discrepancia:** código = ventana de 7 días desde `week_starts_on`; negocio = 6 días con miércoles fuera.
- **Impacto:** si se configura `week_starts_on = jueves`, la ventana incluiría el miércoles siguiente (7º día), pagando un día que el negocio dice excluir — o duplicando el miércoles entre semanas.
- **NO se corrige** (regla de negocio ambigua). Negocio debe definir:
  1. ¿La semana es de 6 o 7 días?
  2. ¿Qué pasa con el miércoles? (¿día muerto, medio turno, se reparte?)
  3. ¿`ends_on` debe calcularse como `start + 5` (6 días) en lugar de `+6`?

→ `business-decisions-required.md` #1.

## 4. WhatsApp / entrega simulada

`delivery_channel = whatsapp_link` solo **genera el enlace**; el envío por WhatsApp **no está integrado** (no hay proveedor). Adecuado para staging (comunicaciones simuladas), pero antes de piloto se requiere: proveedor real + registro de entrega/fallo + reintento. Hoy `MAIL_MAILER=log` cubre el correo simulado.

## 5. Seguridad del enlace de firma

| Requisito (Fase 9) | Estado |
|--------------------|--------|
| Único | ✅ token UUID |
| Expira | ⚠ **no expira** — sin TTL en el token |
| Evita enumeración | ✅ UUID v4 (no secuencial) |
| Identifica reporte y versión | parcial (identifica línea; no versión) |
| Impide doble firma | ✅ |
| Registra fecha/IP/dispositivo | ✅ |
| Empleado no ve prenómina de otro | ✅ token por línea |

**Gap QA-F19 (P2):** el token de firma **no expira**. La Fase 9 pide expiración. Recomendación: firmar la URL (`URL::temporarySignedRoute`) o TTL en el token.

## 6. Estado de resultado

**IMPLEMENTADO CON DEFECTOS + BLOQUEADO POR DEFINICIÓN DE NEGOCIO.** El motor (cálculo, bonos, firma, autorización, recordatorios) está probado y es sólido, pero: (a) el periodo jueves–martes no está resuelto (P1), (b) no hay flujo de inconformidad/versión ni expiración de token, (c) validación de bono ≥0 ausente. No certificable para pago real hasta cerrar QA-BD1 y QA-F18/F19.
