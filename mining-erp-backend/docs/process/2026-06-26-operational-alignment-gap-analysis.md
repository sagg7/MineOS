# Operational Alignment Gap Analysis

Date: 2026-06-26
Status: Draft for implementation planning
Scope: Backend Laravel, Filament web, Flutter mobile

## Update note

As of 2026-06-29, part of this gap has already been closed in the current worktree:

- topography now supports timestamp capture plus optional evidence photo in Filament
- purchase requests now expose the current blocker stage for resident, management, buyer, and reception visibility
- warehouse consumption capture now validates split allocations against the total quantity
- payroll acknowledgements now have a public employee-facing review/sign flow and payroll runs cannot be authorized while signatures remain pending
- safety talks and training sessions now require/upload photographic evidence in Filament, and employee paperwork now supports real file uploads with automatic metadata capture
- training attendance is now visible from the employee profile and training sessions can select attendees directly
- shift creation is now unified at the persistence layer so the legacy `/shifts` contract and the richer `/shift-operations/start` flow both store segments and previous-shift measurements consistently
- payroll periods now support an operational-week mode with configurable start weekday plus manual custom ranges in Filament

The remaining gaps below should be read as the original alignment delta, not as a statement that every item is still missing.

## Objective

Contrast the current MineOS implementation against the operational flow clarified in the latest business conversation, so the team can execute product, data, and UX changes without losing the progress already built.

## Executive Summary

MineOS already has a strong base:

- role and permission management with a CRUD matrix
- operational catalogs for fronts and crews
- mobile shift creation, shift detail, evidence, incidents, and production capture
- topography, payroll, warehouse, purchasing, environmental, and reporting modules
- workflow notifications and action center

The main gap is not missing modules. The main gap is that several modules are still modeled as generic CRUDs, while the real operation requires process-specific flows with explicit domain entities, staged approvals, and deadline-driven notifications.

The biggest redesign focus should be:

1. shift operation model
2. mobile operational flow
3. topography aggregation logic
4. payroll workflow with signatures and reminders
5. supply chain approvals and blockage visibility
6. security training and employee paperwork
7. warehouse consumption distribution

## Confirmed Business Flow

### 01. Catalogs and governance

- Mine resident creates and maintains fronts
- Mine resident creates and maintains crews
- Roles and permissions must list sections with four columns:
  - create
  - view
  - update
  - delete

### 02. Mobile operation

- Supervisor selects front and crew from the previous shift
- Supervisor captures previous shift advance measurements by front, with comments and optional photo
- Supervisor selects front and crew for the current shift and starts the shift
- Supervisor can register multiple fronts and crews inside the current shift
- Supervisor closes the shift with:
  - blast hole count
  - blast hole type
  - loaded hole count
  - fired checkbox
  - optional photo
- Supervisor captures scooptram activity:
  - operator
  - front
  - bucket count
  - origin
  - destination
- Supervisor captures low-profile haulage:
  - operator
  - trip count
  - origin
  - destination
- The same operator may perform both scooptram and low-profile work
- If a report is not uploaded by a configured hour, the system must notify

### 03. Topography

- User selects a front
- System auto-selects all shifts for that front that are not yet tied to a topography measurement
- System compares topography total against the sum of all selected shifts
- Measurement date is a timestamp
- User records advance and volume
- Software confirms volume automatically
- Optional photos

### 04. Payroll

- User selects a period
- Periods can be:
  - predefined weekly periods
  - custom date range
- Weekly period start should be configurable
- Filters by project, shift, or employee
- System generates:
  - a general payroll report
  - an individual report for each employee
- Individual report is sent to the employee by WhatsApp link
- Employee signs approval
- If no signature in 12 hours, send reminder
- Payroll team can see who has not signed
- Final authorization must be sent to management
- Bonuses must allow free-text justification

### 05. Requisition, purchase, and reception

- Purchasing team owns item master data
- Resident is the approver
- Amounts above 25,000 MXN require management authorization before purchase order
- Supply chain users need a highly visual way to see where requests are blocked

### 06. Safety and employee records

- Safety officer gives a daily safety talk
- Safety officer provides onboarding training to new employees
- Evidence photo is required
- Each employee needs a paperwork section
- Onboarding training evidence must be part of that employee section

### 07. Warehouse consumptions

- Depending on the item type, the system must request:
  - equipment
  - machinery
  - destination place
- Consumption can be distributed across several destinations
- Example:
  - total output 100
  - 40 to front 1
  - 60 to front 2

## Current Coverage vs Required Behavior

## A. Roles and permissions

### Current coverage

- Covered.
- Filament role form already includes a section-per-row CRUD matrix.

### Remaining gaps

- Expand matrix with every new section introduced by the redesign
- Ensure mobile-only flows also map to permissions, not only web CRUDs

### Conclusion

No redesign required. Only maintenance and extension.

## B. Catalogs: fronts and crews

