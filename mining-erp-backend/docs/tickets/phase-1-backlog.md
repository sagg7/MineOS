# Backlog Inicial Fase 1

## Epica 1: Fundacion de plataforma
- Historia: como equipo quiero repos separados con CI, quality gates y contratos multiagente para desarrollar con control desde el dia 1
- Historia: como administrador quiero autenticacion base, usuarios y roles semilla para proteger flujos sensibles
- Historia: como equipo quiero observabilidad minima y logging estructurado para diagnosticar errores operativos
  Detalle backend: `docs/tickets/epic-1-foundation-backend.md`

## Epica 2: Captura de turno
- Historia: como supervisor quiero registrar un turno con frente, cuadrilla y responsable para dejar la jornada trazable
- Historia: como capturista quiero adjuntar observaciones y evidencias al turno para respaldar incidencias
- Historia: como coordinacion quiero consultar estatus de turnos abiertos y cerrados para seguimiento diario
  Detalle backend: `docs/tickets/epic-2-shift-capture-backend.md`

## Epica 3: Produccion y conciliacion
- Historia: como operacion quiero registrar avance o volumen por turno para consolidar produccion diaria
- Historia: como topografia quiero conciliar mediciones contra captura operativa para identificar diferencias
- Historia: como gerencia quiero ver diferencias conciliadas y pendientes para priorizar correcciones

## Epica 4: Pre-nomina operativa
- Historia: como operaciones quiero calcular pre-nomina preliminar con base en turnos y reglas aprobadas
- Historia: como auditor interno quiero ver el origen de cada calculo y ajuste para poder rastrear discrepancias
- Historia: como autorizador quiero revisar y aprobar o rechazar ajustes antes del cierre

## Epica 5: Almacen y compras
- Historia: como usuario operativo quiero generar requisiciones de material para surtir necesidades de campo
- Historia: como almacenista quiero registrar salida y recepcion para mantener inventario trazable
- Historia: como compras quiero consultar requisiciones pendientes y su estatus para dar seguimiento

## Epica 6: Seguridad y medio ambiente
- Historia: como responsable quiero registrar permisos y evidencias obligatorias para cumplimiento operativo
- Historia: como supervisor quiero consultar incidentes o hallazgos abiertos para corregir riesgos

## Epica 7: Reportes y tableros
- Historia: como coordinacion quiero ver un dashboard diario de turnos, conciliaciones e incidencias para tomar decisiones
- Historia: como gerencia quiero un resumen de pre-nomina, almacen y hallazgos para seguimiento ejecutivo

## Tareas transversales obligatorias
- ADR de roles y permisos
- ADR de modelo de datos de captura de turno y conciliacion
- matriz de pruebas por flujo critico
- checklist de seguridad por auth, evidencias y exportaciones
- definicion de seeds de catalogos y roles
