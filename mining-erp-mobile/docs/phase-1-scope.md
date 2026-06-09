# Alcance Fase 1

## Objetivo
Entregar una primera version operativa del ERP Minero que cubra captura de operacion diaria, control de materiales, conciliacion base y calculo previo de pagos, con trazabilidad y controles de seguridad desde el dia 1.

## Resultado esperado
- Operacion de campo capturada en tiempo casi real.
- Conciliacion operativa visible para supervision.
- Pre-nomina y movimientos de almacen calculables con evidencia.
- Flujos sensibles con roles, auditoria y pruebas.
- Dashboards iniciales para seguimiento operativo.

## Modulos incluidos
- Operacion
- Produccion
- Topografia
- Pagos operativos
- Equipo y consumos
- Almacen
- Compras
- Seguridad
- Medio ambiente
- Reportes

## Flujos criticos
- captura de turno
- conciliacion topografica
- calculo pre-nomina
- salidas de almacen
- requisiciones y recepcion
- permisos y evidencias
- dashboards operativos

## Actores base
- supervisor de turno
- capturista de campo
- topografia
- almacenista
- compras
- nomina u operaciones administrativas
- seguridad y medio ambiente
- gerencia o coordinacion operativa
- administrador del sistema

## Capacidades minimas por modulo
### Operacion
- registrar turno, frente, supervisor, cuadrilla y observaciones
- capturar incidencias y evidencias
- cerrar turno con estatus y trazabilidad

### Produccion
- capturar volumen o avance operativo por turno
- relacionar produccion con frente y equipo
- consolidar avance diario

### Topografia
- registrar conciliacion de mediciones
- asociar diferencia, evidencia y responsable
- dejar estatus conciliado/no conciliado

### Pagos operativos
- calcular pre-nomina con base en reglas operativas aprobadas
- dejar trazabilidad de origen de datos y ajustes
- separar calculo preliminar de autorizacion final

### Equipo y consumos
- registrar uso basico de equipo e insumos por turno
- relacionar consumo con frente o actividad

### Almacen
- crear requisicion
- registrar salida
- registrar recepcion
- dejar evidencia y responsable del movimiento

### Compras
- dar seguimiento a requisiciones aprobadas
- ver estatus basico de surtido o pendiente

### Seguridad
- registrar permisos, incidentes y evidencias relevantes
- restringir acceso a flujos sensibles

### Medio ambiente
- registrar hallazgos y evidencias obligatorias de cumplimiento operativo

### Reportes
- tablero diario por turno, frente y estatus
- resumen de incidencias, conciliaciones y movimientos

## Criterios de aceptacion macro
- cada flujo critico tiene API o pantalla base y prueba automatica
- auth y autorizacion aplican por rol en flujos sensibles
- toda evidencia queda ligada a usuario, fecha y contexto operativo
- dashboards muestran informacion consistente con el dato fuente
- quality gates y checklist de seguridad corren antes de merge

## Fuera de alcance en Fase 1
- offline complejo sin aprobacion explicita
- integraciones ERP externas profundas
- optimizacion avanzada de planeacion o IA predictiva
- billing o cierre financiero completo
- microservicios o extraccion de modulos sin necesidad operativa demostrada

## Riesgos principales
- reglas de negocio de pre-nomina aun no refinadas al detalle
- taxonomia exacta de roles y permisos pendiente de cierre fino
- definiciones de evidencia obligatoria por modulo requieren refinement
- contratos entre topografia, operacion y pagos necesitan ADR de datos si crecen
