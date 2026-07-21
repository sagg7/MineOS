# MineOS: Guia Funcional, Uso y Pruebas Manuales

Fecha: 2026-05-06

## 1. Proposito del software

MineOS es un sistema operativo de captura y supervision para operacion minera. Su objetivo es centralizar, validar y auditar la informacion de turnos operativos desde dos superficies:

- consola web para supervision, validacion, catalogos, seguridad, auditoria y reporting
- app mobile para operacion de campo, captura offline-first y sincronizacion posterior

El sistema cubre el ciclo operativo de un turno:

1. crear el turno
2. registrar incidencias
3. adjuntar evidencias
4. capturar produccion
5. cerrar el turno
6. validar y conciliar el turno
7. explotar reporting y trazabilidad operativa

## 2. Alcance funcional actual

### Backend / Web

La consola web expone los siguientes modulos:

- `Dashboard`
- `Turnos`
- `Detalle de turno`
- `Validacion`
- `Centro de conflictos`
- `Auditoria operativa`
- `Catalogos operativos`
- `Reporting ejecutivo`
- `Seguridad`
- `System logs`

La API expone:

- autenticacion
- consulta de catalogos operativos
- CRUD operativo de turnos
- incidencias
- evidencias
- produccion
- cierre de turno
- validacion
- reporting operativo agregado
- reporting de productividad
- administracion de catalogos con permisos

### Mobile

La app mobile expone:

- login
- dashboard operativo
- alta de turno
- detalle de turno
- captura de incidencias
- captura de produccion
- carga de evidencias
- cierre de turno
- validacion
- centro de conflictos
- reporting operativo
- administracion mobile de catalogos segun permiso

## 3. Modelo operativo resumido

### Roles

El repo deja documentada esta decision operativa:

- usuarios, roles y grants se administran en web
- mobile no administra IAM
- mobile si puede editar catalogos operativos solo si el usuario tiene `operations.catalogs.manage`

### Credenciales sembradas por defecto

Segun el seeder del backend:

- usuario activo: `admin@mining-erp.test`
- password: `password`
- usuario inactivo: `inactive@mining-erp.test`
- password: `password`

El usuario admin tiene permisos globales y operativos. El usuario inactivo sirve para probar bloqueo de acceso.

## 4. Como usar el software

### 4.1 Arranque del backend

En `mining-erp-backend`:

1. `composer install`
2. `cp .env.example .env`
3. `php artisan key:generate`
4. `php artisan migrate --force`
5. `php artisan db:seed --force`
6. `php artisan serve`

URLs utiles:

- web local: `http://127.0.0.1:8000`
- login web: `http://127.0.0.1:8000/login`
- health API: `http://127.0.0.1:8000/api/v1/health`

### 4.2 Arranque de mobile

En `mining-erp-mobile`:

1. `flutter pub get`
2. `flutter analyze`
3. `flutter test`
4. `flutter run --dart-define=MINING_ERP_API_BASE_URL=http://10.0.2.2:8000/api/v1`

Notas:

- en emulador Android usa `10.0.2.2`
- en desktop/web local puede apuntar a `http://127.0.0.1:8000/api/v1`

### 4.3 Flujo recomendado de uso web

1. Iniciar sesion en `/login`
2. Revisar `Dashboard`
3. Entrar a `Turnos` para ver el inventario operativo
4. Abrir un turno para revisar detalle, incidencias, produccion y evidencias
5. Validar turnos desde `Validacion`
6. Revisar `Reporting ejecutivo`
7. Administrar catalogos desde `Catalogos operativos`
8. Revisar seguridad desde `Seguridad`
9. Revisar trazabilidad desde `Auditoria operativa` y `Centro de conflictos`

### 4.4 Flujo recomendado de uso mobile

1. Iniciar sesion
2. Revisar el dashboard operativo
3. Crear un nuevo turno
4. Abrir el detalle del turno
5. Registrar incidencias
6. Registrar produccion
7. Adjuntar evidencias
8. Cerrar el turno cuando corresponda
9. Validar si el usuario tiene permiso
10. Revisar conflictos si hubo captura offline o revision obsoleta
11. Consultar reporting operativo
12. Revisar catalogos en administracion mobile si el usuario tiene permiso

## 5. Reglas de negocio visibles para usuario

- solo se puede registrar produccion en turnos abiertos
- solo se pueden registrar incidencias en turnos abiertos
- el cierre de turno solo aplica a turnos abiertos
- una evidencia puede vincularse a una incidencia del mismo turno o quedar general
- la validacion queda persistida con decision, notas, revisor y fecha
- si la revision del turno ya cambio en servidor, ciertas operaciones quedan en conflicto
- el auto-retry offline solo esta permitido inicialmente para `close` si el turno sigue abierto

