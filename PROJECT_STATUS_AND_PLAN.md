# MineOS Estado y Plan

Fecha: 2026-04-23 America/Denver

## Estado Actual

### Backend Laravel

- [x] API base de autenticacion, permisos y health.
- [x] Catalogos operativos via API: frentes, cuadrillas y categorias de incidencia.
- [x] Captura de turnos: alta, listado, detalle, cierre.
- [x] Captura de incidencias, evidencia y produccion.
- [x] Validacion persistida de turno con decision, notas, revisor y reglas de aprobacion.
- [x] Protocolo de conflictos por revision para operaciones offline tardias.
- [x] Consola web con dark/light switch persistente.
- [x] Modulos web reales: dashboard, turnos, detalle, validacion, captura, seguridad, system logs, catalogos y reporting ejecutivo.
- [x] Endpoint agregado `GET /api/v1/reporting/operations` con filtros por estado, frente, rango de fechas y brechas de evidencia.
- [x] Endpoints admin para CRUD de catalogos operativos con permiso `operations.catalogs.manage`.
- [x] Consola web editable para catalogos operativos segun permiso `operations.catalogs.manage`.
- [x] Payload de turnos expone `created_at`, `operational_date` y `revision`.
- [x] El backend genera automaticamente `shift_code` para altas de turno y ya no depende de captura manual.
- [x] El alta legacy `POST /api/v1/shifts` y el flujo operativo `POST /api/v1/shift-operations/start` ahora comparten la misma persistencia de segmentos y medicion previa.
- [x] Topografia ya registra `measured_at` con fecha y hora, conserva compatibilidad con `measured_on` y permite foto de evidencia en Filament.
- [x] Compras ya expone el bloqueo operativo actual del flujo para distinguir residente, gerencia, compra y recepcion.
- [x] Equipo y consumos ahora valida que las asignaciones distribuidas coincidan exactamente con la cantidad total capturada.
- [x] Pre-nomina ya expone enlace publico de revision/firma para el empleado y bloquea la autorizacion final mientras existan acuses pendientes.
- [x] Pre-nomina ahora soporta periodos semanales operativos con dia de arranque configurable en el propio periodo, ademas del rango manual.
- [x] Seguridad y cumplimiento ahora exponen evidencia fotografica real para platicas y capacitaciones, con metadata automatica de archivo y asistentes vinculados.
- [x] Expediente de empleado ya permite cargar papeleria real desde Filament y mantiene documentos/capacitaciones visibles dentro del perfil del empleado.
- [x] Mobile ahora muestra adjuntos offline pendientes o descartados, permite limpiarlos manualmente y explicita la retencion local de binarios.
- [x] Mobile ya trata mejor archivos no imagen: muestra contenido textual inline cuando aplica y deja la ruta temporal copiable para otros binarios.

### Mobile Flutter

- [x] Login, dashboard, crear turno y detalle de turno.
- [x] Rediseño visual base con dark/light system theme.
- [x] Sistema compartido de paneles operativos.
- [x] Captura de produccion, incidencias, evidencia y validacion desde detalle.
- [x] Offline-first para lectura/cache y cola de produccion, incidencias, cierre, validacion y evidencia binaria local.
- [x] Observabilidad de sync: pendientes, ultimo sync y reintento manual.
- [x] Manejo UX de conflictos de sync: bandeja, centro de conflictos, recaptura guiada y re-adjunte asistido.
- [x] Evidencia avanzada en detalle: cobertura por incidencia, adjuntos generales y pendientes offline.
- [x] Reporting operativo mobile conectado al agregado de Laravel.
- [x] Administracion mobile para sesion, roles/permisos y catalogos cacheados.
- [x] Administracion mobile editable para catalogos operativos segun permiso `operations.catalogs.manage`.

### Operacion / Continuidad

- [x] Protocolo de continuidad documentado.
- [x] Checkpoint vivo en `mining-erp-mobile/.ai/current-session.md`.
- [x] Script de preview Android documentado.
- [x] Pruebas automatizadas principales en backend y mobile.

## Pendientes Priorizados

### P0 - Cierre Funcional Inmediato

- [x] Agregar selector de rango de fechas en `Reporting operativo` mobile usando `date_from` y `date_to`.
- [x] Crear cache/fallback offline para el endpoint agregado de reporting mobile.
- [x] Agregar tests unitarios del repositorio `ApiOperationsReportingRepository`.
- [x] Correr una validacion visual real en emulador para dashboard, detalle, reporting, admin y centro de conflictos.

### P1 - Administracion Real

