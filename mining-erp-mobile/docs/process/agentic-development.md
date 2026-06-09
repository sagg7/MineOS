# Agentic Development Playbook

## Principios
- Workflow primero, agente autonomo despues.
- Herramientas minimas, permisos minimos.
- Salidas estructuradas y validadas antes de ejecutar acciones.
- Handoffs trazables entre agentes.
- Evals y checks reproducibles para tareas repetitivas.

## Patrones recomendados
- Clasificacion o routing: usar prompts y esquemas simples, con eval de precision.
- Generacion estructurada: exigir JSON/schema y validar antes de persistir o ejecutar.
- Multiagente: asignar roles claros, ownership y contrato de handoff.
- Human in the loop: obligatorio para seguridad, contratos, releases y operaciones destructivas.

## Antipatrones
- Agente unico con permisos amplios para todo el SDLC.
- Mezclar investigacion, aprobacion y ejecucion en una sola entidad.
- Ejecutar acciones sobre outputs no validados.
- Usar memoria o contexto persistente sin politica de retencion y redaccion.

## Evals minimos
- refinamiento de requerimientos
- generacion de criterios de aceptacion
- generacion de contratos estructurados
- handoff completeness
- clasificacion de riesgo o sensibilidad
