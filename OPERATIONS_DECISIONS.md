# Operations Decisions

Fecha base: 2026-04-24 America/Denver

## Roles y permisos cross-platform

- Mobile no administrara usuarios, roles ni grants.
- Web queda como superficie canonica para identidades y permisos en `/system/security`.
- Mobile solo expone lectura de sesion activa y administracion de catalogos operativos segun `operations.catalogs.manage`.

Razon:
- reduce riesgo operacional en campo
- evita sobrecargar mobile con flujos de IAM sensibles
- concentra auditoria y cambios de grants en la consola web

## Retencion de conflictos y logs

- Mobile conserva hasta 200 conflictos recientes y poda conflictos con mas de 30 dias.
- Backend debe operar con logging `daily` y `LOG_DAILY_DAYS=30` como baseline local/operativa.
- Las consolas web de auditoria y conflictos leen `storage/logs/laravel*.log`, no solo `laravel.log`, para no romperse con rotacion.

Razon:
- mantener historial util sin crecimiento infinito en secure storage
- soportar rotacion real de Monolog sin perder visibilidad operativa

## Merge parcial offline

- Regla base: no auto-merge para `incident`, `production`, `validation` ni `evidence upload` cuando la revision cliente queda obsoleta.
- Excepcion inicial segura: `close` puede reintentarse automaticamente una sola vez con la revision actual si el turno sigue `open`.
- Si el turno ya no esta `open`, el cierre queda descartado y se registra conflicto.

Razon:
- `close` no agrega payload ambiguo y su intencion sigue siendo segura si el turno aun no cierra
- produccion, incidencias, validaciones y adjuntos pueden duplicarse o quedar semanticamente incorrectos si se reenvian sin revision humana

## Folio de turno

- `shift_code` se genera en backend y deja de ser un dato capturado manualmente en operacion normal.
- Formato base actual: `TUR-YYYYMMDD-####`.
- Si un cliente legado manda `shift_code` al crear un turno, el backend lo ignora y emite su propio folio.

Razon:
- elimina errores de captura y duplicados manuales
- acelera el alta en mobile y web
- deja el folio como identificador de sistema y no como dato operativo
