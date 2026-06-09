<?php

return [
    'common' => [
        'forbidden' => 'You do not have permission to perform this action.',
    ],
    'auth' => [
        'invalid_credentials' => 'Invalid credentials.',
        'inactive_user' => 'The user is inactive.',
    ],
    'shift' => [
        'conflict_stale_revision' => 'The shift changed on the server before the operation could be applied.',
        'invalid_client_revision' => 'The revision sent by the client is invalid.',
        'incidents_open_only' => 'Incidents can only be recorded for open shifts.',
        'already_closed' => 'The shift is already closed.',
        'evidence_same_shift' => 'Evidence must be linked to an incident from the same shift.',
        'production_open_only' => 'Production can only be recorded for open shifts.',
    ],
    'validation' => [
        'approve_closed_only' => 'Only closed shifts can be approved.',
        'approve_requires_production' => 'A validation cannot be approved without recorded production.',
        'approve_requires_evidence' => 'A validation cannot be approved when incidents are missing sufficient evidence.',
    ],
    'catalog' => [
        'front_in_use' => 'The front already has associated shifts.',
        'crew_in_use' => 'The crew already has associated shifts.',
        'incident_category_in_use' => 'The category already has associated incidents.',
    ],
];