## 6. Observabilidad y operacion

- todas las respuestas HTTP exponen `X-Request-Id`
- el backend agrega `request_id`, metodo y path al contexto de logs
- existe auditoria operativa estructurada
- existe centro de conflictos
- mobile conserva historial de conflictos y evidencia offline reciente

## 7. Checklist de pruebas manuales

La siguiente bateria esta pensada para QA funcional, smoke de release y validacion UAT.

### 7.1 Pruebas de arranque

- backend responde en `/api/v1/health`
- login web carga sin errores visuales
- app mobile abre y llega a login
- login web y mobile apuntan al mismo entorno
- la base de datos esta migrada y sembrada

### 7.2 Pruebas de autenticacion

- login web exitoso con `admin@mining-erp.test / password`
- login mobile exitoso con `admin@mining-erp.test / password`
- login fallido con password incorrecto
- login fallido con `inactive@mining-erp.test / password`
- logout web regresa al login
- logout mobile limpia sesion y exige reingreso

### 7.3 Dashboard web

- el dashboard carga KPIs sin errores
- la navegacion principal abre cada modulo
- dark/light switch persiste
- no hay componentes rotos en desktop

### 7.4 Dashboard mobile

- el dashboard muestra estado operativo
- se ve el estado de sync
- el boton de reporting abre `Reporting operativo`
- el acceso a conflictos abre `Centro de conflictos`
- la navegacion inferior funciona correctamente

### 7.5 Alta de turno

- crear turno con datos validos desde mobile
- validar que el nuevo turno aparece en dashboard y listado
- crear turno con datos faltantes y validar errores visibles
- confirmar que `shift_code` se genera automaticamente en backend
- confirmar persistencia de `shift_code`, `front_id`, `crew_name`, `supervisor_name`

### 7.6 Listado y detalle de turnos

- el listado web muestra turnos abiertos y cerrados
- el filtro por estado en web funciona
- el detalle web abre correctamente desde el listado
- el detalle mobile carga sin errores
- el detalle muestra incidencias, produccion, evidencias y validacion

### 7.7 Captura de incidencias

- registrar incidencia desde mobile en turno abierto
- registrar incidencia desde web si el flujo esta disponible en detalle
- validar categoria, descripcion y bandera sensible
- validar que la incidencia aparece inmediatamente en el detalle
- intentar registrar incidencia en turno cerrado y validar bloqueo

### 7.8 Captura de produccion

- registrar produccion desde mobile
- registrar produccion desde web
- validar metrica, cantidad, unidad y notas
- validar aparicion inmediata en detalle y resumen
- intentar registrar produccion en turno cerrado y validar rechazo

### 7.9 Carga de evidencias

- adjuntar evidencia general desde mobile
- adjuntar evidencia vinculada a incidencia desde mobile
- adjuntar evidencia desde web
- validar que el archivo aparece en detalle con nombre y tamano
- validar preview de imagen
- validar descarga de archivo no imagen
- intentar vincular evidencia a incidencia de otro turno y validar rechazo

### 7.10 Re-vinculacion de evidencias

- re-vincular una evidencia general a una incidencia
- re-vincular una evidencia de una incidencia a otra incidencia del mismo turno
- validar que la UI refleja el nuevo vinculo
- validar permisos del usuario para esta accion

### 7.11 Cierre de turno

- cerrar turno abierto desde mobile
- cerrar turno abierto desde API/web si aplica en la operacion
- validar que el estado cambia a `closed`
- validar que ya no se pueden agregar produccion o incidencias
- intentar cerrar dos veces y validar mensaje coherente

### 7.12 Validacion operativa

- abrir consola web de `Validacion`
- validar un turno con decision `approved`
- validar un turno con decision negativa o de atencion
- capturar notas de validacion
- revisar nombre de revisor y fecha
- validar la misma operacion desde mobile si el usuario tiene permiso

### 7.13 Catalogos operativos

- abrir `Catalogos operativos` en web
- crear frente nuevo
- editar frente existente
- eliminar frente no utilizado
- crear cuadrilla nueva
- crear categoria de incidencia nueva
- validar restricciones cuando un catalogo esta en uso
- repetir en mobile con usuario que tenga `operations.catalogs.manage`
- validar que un usuario sin permiso no ve o no puede ejecutar acciones de gestion

### 7.14 Seguridad

