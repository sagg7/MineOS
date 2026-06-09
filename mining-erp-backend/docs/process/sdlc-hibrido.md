# SDLC híbrido: cascada + Scrum

## Objetivo
Usar cascada en la definición macro del producto y Scrum para la ejecución iterativa sin perder control documental ni calidad.

## Estructura
### Capa 1: Cascada
Se usa para las etapas de:
- visión y alcance
- PRD
- arquitectura
- baseline de seguridad
- estrategia de pruebas
- release strategy

### Capa 2: Scrum
Dentro de cada macrofase se operan sprints de 1 o 2 semanas.

## Ceremonias mínimas
- Sprint planning
- Daily de 15 min
- Refinement
- Demo
- Retrospective
- Arquitectura semanal
- Riesgos/seguridad semanal

## Gates
### Gate 0: Discovery
- PRD aprobado
- alcance Fase 1 aprobado
- riesgos abiertos registrados

### Gate 1: Diseño
- ADRs principales aprobados
- modelo de datos inicial aprobado
- contratos API definidos

### Gate 2: Build
- historias con DoR
- pruebas unitarias mínimas
- static analysis verde

### Gate 3: QA/Hardening
- threat model revisado
- pruebas de regresión
- performance smoke

### Gate 4: Release
- checklist release completo
- monitoreo activo
- rollback documentado
