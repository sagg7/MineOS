# AGENTS.md

## Mission
Build the Mining ERP as a secure, maintainable, modular Laravel + Flutter system with minimal technical debt.

## Non-negotiable rules
1. Do not bypass the PRD or MD.
2. Do not implement business logic in controllers or UI layers.
3. Any material design decision requires an ADR.
4. Any payment, validation, warehouse, approval, or evidence flow requires tests.
5. Security-sensitive changes require Security Agent review.
6. No direct merges to main. CI must pass.
7. If a requirement is unclear, stop and raise it through the Analyst/Architect handoff.

## Stage-gated agile flow
Analysis -> Architecture -> Data Review -> Sprint Planning -> Build -> QA -> Security -> Release

## Role files
See `docs/agents/` for each specialized agent role.

## Minimum quality gates
- Pint/PHP-CS-Fixer formatting
- Larastan/PHPStan static analysis
- Pest/PHPUnit tests
- Flutter analyzer/tests for mobile changes
- Dependency scan
- Security checklist for privileged/auth/upload/export changes
- Updated docs when behavior changes

## Required artifacts
- Requirement card
- ADR for material decisions
- Test note
- Security note when applicable
- Release note
