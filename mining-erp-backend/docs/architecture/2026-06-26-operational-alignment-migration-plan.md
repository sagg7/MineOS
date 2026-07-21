# Operational Alignment Migration Plan

Date: 2026-06-26
Status: Complete
Scope: Preserve current platform value while evolving the domain model toward the clarified mining workflow

## Objective

Introduce the new operational model without breaking the current platform, current data, or already-working admin and reporting surfaces.

## Current Execution Status

### Implemented in this slice

- additive schema for the new operational core:
  - `shift_segments`
  - `advance_measurements`
  - `shift_blasting_reports`
  - `haulage_records`
  - `haulage_lines`
- additive schema for topography pivot:
  - `topography_conciliation_shift`
- additive schema foundations for later phases:
  - payroll periods, runs, lines, bonuses, acknowledgements
  - supply items
  - employees, employee documents
  - safety talks, training sessions, training attendance
  - warehouse consumption allocations
  - workflow deadline policies
  - purchase management-approval gate fields for requests above MXN 25,000
- data backfill for:
  - existing shifts into `shift_segments`
  - existing topography rows into `topography_conciliation_shift`
- compatibility expansion on shift payloads:
  - `segments`
  - `captured_measurements`
- new operational start API contract:
  - `POST /api/v1/shift-operations/start`
- mobile repository support for the new operational start contract
- mobile create-shift UI replacement for:
  - previous-shift measurement capture
  - multi-front and multi-crew shift start
  - bilingual operational copy for the new sequence
- web CRUD foundations for:
  - `shift_segments`
  - `advance_measurements`
- web CRUD and embedded admin flows for:
  - payroll periods
  - payroll runs
  - payroll run lines with text-justified bonuses
  - payroll acknowledgements review inbox
  - employees
  - employee documents
  - safety talks
  - training sessions
  - supply items
  - workflow deadline policies
  - warehouse consumption allocations
  - purchase requests with management approval gate visibility
- web workflow screens for:
  - `shift_blasting_reports`
  - `haulage_records`
- topography multi-shift foundations:
  - automatic suggestion of unlinked shifts by front
  - automatic reported-volume calculation from selected shifts
  - pivot synchronization between reconciliation and selected shifts
- employee profile expansion:
  - employee documents editable from employee record
  - onboarding training visible from employee record
- deadline automation:
  - scheduled check for missing shift reports
  - scheduled payroll acknowledgement reminders
- supply-chain governance:
  - purchase ordering now blocks above MXN 25,000 until management approval is recorded
- escalation routing for high-value purchases:
  - notification when management approval is required
  - notification when management approval is granted
- reporting transition completed for:
  - operations reporting using shift segments, blasting, haulage, and topography links
  - payroll reporting using payroll runs, run lines, bonus totals, and signature queues
  - supply chain reporting using blocker stages and management-gate visibility
  - compliance reporting using topography links, safety talks, and onboarding attendance
  - action center queues using payroll acknowledgements and management-review purchase cues
- role matrix expansion for the new operational entities

### Completion note

The planned scope for the 2026-06-26 operational-alignment execution slice is implemented and validated in backend, Filament web, mobile contract changes, scheduler automation, and reporting/read-model transitions.

## Migration Principles

- preserve working catalogs, users, roles, permissions, and current notification infrastructure
- avoid destructive rewrites of current shift data until replacement flows are validated
- introduce new tables beside legacy ones first
- keep web and mobile contracts versioned where model meaning changes
- prefer additive migrations, adapters, and staged cutovers

## Architectural Strategy

### 1. Keep the current shell

The following layers should remain and be extended rather than rewritten:

- Filament admin shell
- authentication and profile
- roles and permission matrix
- notification infrastructure
- reporting shell
- mobile authentication and session handling

### 2. Replace the operational core in layers

The current shift model should become a compatibility layer while the new operation model is introduced.

Recommended new core:

- `shifts`
  - remains as operational header
- `shift_segments`
  - one row per front plus crew participation inside the shift
- `advance_measurements`
  - captures previous-shift measurements
- `shift_blasting_reports`
  - captures closure-specific drilling and firing data
- `haulage_records`
  - captures scooptram and low-profile activities
- `haulage_lines`
  - captures origin and destination details when needed

## Phase Plan

## Phase 0. Discovery freeze and contract definition

### Deliverables

- approved field dictionary
- approved workflow sequence
- API contract draft for mobile
- confirmation of reminder rules and escalation owners

### Notes

No implementation should start until:

- blast fields are confirmed
- scooptram and low-profile flows are confirmed
- payroll signature expectations are confirmed
- employee document ownership is confirmed

## Phase 1. Additive schema introduction

### Backend

- add new operation tables
- add topography-to-shifts pivot
- add payroll period and acknowledgement tables
- add supply item master table
- add employee paperwork and training tables
- add warehouse consumption allocation tables
- add scheduler policy tables if needed

