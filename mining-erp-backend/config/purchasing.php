<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Management approval threshold
    |--------------------------------------------------------------------------
    |
    | Purchase requests whose estimated total is greater than or equal to this
    | amount (in MXN) require an explicit management authorization gate before
    | they can be ordered.
    |
    | NOTE: The following are still pending business decisions (see
    | docs/qa/business-decisions-required.md) and are intentionally NOT encoded
    | here yet:
    |   - Whether the amount is evaluated before or after IVA.
    |   - Whether the gate applies per requisition, order, vendor or period.
    |   - How to detect split purchases that dodge the gate.
    |
    */
    'management_approval_threshold' => (float) env('PURCHASING_MANAGEMENT_APPROVAL_THRESHOLD', 25000),
];