### Current coverage

- Covered in web and mobile.
- Mobile admin can manage fronts, crews, and incident categories when the session has the right grant.

### Remaining gaps

- Ownership rule is not enforced at the business level
- Resident-specific permission policy should be explicit

### Conclusion

Minor policy refinement only.

## C. Mobile shift flow

### Current coverage

- Mobile can create a shift with one front and one crew
- Mobile can add production, incidents, and evidence
- Mobile can close a shift

### Gaps

- No previous-shift measurement flow
- No multi-front or multi-crew shift composition
- No explicit start-current-shift step after previous-shift measurement
- No blast closure data model
- No scooptram flow
- No low-profile haulage flow
- No deadline-based missing-report reminders

### Conclusion

This area needs a structural redesign, not cosmetic changes.

## D. Shift domain model

### Current coverage

- One shift stores:
  - front_id
  - crew_name
  - supervisor_name
  - notes
  - status
- Related data exists for:
  - productions
  - incidents
  - evidences
  - validation

### Gaps

- One shift cannot represent multiple fronts and crews
- No concept of previous shift measurement vs current shift start
- No blast report entity
- No haulage entity
- No operator activity ledger

### Conclusion

This is the core model gap that drives most downstream work.

## E. Topography

### Current coverage

- Topography conciliation exists as a CRUD
- Front and one shift can be selected
- Difference volume is auto-calculated

### Gaps

- It is tied to a single shift, not a front-driven set of pending shifts
- Measurement date is date-only, not timestamp
- No automatic pending-shift resolution by front
- No topography photo attachments
- No explicit confirmed volume logic beyond simple difference

### Conclusion

Needs model and UX redesign around front plus shift set aggregation.

## F. Payroll

### Current coverage

- Operational payments CRUD exists
- Rate rules exist
- Workflow actions exist for recalculation and approval

### Gaps

- No configurable weekly period engine
- No range-based payroll run abstraction
- No employee-facing approval flow
- No signature tracking
- No 12-hour reminder process
- No WhatsApp delivery abstraction
- No management authorization stage
- No manual bonus register with free-text justification

### Conclusion

Current implementation is a good calculation base, but not yet a full payroll workflow.

## G. Requisition, purchase, and reception

### Current coverage

- Warehouse requisition exists
- Purchase request exists
- Reception workflow exists
- Notifications and visual reporting exist

### Gaps

- Item catalog ownership by purchasing is not modeled as its own module
- Resident approval is not formalized as a role-based gate
- Greater-than-25k authorization rule is missing
- No escalation branch for management authorization
- No explicit blocker dashboard by stage and responsible role

### Conclusion

Flow exists, but approval depth and visual bottlenecking need extension.

## H. Safety and employee records

### Current coverage

- Environmental and security-related concepts exist in a generic sense
- Evidence handling exists in the platform

### Gaps

- No daily safety talk module
- No onboarding training module
- No employee paperwork section
- No employee document repository
- No linkage between employee file and training completion

### Conclusion

This is a missing business area, not a partial one.

## I. Warehouse consumptions

### Current coverage

- Equipment and consumptions module exists
- Basic quantity, equipment, supply, shift, front, activity, and notes are captured

### Gaps

- No destination breakdown
- No type-driven required fields
- No support for multiple destinations in one output
- No consumption allocation details by front, machinery, or location

### Conclusion

Needs redesign from single flat record to header plus allocations.

## J. Notifications and deadlines

### Current coverage

- Workflow notifications exist
- Email notifications exist
- In-app inbox and action center exist

### Gaps

- No scheduled “missing report by hour” alert flow
- No payroll-signature reminder scheduler
- No management escalation branch for delayed approvals
- No WhatsApp channel abstraction yet

### Conclusion

Event notifications exist. Scheduled operational alerts still need to be built.

## Recommended Implementation Priorities

### Priority 1: operational core

- shift redesign
- mobile flow redesign
- blast and haulage entities

### Priority 2: topography and payroll

- front-based topography aggregation
- payroll periods, bonuses, employee approval, reminders

### Priority 3: supply chain approvals

- item master
- resident approval
- 25k management gate
- visual blockage board

### Priority 4: safety and employee records

- safety talk
- onboarding training
- employee paperwork

### Priority 5: warehouse consumption allocations

- destination split logic
- mandatory type-based fields

### Priority 6: scheduled automation

- late report alerts
- payroll signature reminders
- approval escalations

## Risks if we patch instead of redesign

- data model becomes contradictory
- mobile UX becomes cluttered and fragile
- reporting logic splits across ad hoc fields
- payroll approvals become hard to audit
- topography and operations stop matching consistently
- future customer corrections become more expensive

## Recommendation

Treat this as an operational alignment program, not a cosmetic refinement. The current platform should be evolved in layers, preserving existing catalogs, security, reporting shell, and notification infrastructure while redesigning the domain model where the business flow became more precise.
