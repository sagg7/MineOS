# Despliegue estable de MineOS

## Objetivo

Publicar el backend web en https://mine.codeshore.net mediante releases inmutables, conservar .env y storage entre versiones, ejecutar migraciones y verificar el servicio antes de declarar el despliegue terminado.

## Requisitos locales

- Rama confirmada y arbol de trabajo limpio.
- PHP y dependencias del backend disponibles para ejecutar las pruebas.
- Llave SSH en $HOME\.ssh\id_ed25519_site5.
- Acceso al servidor codeshor@shared20.accountservergroup.com.

## Publicar

Desde la raiz del repositorio:

    powershell -NoProfile -ExecutionPolicy Bypass -File .\tools\deploy-stable.ps1

El script ejecuta la suite del backend, crea el artefacto desde el commit actual, instala dependencias de produccion, aplica migraciones, optimiza Laravel, cambia el enlace del release y consulta /api/v1/health.

## Procesos programados

Para instalar o reparar el scheduler y la cola:

    powershell -NoProfile -ExecutionPolicy Bypass -File .\tools\configure-cpanel-workers.ps1

La configuracion ejecuta el scheduler cada minuto y procesa la cola con trabajos cortos e idempotentes. Los avisos por correo externo requieren configurar un transportador real; MAIL_MAILER=log solo registra los mensajes.

## Verificacion

- Abrir https://mine.codeshore.net.
- Confirmar https://mine.codeshore.net/api/v1/health.
- Iniciar sesion y revisar navegacion, tablas, idioma y tema.
- Revisar storage/logs/laravel.log y storage/logs/queue-cron.log si existe una incidencia.

## Reversion

Los releases viven en /home3/codeshor/mineos-releases y se conservan los cinco mas recientes. Para regresar, enlazar /home3/codeshor/mineos-app al release anterior, ejecutar php artisan optimize desde ese release y repetir el health check. Si una migracion no es compatible hacia atras, evaluar la reversion de datos antes de cambiar el enlace.
