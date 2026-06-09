# ADR 0004: Split Repositories for Backend and Mobile

## Status
Accepted

## Context
El producto necesita dos superficies con ciclos de cambio, toolchains y quality gates diferentes: backend Laravel y mobile Flutter.

## Decision
Usar dos repos reales, uno para backend y otro para mobile. Este bootstrap sirve como fuente compartida inicial y contrato de gobierno tecnico.

## Consequences
- CI, versionado y permisos pueden ajustarse por stack.
- La coordinacion documental debe mantenerse sincronizada entre repos.
- Los cambios de contrato backend/mobile requieren disciplina adicional en PRs y handoffs.
