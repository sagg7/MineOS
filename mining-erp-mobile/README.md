# Mobile

Proyecto Flutter real para operacion movil.

## Estructura
- `lib/src/core`: auth, config, runtime config y tema
- `lib/src/features`: modulos funcionales
- `lib/src/shared`: widgets y patrones de UI reutilizables
- `test/`: widget tests y repositorios

## Configuracion del backend
La app usa una sola variable de entorno de Flutter:

- `MINING_ERP_API_BASE_URL`

Fuente unica en codigo:

- `lib/src/core/config/app_environment.dart`

Si no mandas `--dart-define`, la app toma este fallback:

- `AppEnvironment.defaultApiBaseUrl`

Hoy ese valor es:

- `https://mine.codeshore.net/api/v1`

Si quieres cambiar el backend por codigo, modifica esa constante.
Si quieres cambiarlo por entorno, usa `--dart-define`.

## Arranque local
1. `flutter pub get`
2. `flutter analyze`
3. `flutter test`
4. `flutter run --dart-define=MINING_ERP_API_BASE_URL=http://10.0.2.2:8000/api/v1`

Ejemplos:

- Produccion/demo actual: `flutter run -d emulator-5554 --dart-define=MINING_ERP_API_BASE_URL=https://mine.codeshore.net/api/v1`
- Emulador Android con backend expuesto en host: `flutter run -d emulator-5554 --dart-define=MINING_ERP_API_BASE_URL=http://10.0.2.2:8000/api/v1`
- Backend alterno: `flutter run --dart-define=MINING_ERP_API_BASE_URL=https://api.tu-dominio.com/api/v1`

## Notas importantes
- La app ya no cambia sola la URL por plataforma.
- Toda resolucion pasa por `AppEnvironment`.
- La URL final se normaliza para evitar `/` al final.
- Si el backend solo vive en un dominio local como `mining-erp-backend.test`, ese dominio tambien debe ser accesible desde el emulador o dispositivo.
- El codigo de turno ya lo genera el backend; mobile solo envia los datos operativos del turno.

## Android
- Application id actual: `com.mineos.mobile`
- Label Android actual: `MineOS Mobile`
- Firma release:
  - crear `android/key.properties` a partir de `android/key.properties.example`, o
  - definir `ANDROID_KEYSTORE_PATH`, `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_ALIAS`, `ANDROID_KEY_PASSWORD`
  - si no hay credenciales release, Gradle cae en debug signing solo para builds locales

## Calidad minima antes de release
- `flutter analyze`
- `flutter test test/features/shift_capture/presentation/shift_sync_widgets_test.dart`
- `flutter test test/features/shift_capture/presentation/shift_detail_evidence_test.dart`
- `flutter test test/features/reporting/data/api_operations_reporting_repository_test.dart`
- `flutter build apk --release`

## Reglas
- No colocar reglas de negocio complejas en widgets.
- Mantener dependencias por feature y contratos backend explicitos.
- Evitar labels ambiguos: acciones icon-only deben llevar tooltip o semantica.

## Continuidad
- Revisar `docs/continuity-protocol.md` antes de retomar una sesion interrumpida.
- Mantener `.ai/current-session.md` actualizado cuando el trabajo quede a medias.
