# Operational Alignment Backlog

Date: 2026-06-26
Status: Proposed
Scope: Product backlog derived from the latest validated business conversation

## Backlog Objective

Translate the clarified operational flow into implementable epics and stories that can be executed without losing traceability across backend, web, mobile, data, and workflow automation.

## Epic 1. Shift Model Redesign

### Goal

Support the real mining shift flow with multiple fronts, multiple crews, prior-shift measurements, blast closure data, and haulage records.

### Stories

1. As a supervisor, I need to start a current shift after capturing previous-shift measurements so that operation reflects the real sequence in the field.
2. As a supervisor, I need one shift to contain multiple front and crew assignments so that I do not split one real operation into fake separate shifts.
3. As a supervisor, I need to register blast closure data so that end-of-shift technical information is auditable.
4. As an operator lead, I need to register scooptram movements so that production-related haulage is traceable.
5. As an operator lead, I need to register low-profile haulage trips so that transport activity can be audited by origin and destination.
6. As management, I need a shift model that distinguishes measurement, execution, and closure so that downstream modules can trust the data lifecycle.

### Technical tasks

- create `shift_segments` table
- create `advance_measurements` table
- create `shift_blasting_reports` table
- create `haulage_records` table
- create `haulage_assignments` or `haulage_lines` table
- adapt API contracts for mobile
- preserve legacy shift reads during migration

## Epic 2. Mobile Operation Flow Redesign

### Goal

Rebuild mobile shift capture around the actual field sequence.

### Stories

1. As a supervisor, I need to choose the previous shift front and crew quickly so that my next capture starts from the right context.
2. As a supervisor, I need to record previous-shift advance with comments and an optional photo so that topography and supervision can compare later.
3. As a supervisor, I need to select the current shift front and crew and start the shift so that the app reflects the active operation.
4. As a supervisor, I need to add several fronts and crews to the same shift so that mixed field operations can be reported correctly.
5. As a supervisor, I need a dedicated blast closure screen so that I can capture end-of-shift drilling and firing data without mixing it with generic notes.
6. As a supervisor, I need dedicated scooptram and low-profile forms so that haulage data is easy to capture and review.
7. As operations control, I need overdue-report reminders so that missing shift reports are surfaced automatically.

### Technical tasks

- redesign `CreateShiftScreen`
- redesign `ShiftDetailScreen`
- add dedicated forms for measurement, blast, scooptram, and low-profile capture
- add local persistence for the new entities
- add scheduled reminder configuration support

## Epic 3. Topography Alignment

### Goal

Make topography front-centric and automatically reconciled against pending shifts.

### Stories

1. As a topography user, I need to select a front and see all shifts pending measurement so that I do not manually search for them.
2. As a topography user, I need the system to compare total measured output against the sum of selected shifts so that I can identify discrepancies quickly.
3. As a topography user, I need timestamped measurements and optional photos so that the record is trustworthy.

### Technical tasks

- create pivot relation between topography conciliations and shifts
- replace single `shift_id` dependency with multi-shift selection
- change measurement date from date to datetime
- add photo evidence support
- update reporting and conflict logic

## Epic 4. Payroll Workflow Completion

### Goal

Transform payroll from a calculation CRUD into an approval workflow with employee acknowledgement and management authorization.

### Stories

1. As payroll, I need predefined weekly periods and custom date ranges so that I can run payroll according to operation needs.
2. As payroll, I need the week start day to be configurable so that each project can align periods to its real schedule.
3. As payroll, I need filters by project, shift, and employee so that I can narrow the calculation set.
4. As payroll, I need to add manual bonuses with free-text justification so that exceptional adjustments remain auditable.
5. As an employee, I need to receive my individual payroll summary by link so that I can review and sign it.
6. As payroll, I need to know who has not signed and trigger reminders after 12 hours so that the cycle does not stall.
7. As direction, I need a final authorization step so that payroll is not closed without executive approval.

### Technical tasks

- create `payroll_periods` table
- create `payroll_runs` table
- create `payroll_run_lines` table
- create `payroll_bonuses` table
- create `payroll_acknowledgements` table
- create approval status flow for payroll run
- create reminder scheduler
- prepare channel abstraction for WhatsApp delivery

## Epic 5. Supply Chain Approval Deepening

### Goal

Add item master ownership, amount-based authorization, and visual blocker tracing to requisition, purchasing, and reception.

### Stories

1. As purchasing, I need to manage the item master so that requisitions use controlled item data.
2. As a resident, I need to approve requisitions formally so that field demand is validated before purchasing.
3. As management, I need requests above 25,000 MXN to require my authorization so that large purchases are controlled.
4. As warehouse and purchasing, I need a visual blocker board so that I can see where each request is stuck and who owns the next action.

### Technical tasks

- create `supply_items` table and CRUD
- add requisition amount fields if missing
- add approval stage and management gate
- add blocker visualization to action center or dedicated page
- extend notifications for approval escalations

## Epic 6. Safety Talks, Onboarding, and Employee Files

### Goal

Introduce a formal employee compliance area for daily safety talks, onboarding training, and paperwork.

### Stories

1. As a safety officer, I need to register the daily safety talk with photo evidence so that the day is documented.
2. As a safety officer, I need to record onboarding training for new hires so that entry compliance is explicit.
3. As HR or safety, I need each employee to have a paperwork section so that documents and training history live in one place.
4. As management, I need onboarding evidence to be part of the employee record so that audits can be answered easily.

### Technical tasks

- create `employees` table if current user model is insufficient
- create `employee_documents` table
- create `safety_talks` table
- create `training_sessions` table
- create `training_attendance` table
- add evidence attachments and web CRUDs

## Epic 7. Warehouse Consumption Allocation Redesign

### Goal

Support type-based required fields and multi-destination allocations for warehouse output.

### Stories

1. As warehouse, I need the system to ask for equipment, machinery, or destination depending on consumption type so that capture matches the real movement.
2. As warehouse, I need to split one output across several destinations so that distributed use is traceable.
3. As reporting, I need allocation detail by front, equipment, machinery, or location so that consumption analysis is meaningful.

### Technical tasks

- create `warehouse_consumption_allocations` table
- classify consumption types
- add conditional validation by type
- update web forms and reports

## Epic 8. Deadline and Reminder Automation

### Goal

Ensure the platform reacts when expected actions are delayed.

### Stories

1. As operations control, I need the system to notify when a shift report has not been uploaded by the configured hour so that I can intervene.
2. As payroll, I need reminders after 12 hours for unsigned payroll summaries so that the process completes faster.
3. As management, I need escalations on stalled approvals so that blockers do not remain invisible.

### Technical tasks

- create scheduler jobs for report deadlines
- create scheduler jobs for payroll acknowledgement reminders
- store reminder policy settings
- reuse current notification infrastructure

## Delivery Order

### Wave 1

- Epic 1
- Epic 2

### Wave 2

- Epic 3
- Epic 4

### Wave 3

- Epic 5
- Epic 7

### Wave 4

- Epic 6
- Epic 8

## Dependency Notes

- Epic 1 is the main dependency for Epic 3 and a strong dependency for Epic 4
- Epic 4 should not finalize until reminder automation from Epic 8 is available
- Epic 5 and Epic 7 can progress in parallel once item master and allocation concepts are approved
- Epic 6 can proceed in parallel with Waves 2 and 3 if product priorities change
