<?php

return [
    'common' => [
        'forbidden' => 'No tienes permiso para realizar esta accion.',
    ],
    'auth' => [
        'invalid_credentials' => 'Credenciales invalidas.',
        'inactive_user' => 'El usuario esta inactivo.',
    ],
    'shift' => [
        'conflict_stale_revision' => 'El turno cambio en servidor antes de aplicar la operacion.',
        'invalid_client_revision' => 'La revision enviada por el cliente no es valida.',
        'incidents_open_only' => 'Solo se pueden registrar incidencias en turnos abiertos.',
        'already_closed' => 'El turno ya se encuentra cerrado.',
        'evidence_same_shift' => 'La evidencia debe relacionarse con una incidencia del mismo turno.',
        'production_open_only' => 'Solo se puede registrar produccion en turnos abiertos.',
    ],
    'validation' => [
        'approve_closed_only' => 'Solo se pueden aprobar validaciones de turnos cerrados.',
        'approve_requires_production' => 'No se puede aprobar una validacion sin produccion registrada.',
        'approve_requires_evidence' => 'No se puede aprobar una validacion con incidencias sin evidencia suficiente.',
    ],
    'catalog' => [
        'front_in_use' => 'El frente ya tiene turnos asociados.',
        'crew_in_use' => 'La cuadrilla ya tiene turnos asociados.',
        'incident_category_in_use' => 'La categoria ya tiene incidencias asociadas.',
    ],
];