- [x] Exponer endpoints Laravel para CRUD de catalogos operativos: frentes, cuadrillas y categorias.
- [x] Agregar permisos especificos para administrar catalogos.
- [x] Convertir `Administracion mobile` de read-only a acciones seguras segun permisos.
- [x] Agregar consola web editable para catalogos si se prioriza operacion desde escritorio.
- [x] Definir si usuarios/roles/permisos se editan desde web solamente o tambien mobile.

### P1 - Conflictos y Auditoria

- [x] Crear centro de conflictos equivalente en web.
- [x] Agregar filtros al centro de conflictos mobile por tipo, turno y fecha.
- [x] Persistir historial de conflictos por mas tiempo o por politica configurable.
- [x] Crear explorador web de auditoria operativa con filtros por evento, usuario, modulo y fecha.
- [x] Revisar estrategia de merge parcial cuando una operacion offline podria reintentarse en vez de descartarse.

### P2 - Evidencia Avanzada

- [x] Agregar vista/preview segura de evidencia cuando el backend exponga descarga firmada o protegida.
- [x] Permitir re-vincular evidencia a otra incidencia con reglas de permiso.
- [x] Agregar revision de adjuntos descartados o no sincronizados.
- [x] Definir politica de retencion y limpieza de binarios locales offline.

### P2 - Reporting Ejecutivo

- [x] Agregar tendencias visuales en mobile y web usando el `trend` del endpoint agregado.
- [x] Agregar export CSV/PDF desde web.
- [x] Agregar filtros web equivalentes a mobile para reporting agregado.
- [x] Evaluar endpoint agregado separado para productividad por metrica/unidad.

### P2 - Calidad / Release

- [x] Ampliar cobertura mobile: reporting repository, admin screen y evidencia avanzada.
- [x] Ampliar cobertura backend: edge cases de filtros reporting y permisos de nuevos modulos admin.
- [x] Documentar variables de entorno y comandos de arranque backend/mobile.
- [x] Hacer una pasada de accesibilidad: contraste, labels, touch targets y estados de error.
- [x] Revisar nombres de paquete/app antes de release Android.
- [x] Dejar configurado el flujo de firma release Android via `key.properties` o variables de entorno.

## Plan De Ejecucion

1. [x] Mobile reporting: selector de rango de fechas conectado a `date_from` / `date_to`.
2. [x] Mobile reporting: cache offline del agregado y tests del repositorio.
3. [x] Validacion visual en emulador de los modulos mobile recientes.
4. [x] Backend catalog admin API con permisos.
5. [x] Web/mobile admin: edicion de catalogos segun permisos.
6. [x] Centro de conflictos web y filtros avanzados mobile.
7. [x] Auditoria operativa navegable en web.
8. [x] Evidencia avanzada: preview/descarga protegida y re-vinculacion.
9. [x] Reporting ejecutivo: tendencias visuales y export.
10. [x] Hardening final: pruebas ampliadas, accesibilidad, documentacion y release checklist.

## Ultima Validacion Conocida

