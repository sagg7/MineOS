# ADR 0005: Agentic Governance and Security Review

## Status
Accepted

## Context
El proyecto depende de agentes especializados para discovery, arquitectura, implementacion, QA y release. Sin reglas claras, esa orquestacion aumenta riesgo operacional y de seguridad.

## Decision
Adoptar workflows simples con agentes de alcance limitado, handoffs obligatorios, validacion de outputs y revision humana en seguridad, contratos, datos y release.

## Consequences
- Los agentes no operan con autonomia amplia por defecto.
- Todo flujo sensible debe dejar evidencia suficiente para auditoria.
- Los quality gates incluyen validacion tecnica y controles de seguridad agentic.
