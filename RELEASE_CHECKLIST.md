# Release Checklist

Fecha base: 2026-04-23 America/Denver

## Backend
- [ ] `composer install`
- [ ] `.env` configurado con `APP_URL`, base de datos y storage correctos
- [ ] `php artisan key:generate`
- [ ] `php artisan migrate --force`
- [ ] `php artisan db:seed --force`
- [ ] `php artisan test tests/Feature/Web tests/Feature/Operations`
- [ ] `php artisan route:list --path=api/v1/reporting/operations`
- [ ] Validar export CSV/PDF en `/reporting/executive`

## Mobile
- [ ] `flutter pub get`
- [ ] `flutter analyze`
- [ ] `flutter test`
- [ ] `flutter test test/features/shift_capture/presentation/shift_detail_evidence_test.dart`
- [ ] Verificar `MINING_ERP_API_BASE_URL` para el entorno objetivo
- [ ] Validar login, dashboard, reporting, admin, cola de turnos y detalle en emulador/dispositivo
- [ ] Confirmar `applicationId` Android final: `com.mineos.mobile`
- [ ] Configurar `android/key.properties` o variables `ANDROID_KEYSTORE_*`
- [ ] `flutter build apk --release`

## UX / Accesibilidad
- [ ] Contraste correcto en dark/light
- [ ] Acciones icon-only con tooltip o semantica
- [ ] Estados de error visibles y entendibles
- [ ] Campos criticos con label persistente
- [ ] Touch targets razonables en mobile

## Operacion
- [ ] Confirmar politica de roles/permisos: web solo o tambien mobile
- [ ] Confirmar retencion de logs, conflictos y binarios offline
- [ ] Confirmar monitoreo/logging para auditoria operativa
- [ ] Hacer smoke final con backend y mobile apuntando al mismo entorno