- [x] `php artisan test tests/Feature/Operations/OperationsReportingTest.php tests/Feature/Operations/ShiftIndexTest.php`
- [x] `flutter test test/features/reporting/data/api_operations_reporting_repository_test.dart test/features/shift_capture/presentation/shift_sync_widgets_test.dart`
- [x] `flutter analyze`
- [x] Preview Android en `emulator-5554`: login, dashboard, reporting, admin, cola de turnos, alta de turno y detalle de turno.
- [x] Screenshots de validacion guardados en `mining-erp-mobile/.ai/screenshots/validation-04-after-login-submit.png` a `validation-26-shift-detail.png`.
- [x] Logcat reciente sin crash, `Segmentation fault`, `fatal` u overflow Flutter despues de corregir el selector de cuadrilla.
- [ ] Centro de conflictos no tuvo conflicto real sembrado para abrirse desde UI en esta corrida; el flujo sigue cubierto por `shift_sync_widgets_test.dart`.
- [x] `php artisan test tests/Feature/Operations`
- [x] `php artisan db:seed --force`
- [x] `php artisan test tests/Feature/Web tests/Feature/Operations`
- [x] `flutter test test/features/shift_capture/presentation/shift_sync_widgets_test.dart`
- [x] `php artisan test tests/Feature/Web/ConflictConsoleTest.php tests/Feature/Web tests/Feature/Operations`
- [x] `flutter analyze`
- [x] `php artisan test tests/Feature/Web/AuditConsoleTest.php tests/Feature/Web/ConflictConsoleTest.php tests/Feature/Web tests/Feature/Operations`
- [x] `flutter test test/features/shift_capture/presentation/shift_conflict_filters_test.dart test/features/shift_capture/presentation/shift_sync_widgets_test.dart`
- [x] Prueba dedicada para filtros mobile agregada via helpers puros en `shift_conflict_filters_test.dart`.
- [x] `php artisan test tests/Feature/Operations/ShiftEvidenceStoreTest.php tests/Feature/Web/ShiftEvidenceWebTest.php tests/Feature/Web/ShiftDetailWebTest.php`
- [x] `flutter test test/features/shift_capture/data/offline_shift_repository_test.dart test/features/shift_capture/presentation/shift_sync_widgets_test.dart`
- [x] Preview protegido mobile implementado: imagenes se previsualizan inline; otros archivos se descargan a temporal local y se informa la ruta.
- [x] `php artisan test tests/Feature/Web/ReportingConsoleTest.php tests/Feature/Web`
- [x] `php artisan test tests/Feature/Web/ReportingConsoleTest.php tests/Feature/Operations/OperationsReportingTest.php`
- [x] `php artisan test tests/Feature/Web tests/Feature/Operations`
- [x] `php artisan route:list --path=api/v1/reporting/operations`
- [x] `php artisan test tests/Feature/Operations/OperationsReportingTest.php tests/Feature/Operations/ShiftCatalogAdminTest.php`
- [x] `flutter test test/features/shift_capture/presentation/shift_sync_widgets_test.dart test/features/shift_capture/data/offline_shift_repository_test.dart test/features/shift_capture/presentation/shift_conflict_filters_test.dart test/features/reporting/data/api_operations_reporting_repository_test.dart`
- [x] `flutter test test/features/shift_capture/presentation/shift_sync_widgets_test.dart test/features/reporting/data/api_operations_reporting_repository_test.dart`
- [x] `flutter analyze`
- [x] `flutter test test/features/shift_capture/presentation/shift_detail_evidence_test.dart`
- [x] `flutter build apk --release`
- [x] `flutter test test/features/shift_capture/data/offline_shift_repository_test.dart test/features/shift_capture/data/shift_operation_queue_test.dart test/features/shift_capture/presentation/shift_sync_widgets_test.dart`
- [x] `php artisan test tests/Feature/Web/AuditConsoleTest.php tests/Feature/Web/ConflictConsoleTest.php`
- [x] `php artisan test tests/Feature/Web/ExtendedModuleWorkflowTest.php`
- [x] `php artisan test tests/Feature/Operations/OperationsReportingTest.php`
- [x] `php artisan test tests/Feature/Web/FilamentPanelTest.php`
- [x] `php artisan test tests/Feature/Web/ExtendedModuleWorkflowTest.php`
- [x] `php artisan test tests/Feature/Web/FilamentPanelTest.php`
- [x] `php artisan test tests/Feature/Operations/ShiftStoreTest.php tests/Feature/Operations/OperationalShiftStartTest.php tests/Feature/Operations/ShiftIndexTest.php`
- [x] `flutter test test/features/shift_capture/data/offline_shift_repository_test.dart`
- [x] `flutter test test/features/shift_capture/presentation/shift_detail_evidence_test.dart`
- [x] Reporting web ahora tiene filtros reales, trend visual, export CSV y PDF dedicado con `dompdf`.
- [x] Reporting API ahora expone tambien `GET /api/v1/reporting/operations/productivity` agrupado por metrica/unidad.
- [x] Reporting mobile ahora tiene hero ejecutivo, callouts, trend visual y prioridad por frente.
- [x] Android release id normalizado a `com.mineos.mobile` y label `MineOS Mobile`.
- [x] Runbooks actualizados en `mining-erp-backend/README.md`, `mining-erp-mobile/README.md` y `RELEASE_CHECKLIST.md`.
- [x] Accesibilidad reforzada en mobile admin/shared: `tooltip`, `Semantics` y error `liveRegion`.
- [x] Firma release Android soportada via `android/key.properties` o variables `ANDROID_KEYSTORE_*`; `assembleRelease` validado.
- [x] Decision operativa fijada en `OPERATIONS_DECISIONS.md`: IAM web-only, conflictos mobile 30 dias/200 items y merge parcial auto-retry solo para `close`.
- [x] Consolas web de auditoria/conflictos ahora soportan rotacion `daily` leyendo `storage/logs/laravel*.log`.

## Proximo Paso Recomendado

Retomar pendientes de producto no bloqueantes de release inmediato: revision de adjuntos descartados, politica de retencion de binarios offline y persistencia estructurada de auditoria/conflictos fuera de `laravel.log`.
