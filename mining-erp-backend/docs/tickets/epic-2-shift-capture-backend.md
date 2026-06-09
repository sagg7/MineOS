# Epica 2 Backend: Captura de turno

## Objetivo
Construir la API base para registrar, consultar y cerrar turnos con trazabilidad de responsables, incidencias y evidencias.

## Secuencia sugerida
1. modelo de datos de turno
2. endpoints CRUD base
3. cierre de turno y reglas de estado
4. incidencias y evidencias
5. consulta por filtros y estatus

## Historia BE-201: crear turno operativo

### Como
supervisor de turno

### Quiero
crear un turno con frente, supervisor, cuadrilla y contexto operativo

### Para
dejar la jornada registrada desde su inicio

### Criterios de aceptación
- [ ] existe endpoint para crear turno
- [ ] requiere campos obligatorios minimos
- [ ] asigna estado inicial consistente
- [ ] guarda usuario creador y timestamp
- [ ] hay prueba feature de creacion exitosa y validaciones

### Reglas de negocio
- un turno nace en estado `abierto`
- los campos requeridos minimos son turno, frente y responsable

### Casos negativos
- frente inexistente
- payload incompleto
- usuario sin permiso

### Seguridad / permisos
- solo rol autorizado crea turnos
- validacion estricta de input

### Observabilidad
- log de creacion de turno con ids de contexto

### QA notes
- validar respuesta consistente y campos auditables

## Historia BE-202: registrar incidencias y observaciones

### Como
capturista o supervisor

### Quiero
adjuntar observaciones e incidencias a un turno

### Para
respaldar lo ocurrido durante la jornada

### Criterios de aceptación
- [ ] existe endpoint para agregar incidencia u observacion
- [ ] se asocia a turno existente
- [ ] queda usuario autor y fecha
- [ ] soporta categoria o tipo de incidencia
- [ ] hay pruebas de autorizacion y validacion

### Reglas de negocio
- no se registra incidencia sobre turno inexistente
- incidentes sensibles deben marcarse para seguimiento

### Casos negativos
- turno cerrado cuando la regla lo prohiba
- categoria invalida
- evidencia vacia cuando sea obligatoria

### Seguridad / permisos
- permisos diferenciados para lectura y escritura
- sanitizacion de nombres de archivo cuando aplique evidencia

### Observabilidad
- auditar alta de incidencia

### QA notes
- cubrir categorias validas e invalidas

## Historia BE-203: cerrar y consultar turnos

### Como
coordinacion operativa

### Quiero
cerrar turnos y consultarlos por estatus

### Para
dar seguimiento diario a abiertos, cerrados y pendientes

### Criterios de aceptación
- [ ] existe endpoint de cierre
- [ ] no se puede cerrar dos veces
- [ ] existe listado filtrable por estado, fecha y frente
- [ ] respuesta incluye datos minimos para dashboard inicial
- [ ] hay pruebas de cierre idempotente y filtros

### Reglas de negocio
- solo turnos abiertos pueden cerrarse
- un cierre guarda usuario y fecha de cierre

### Casos negativos
- cierre de turno inexistente
- cierre duplicado
- filtros invalidos

### Seguridad / permisos
- roles autorizados para cerrar
- lectura limitada segun alcance operativo si aplica

### Observabilidad
- log de cambio de estado

### QA notes
- probar filtros combinados y estados invalidos

## Tareas técnicas

### Tarea BE-T21: ADR de modelo de datos de turno
- definir entidad turno, incidencias, evidencia y estados
- definir relaciones con frente, usuario y cuadrilla
- validacion: ADR y checklist de datos aprobados

### Tarea BE-T22: migraciones y modelos
- crear tablas y enums o constantes de estado
- agregar factories si ayudan a pruebas
- validacion: migracion y seed consistentes

### Tarea BE-T23: endpoints y requests
- implementar requests de validacion
- implementar resources o respuesta consistente
- validacion: pruebas feature cubren reglas

### Tarea BE-T24: evidencia documental
- definir almacenamiento compatible con S3/local
- definir metadatos minimos de evidencia
- validacion: archivo y metadata asociada correctamente

### Tarea BE-T25: filtros y listados
- listado por estado, fecha y frente
- ordenar por fecha de captura/cierre
- validacion: respuesta consumible por mobile y dashboards

## Dependencias
- ADR de datos de captura de turno
- catalogos base de frentes, cuadrillas y tipos de incidencia

## Riesgos
- crecimiento rapido del modelo si se mezclan captura, produccion y conciliacion en una sola iteracion
- evidencias pueden complicar permisos y almacenamiento si no se acotan desde el inicio