- abrir `/system/security`
- validar que se muestren roles y permisos esperados
- validar que los permisos operativos del admin esten presentes
- confirmar que mobile no expone gestion de usuarios/roles

### 7.15 Reporting web

- abrir `/reporting/executive`
- validar carga inicial sin filtros
- filtrar por estado
- filtrar por frente
- filtrar por rango de fechas
- filtrar por brechas de evidencia
- validar KPIs agregados
- validar tendencias visuales
- exportar CSV
- exportar PDF

### 7.16 Reporting mobile

- abrir `Reporting operativo`
- validar carga inicial
- filtrar por estado
- filtrar por frente
- filtrar por rango de fechas
- validar tendencias
- validar callouts y prioridades por frente
- apagar conectividad y validar fallback cacheado si ya habia datos previos

### 7.17 Conflictos de sincronizacion

- generar una operacion offline en mobile
- cambiar el mismo turno en servidor para volver obsoleta la revision
- reintentar sync
- validar que se registra conflicto
- revisar `Centro de conflictos` en mobile
- revisar `Centro de conflictos` en web
- validar que el conflicto muestra turno, tipo de operacion y mensaje
- validar guided recapture para produccion, incidencia, validacion o evidencia
- validar auto-retry de `close` cuando el turno sigue abierto

### 7.18 Adjuntos offline y descartados

- capturar evidencia sin conectividad
- validar que quede como pendiente de sincronizar
- revisar que aparezca en el detalle como adjunto offline
- previsualizar el archivo local pendiente
- provocar conflicto de revision sobre una evidencia offline
- validar que aparezca en la seccion de adjuntos descartados/offline
- validar que se conserve suficiente contexto para que el usuario recapture

### 7.19 Auditoria operativa

- abrir `/operations/audit`
- validar presencia de eventos de auth
- validar presencia de eventos de operaciones
- filtrar por modulo
- filtrar por evento
- filtrar por actor
- filtrar por rango de fechas
- validar que el contexto JSON sea legible
- validar que los eventos nuevos aparezcan tras login, captura, validacion o conflicto

### 7.20 System logs

- abrir `/system/logs`
- validar que carga filas parseadas
- validar que muestre eventos auth y operations
- validar que no truene con logs vacios

### 7.21 Accesibilidad y UX

- contraste correcto en tema claro y oscuro
- acciones icon-only con tooltip o semantica
- errores visibles y comprensibles
- labels persistentes en campos criticos
- touch targets razonables en mobile
- textos sin clipping en pantallas pequenas

### 7.22 Pruebas de permisos

- usuario con permiso completo puede usar todos los modulos
- usuario sin `operations.catalogs.manage` no administra catalogos
- usuario sin `system.admin` no accede a admin API sensible
- usuario sin `shift.validation.review` no valida turnos

### 7.23 Pruebas de resiliencia offline

- abrir dashboard mobile sin conectividad despues de una corrida online
- abrir detalle de turno cacheado sin conectividad
- registrar produccion offline
- registrar incidencia offline
- adjuntar evidencia offline
- cerrar turno offline
- restaurar conectividad
- reintentar sync manual
- validar que la cola se vacia o que los conflictos se explican correctamente

## 8. Casos de borde recomendados

- turno sin incidencias
- turno con incidencias pero sin evidencias
- turno con multiples evidencias generales
- turno con validacion previa
- catalogo en uso que no debe poder eliminarse
- conflicto por revision en produccion
- conflicto por revision en evidencia
- intento de login con usuario inactivo
- export de reporting sin datos para el filtro actual

## 9. Criterio de salida manual minimo antes de release

Se recomienda no liberar si falla cualquiera de estos puntos:

- login web o mobile falla
- no se puede crear y cerrar un turno
- no se puede registrar produccion, incidencia o evidencia
- reporting no carga o no exporta
- conflictos offline no son entendibles
- auditoria no refleja eventos recientes
- permisos de catalogos o seguridad estan mal aplicados

## 10. Evidencia recomendada durante la prueba manual

Para cada corrida manual guardar:

- fecha y entorno probado
- usuario utilizado
- capturas de pantalla de login, dashboard, detalle, reporting y conflictos
- resultado de cada caso: `OK`, `Fallo`, `Bloqueado`
- request id o timestamp cuando se trate de errores backend
- pasos exactos para reproducir cualquier defecto

## 11. Ubicacion sugerida de esta guia

Este documento sirve como referencia funcional base para:

- onboarding de QA
- smoke manual antes de release
- demo interna del producto
- checklist UAT con stakeholders operativos
