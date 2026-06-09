# Mining ERP Repo Bootstrap

Bootstrap operativo para el ERP Minero de CodeShore. Esta base ya no es solo documentacion: incluye contratos multiagente, quality gates ejecutables y una estructura lista para derivar dos repos reales, `backend` y `mobile`, con minima deuda tecnica.

## Objetivo
Entregar una base repetible para iniciar un proyecto real con:
- gobierno tecnico claro
- agentes utilizables en Codex
- quality gates ejecutables
- seguridad y trazabilidad desde el dia 1
- backend Laravel y mobile Flutter con arranque minimo

## Stack objetivo
- **Backend:** Laravel 12+ / PHP 8.3+
- **Mobile:** Flutter 3.24+
- **DB:** PostgreSQL 16+
- **Cache / queues:** Redis
- **Storage:** S3-compatible
- **Observabilidad:** Sentry + OpenTelemetry + logs estructurados
- **CI/CD:** GitHub Actions

## Estructura
- `AGENTS.md`: contrato de trabajo multiagente
- `.ai/agents/`: definicion operativa por agente
- `docs/adr/`: decisiones de arquitectura
- `docs/process/`: SDLC hibrido, DoR/DoD y trazabilidad
- `docs/security/`: baseline, threat model y seguridad agentic
- `docs/qa/`: estrategia de pruebas y checklists
- `docs/workflows/`: flujo PR y operacion
- `backend/`: base Laravel modular
- `mobile/`: base Flutter modular

## Inicio rapido
1. Revisa `AGENTS.md`.
2. Revisa `docs/process/sdlc-hibrido.md`, `docs/security/security-baseline.md` y `docs/qa/test-strategy.md`.
3. En `backend/`, instala dependencias y corre `composer qa`.
4. En `mobile/`, corre `flutter pub get`, `flutter analyze` y `flutter test`.
5. Activa CI y branch protection antes de abrir desarrollo de features.

## Operacion multiagente
- Usa `analyst` para requerimientos y criterios de aceptacion.
- Usa `architect` y `data-architect` para modulos, contratos y datos.
- Usa `security-engineer` para auth, privilegios, evidencia, integraciones y automatizacion con herramientas.
- Usa `qa-engineer` y `release-manager` para evidencia y salida a produccion.

## Principios no negociables
- Codigo legible antes que clever
- Arquitectura explicita antes que acoplamiento implicito
- Seguridad por defecto
- Observabilidad desde el dia 1
- Trazabilidad requisito -> diseno -> ticket -> codigo -> pruebas
- Cero features criticas sin pruebas automaticas y threat model basico
