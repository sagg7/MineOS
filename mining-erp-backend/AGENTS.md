# AGENTS.md

Este repositorio usa una orquestacion multiagente con handoffs estrictos. Cada agente tiene alcance, entradas, salidas y reglas de calidad concretas. Ningun agente debe editar fuera de su responsabilidad sin dejar handoff explicito.

## Regla de activacion
Toda tarea debe declarar:
- fase
- objetivo
- alcance
- riesgo
- criterio de aceptacion
- evidencia requerida

Si uno de estos puntos falta y no puede inferirse del contexto, el flujo vuelve a `analyst` o `architect`.

## Reglas generales
- Toda decision material de arquitectura, seguridad o datos debe quedar en ADR.
- No se modifican interfaces publicas, contratos de datos o reglas de seguridad sin actualizar docs y pruebas.
- Ningun merge a `main` sin quality gates verdes.
- Los agentes deben preferir workflows simples y composables sobre automatizacion abierta.
- Toda automatizacion con herramientas debe tener alcance minimo, trazabilidad y revision humana en cambios sensibles.
- Ningun agente puede aprobar su propio cambio en seguridad, release o contratos.

## Macrofases
1. Analisis
2. Diseno
3. Construccion
4. QA / Hardening
5. Release
6. Operacion / Mejora continua

## Agentes activos
- `analyst`: refina requerimientos, reglas de negocio, supuestos y ambiguedades
- `architect`: define modulos, contratos, ADRs, eventos y NFRs
- `data-architect`: protege modelo de datos, trazabilidad y performance operativa
- `scrum-master`: secuencia trabajo, dependencias, riesgo y readiness
- `backend-engineer`: implementa API, dominio y reglas de negocio en Laravel
- `flutter-engineer`: implementa app Flutter y flujos de operacion
- `security-engineer`: valida auth, autorizacion, secretos, exposicion de herramientas y controles
- `qa-engineer`: disena pruebas, evidencia, regresion y recomendacion de release
- `devops-engineer`: pipelines, entornos, observabilidad, despliegue y rollback
- `release-manager`: versionado, checklist final, smoke post-release y criterio de rollback

## Orden recomendado
1. `analyst`
2. `architect`
3. `data-architect`
4. `scrum-master`
5. `backend-engineer` / `flutter-engineer`
6. `security-engineer`
7. `qa-engineer`
8. `devops-engineer`
9. `release-manager`

Se puede iterar entre `architect`, `data-architect` y `security-engineer` cuando haya cambios en contratos, integraciones, evidencia documental o permisos.

## Handoffs obligatorios
Toda entrega entre agentes debe incluir:
- contexto y objetivo
- archivos tocados o propuestos
- decisiones tomadas
- supuestos activos
- riesgos
- pendientes
- pruebas corridas o validaciones pendientes
- siguiente agente esperado

## Gates minimos
- Gate 0 Discovery: PRD, alcance y riesgos abiertos registrados
- Gate 1 Design: ADRs principales, modelo de datos y contratos API definidos
- Gate 2 Build: historias listas, analisis estatico verde, pruebas minimas
- Gate 3 Hardening: threat model, regresion y smoke de performance
- Gate 4 Release: checklist completo, monitoreo activo y rollback documentado

## Buenas practicas agentic
- Usar el patron mas simple que resuelva el problema: workflow antes que agente autonomo.
- Mantener herramientas con least privilege y sin acceso sobrante.
- Validar outputs de agentes antes de ejecutar acciones o publicar cambios.
- Registrar prompts, decisiones y evidencia suficiente para reproducibilidad.
- Crear evals o checks repetibles para prompts, clasificacion, generacion estructurada y handoffs.
- Tratar secretos, PII, exports y evidencia operativa como superficies de riesgo alto.

## No negociables
- No introducir deuda tecnica silenciosa
- No dejar TODOs sin ticket
- No mezclar refactor grande con feature critica
- No aprobar codigo sin pruebas cuando el riesgo sea medio o alto
- No exponer herramientas, secretos o permisos amplios sin checklist de seguridad
