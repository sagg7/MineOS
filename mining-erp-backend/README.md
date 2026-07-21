# Backend

Base Laravel modular del ERP Minero.

## Estructura
- `app/Modules/*`: modulos de negocio
- `app/Shared/*`: codigo transversal
- `routes/api.php`: API publica
- `routes/web.php`: consola web
- `tests/`: pruebas

## Arranque local
1. `composer install`
2. `cp .env.example .env`
3. `php artisan key:generate`
4. `php artisan migrate --force`
5. `php artisan db:seed --force`
6. `php artisan serve`

## Variables de entorno operativas
- `APP_NAME`: nombre de la app en web y logs
- `APP_URL`: base URL del backend. Mobile usa `http://10.0.2.2:8000/api/v1` en Android emulado si no se sobreescribe
- `APP_ENV`, `APP_DEBUG`: modo local/produccion
- `DB_CONNECTION`, `DB_DATABASE`, `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`: almacenamiento principal
- `QUEUE_CONNECTION`: cola para operaciones async; en local puede quedarse en `database`
- `SESSION_DRIVER`, `CACHE_STORE`, `FILESYSTEM_DISK`: sesion, cache y binarios
- `LOG_CHANNEL`, `LOG_LEVEL`, `LOG_DAILY_DAYS`: observabilidad y retencion de logs

## Correo de workflow
- El sistema ya puede enviar correos de alertas operativas y criticas usando colas de Laravel.
- En local, `MAIL_MAILER=log` deja los correos en logs para validar contenido sin proveedor externo.
- Para `SMTP`, configura:
  - `MAIL_MAILER=smtp`
  - `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`
- Para `Resend`, configura:
  - `MAIL_MAILER=resend`
  - `RESEND_KEY`
- Si quieres fallback automatico, usa `MAIL_MAILER=failover`; intentara `smtp`, luego `resend`, luego `log`.
- El remitente recomendado ya queda preparado como:
  - `MAIL_FROM_ADDRESS=alerts@mineos.test`
  - `MAIL_FROM_NAME="MineOS Control"`
- Para entrega real, levanta tambien el worker:
  - `php artisan queue:work`
- Cada usuario puede activar o limitar estos correos desde `Perfil y preferencias`.

## Observabilidad operativa
- Todas las respuestas HTTP exponen `X-Request-Id`.
- El backend agrega `request_id`, metodo y path al contexto de logs para correlacionar web, API y sync mobile.

## Regla operativa de turnos
- `shift_code` ya no se captura manualmente en los flujos normales.
- El backend genera automaticamente un folio legible con formato `TUR-YYYYMMDD-####`.
- Si un cliente legado aun manda `shift_code`, el backend lo ignora para creacion de turnos y usa su propio folio.

## Comandos utiles
- `php artisan serve`
- `php artisan queue:listen --tries=1 --timeout=0`
- `php artisan pail --timeout=0`
- `tools/scripts/setup-mineos-test.sh`
- `composer test`
- `composer analyse`
- `composer qa`

## Dominio local
- `tools/scripts/setup-mineos-test.sh` ajusta `APP_URL`, valida el bloque de Caddy y detecta si debes reiniciar el `caddy` del sistema.
- Requiere que Laravel ya este escuchando en `127.0.0.1:8000` o `0.0.0.0:8000`.
- Si usas el `caddy.service` del sistema y `admin off`, aplica cambios con `sudo systemctl restart caddy`, no con `reload`.
- Resultado esperado:
  - web: `http://mineos.test`
  - API health: `http://mineos.test/api/v1/health`

## Validacion minima antes de seguir
- `php artisan test tests/Feature/Web tests/Feature/Operations`
- `php artisan route:list --path=api/v1/reporting/operations`

## Regla estructural
- No meter logica de negocio en controllers.
- Mantener modulos por dominio y soporte transversal en `app/Shared`.
- Cuando un agregado sea consumido por web y API, extraerlo a una capa reusable.