### Compatibility rule

Do not remove or rename current shift, production, incident, evidence, payment, warehouse, or purchase tables in this phase.

## Phase 2. Domain services and adapters

### Backend

- create domain services that map new entities into reporting-ready summaries
- create adapters so current reports can still read meaningful data
- define versioned API serializers where mobile payloads need new structure

### Purpose

This isolates the UI transition from the persistence transition.

## Phase 3. Web admin expansion

### Implement

- new CRUD or workflow pages for:
  - shift segments
  - advance measurements
  - blasting reports
  - haulage records
  - payroll periods and runs
  - payroll run lines and bonuses
  - payroll acknowledgements as dedicated review inbox plus payroll-run workflow
  - supply item master
  - safety talks
  - training sessions
  - employee files
  - warehouse consumption allocations both embedded from equipment consumption and as dedicated CRUD

### Preserve

- current roles CRUD matrix
- current action center
- current notifications inbox

## Phase 4. Mobile flow replacement

### Replace

- simple create shift flow
- generic close shift flow
- generic production-only assumption

### New mobile sequence

1. previous-shift measurement
2. current-shift start
3. add shift segments
4. register operational closure
5. register scooptram activity
6. register low-profile activity
7. attach evidence

### Rollout rule

Support old mobile payloads temporarily until the new app release is deployed.

## Phase 5. Reporting transition

### Update

- operations reporting
- topography reporting
- payroll reporting
- supply chain reporting
- compliance reporting
- action center queues

### Goal

Reports should read new domain entities first, while preserving historical data from legacy structures.

## Phase 6. Deadline automation

### Add

- scheduled check for missing shift reports
- scheduled payroll signature reminders
- escalation rules for delayed approvals

### Current state

- scheduled checks are already wired through `mineos:process-workflow-deadlines`
- missing-shift and unsigned-payroll reminders are covered
- high-value purchase escalation routing is covered through workflow notifications on approval-required and management-approved states

### Channels

- keep current in-app and email channels
- prepare pluggable outbound service for future WhatsApp integration

## Phase 7. Legacy deprecation

### Only after validation

- deprecate old mobile create-shift assumptions
- deprecate single-shift topography dependency
- deprecate flat warehouse consumption records where allocation is mandatory

### Rule

Historical records must remain readable.

## Data Migration Notes

## Shifts

Current `shifts` rows can remain as headers.

Migration approach:

- copy current `front_id` and `crew_name` into one default `shift_segment`
- preserve existing incident, evidence, production, and validation relations
- let new turns create multiple segments going forward

## Topography

Current topography rows linked to one shift can be backfilled into the new pivot as one-row memberships.

## Payroll

Current operational payments can be treated as imported or legacy payroll lines until payroll run structures are live.

## Warehouse consumptions

Current flat consumptions can be interpreted as single-allocation rows during migration.

## Employee records

If no dedicated employee entity exists yet, evaluate whether:

- `users` can temporarily serve as employee owners
- or a true `employees` table should be introduced immediately

Preferred long-term approach: separate employees from authenticated users if workforce coverage exceeds platform users.

## API Versioning Guidance

### Keep current endpoints temporarily

- current mobile endpoints should continue to work during rollout

### Introduce versioned expansions

- add new payload shapes under:
  - `/api/v1/...` with backward-compatible fields when possible
  - `/api/v2/...` only if contract meaning changes too heavily

### Recommended rule

If one field changes semantic meaning, prefer a new field.
If one endpoint changes the operational sequence, prefer a new endpoint.

## Testing Plan

### Required before cutover

- migration tests for additive schema changes
- feature tests for new domain services
- API tests for new mobile workflows
- mobile widget and integration tests for the new sequence
- regression tests for current reports and notifications

### Critical business test packs

- multi-front multi-crew shift
- previous-shift measurement to current-shift start
- blast closure
- scooptram and low-profile capture
- topography auto-selection by front
- payroll run plus manual bonus plus reminder
- requisition above and below 25k
- onboarding training linked to employee file
- warehouse split consumption allocations

## Risks and Mitigations

### Risk

Current reports break because they assume one front per shift.

### Mitigation

Introduce a reporting adapter that aggregates shift segments into the old reporting shape during the transition.

### Risk

Mobile and backend drift during rollout.

### Mitigation

Support legacy endpoints until the new mobile app is released and validated.

### Risk

Payroll flow becomes blocked waiting for WhatsApp vendor selection.

### Mitigation

Build signature and reminder logic first with channel abstraction and current in-app plus email delivery.

### Risk

Employee records become mixed with app users.

### Mitigation

Define early whether the employee population is wider than the authenticated population.

## Recommended First Implementation Slice

The first executable slice should include:

- new shift segment model
- previous-shift measurement model
- mobile flow for measurement plus shift start
- compatibility adapter for current shift reports

This slice creates the foundation for topography, payroll, and haulage without forcing a full platform cutover in one move.
