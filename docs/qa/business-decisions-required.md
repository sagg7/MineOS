# MINE OS — Decisiones de Negocio Requeridas (Fase 21)

Reglas de negocio **ambiguas o no definidas** que bloquean la certificación. **No se modificó código para forzarlas** (la política de correcciones prohíbe cambiar reglas para hacer pasar pruebas). Cada una necesita decisión de negocio antes del piloto.

| # | ID | Tema | Estado actual en código | Decisión requerida | Bloquea |
|---|-----|------|-------------------------|--------------------|---------|
| 1 | QA-BD1 | **Periodo de prenómina jueves–martes** | `PayrollPeriodWindow` genera **7 días** (`start..start+6`) | ¿Semana de 6 o 7 días? ¿Qué pasa con el miércoles? ¿`ends_on = start+5`? | Certificación de pago |
| 2 | QA-BD2 | **Fórmula/tolerancia topográfica** | `diff = measured − reported` (resta simple); sin tolerancia; ningún valor "oficial" | Fórmula oficial, tolerancia permitida, valor oficial, responsable de diferencias, regla de corrección | Certificación de topografía |
| 3 | QA-BD4 | **Destinos válidos de bajo perfil** | validador acepta `front/yard/truck` genérico | Lista cerrada y oficial de destinos | Reporte de acarreo confiable |
| 4 | QA-BD5 | **Autorización de disparos** | `fired` es booleano libre; sin gate de Seguridad | ¿El disparo requiere autorización adicional de Seguridad u otro responsable? | Cumplimiento de voladura |
| 5 | QA-BD3 | **Umbral de compra — semántica** | `total = qty × precio` (sin IVA); gate por OC; umbral $25k configurable | ¿Antes/después de IVA? ¿Por requisición/orden/proveedor/periodo? | Control de compras |
| 6 | QA-BD3b | **Compras divididas (splitting)** | **No detectado** | Regla para detectar/prevenir división que evade el gate | Control de compras |
| 7 | QA-BD6 | **Reapertura y transiciones terminales** | Turno cerrado sin reapertura (G-02); compras sin guard de estado (G-01); SoD no forzada | ¿Cómo se reabre un turno? ¿Quién? ¿Se puede cancelar una compra recibida? ¿Se prohíbe aprobar lo propio? | Correcciones auditables + SoD |
| 8 | QA-BD7 | **Hora límite de reportes y cadena de escalación** | política `missing_shift_report` umbral 20 h; **sin escalación** | Hora límite por tipo de turno (diurno/nocturno), frecuencia de recordatorio, cadena de escalación (supervisor→residente→gerencia→dirección) | SLA operativo |
| 9 | QA-BD8 | **Inconformidad y versionado de prenómina** | acuse `pending/signed`; sin `rejected`/versión; editar no invalida firma | Flujo de inconformidad → nueva versión → invalidar firma anterior | Firma confiable |
| 10 | QA-BD9 | **Zona horaria oficial** | cortes por `created_at` en TZ del servidor | TZ oficial de operación y manejo de turnos nocturnos/cambio de horario | KPIs y SLA correctos |
| 11 | QA-BD10 | **Roles operativos** | solo `admin` y `shift-supervisor` | Definir y sembrar los 13 roles (mapeo propuesto en `role-permission-matrix.md`) | Segregación de accesos |
| 12 | QA-BD11 | **Control de inventario** | consumos documentales; sin stock/kardex | ¿Se requiere saldo real de almacén y bloqueo por stock insuficiente? | Consumos transaccionales |
| 13 | QA-BD12 | **Vigencias y expediente regulatorio** | documentos sin `valid_until`; sin alertas de vencimiento | Vigencias, alertas, obligación de inducción, firmas | Cumplimiento de expediente |
| 14 | QA-BD13 | **Alcance ambiental** | hallazgo genérico único | ¿Se requieren sub-módulos (agua, emisiones, relaves, reclamación) con mediciones/límites? | Cumplimiento ambiental |
| 15 | QA-BD14 | **Interpretaciones regulatorias** | funcionamiento técnico sin declaración legal | Validación legal de seguridad/ambiental por experto | Declaración de cumplimiento |

## Cómo usar esta lista

1. Negocio resuelve cada punto (idealmente en un acta).
2. QA convierte cada decisión en pruebas concretas (p. ej. #1 → test que asserta `ends_on = start+5`).
3. Se implementa la regla acordada y se re-certifica el flujo afectado.

Hasta entonces, los flujos afectados quedan en estado **BLOQUEADO POR DEFINICIÓN DE NEGOCIO** (no PASS), aunque su motor técnico funcione.
