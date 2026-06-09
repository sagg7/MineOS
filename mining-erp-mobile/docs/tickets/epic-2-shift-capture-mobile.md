# Epica 2 Mobile: Captura de turno

## Objetivo
Entregar el flujo movil inicial para crear, consultar y cerrar turnos con una UX operativa simple, rapida y trazable.

## Secuencia sugerida
1. listado de turnos
2. formulario de alta
3. detalle de turno
4. incidencias y evidencias
5. cierre de turno

## Historia MO-201: listado de turnos

### Como
coordinacion o supervisor

### Quiero
ver turnos abiertos y cerrados

### Para
dar seguimiento rapido al estado de la operacion

### Criterios de aceptación
- [ ] existe pantalla de listado
- [ ] soporta estado vacio, carga y error
- [ ] permite filtrar por estado y fecha minima
- [ ] cada item muestra datos esenciales

### Reglas de negocio
- el listado prioriza turnos abiertos

### Casos negativos
- sin red
- respuesta vacia
- filtro invalido

### Seguridad / permisos
- la pantalla solo aparece para usuarios autorizados

### Observabilidad
- registrar fallo de carga de listado

### QA notes
- probar orden y filtros visibles

## Historia MO-202: alta de turno

### Como
supervisor de turno

### Quiero
capturar un turno desde el movil

### Para
registrar la jornada sin depender de escritorio

### Criterios de aceptación
- [ ] existe formulario de alta
- [ ] valida campos obligatorios antes de enviar
- [ ] muestra feedback de exito o error
- [ ] al guardar, actualiza el listado o navega al detalle

### Reglas de negocio
- no se envia formulario incompleto
- usa catalogos sincronizados para frentes y cuadrillas

### Casos negativos
- validacion local falla
- backend rechaza payload
- catalogos no cargados

### Seguridad / permisos
- no cachear evidencia o datos sensibles sin regla definida

### Observabilidad
- registrar error de submit y tiempo de respuesta

### QA notes
- probar validaciones locales y backend rejection

## Historia MO-203: detalle, incidencias y cierre de turno

### Como
capturista o coordinacion

### Quiero
ver un turno, agregar observaciones/incidencias y cerrarlo

### Para
completar el flujo operativo desde una sola interfaz

### Criterios de aceptación
- [ ] existe pantalla de detalle
- [ ] se pueden agregar observaciones o incidencias segun permiso
- [ ] existe accion de cierre visible solo si aplica
- [ ] el estado cambia de forma consistente en UI

### Reglas de negocio
- no se muestra accion de cierre cuando ya esta cerrado
- incidencias sensibles muestran etiqueta visual

### Casos negativos
- turno ya cerrado
- permiso insuficiente
- fallo al subir evidencia

### Seguridad / permisos
- controlar visibilidad y accion por rol
- validar tipo y tamano de archivo antes de upload si aplica

### Observabilidad
- eventos de cierre y error de evidencia

### QA notes
- probar permisos diferenciados y refresh de estado

## Tareas técnicas

### Tarea MO-T21: contrato y modelos de turno
- crear DTOs/modelos de turno, incidencia y filtros
- validacion: parsing robusto de respuestas

### Tarea MO-T22: features y estado
- crear feature `shift_capture`
- definir store/controller/viewmodel
- validacion: pruebas unitarias del estado

### Tarea MO-T23: formularios y validacion
- construir formulario de alta y componentes reutilizables
- validacion: widget tests de validacion local

### Tarea MO-T24: adjuntos y evidencia
- preparar picker/preview si entra en primera iteracion
- validacion: limites de archivo controlados por UI

### Tarea MO-T25: sincronizacion de listado y detalle
- actualizar UI despues de crear o cerrar turno
- validacion: flujo extremo a extremo feliz

## Dependencias
- endpoints backend de turno, incidencias y cierre
- catalogos minimos para formulario

## Riesgos
- intentar resolver offline antes de tener el flujo online estable
- acoplar demasiado la UI al shape inicial del backend
