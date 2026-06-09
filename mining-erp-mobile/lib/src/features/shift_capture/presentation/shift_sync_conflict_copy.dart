import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_conflict.dart';

String conflictLabel(
  String operationType, {
  bool uppercaseFirst = false,
}) {
  final label = switch (operationType) {
    'production' => 'produccion',
    'incident' => 'incidencia',
    'evidence' => 'evidencia',
    'validation' => 'validacion',
    'close' => 'cierre',
    _ => operationType,
  };

  if (!uppercaseFirst || label.isEmpty) {
    return label;
  }

  return '${label[0].toUpperCase()}${label.substring(1)}';
}

String conflictSupportText(ShiftSyncConflictEntry conflict) {
  return switch (conflict.operationType) {
    'production' =>
      'El turno ya habia cambiado. Abre la captura vigente y vuelve a registrar la produccion.',
    'incident' =>
      'La incidencia no se guardo en servidor. Revisa el turno actual y vuelve a documentarla si sigue activa.',
    'evidence' =>
      'El archivo anterior no se restauro. Abre el turno vigente y vuelve a adjuntarlo.',
    'validation' =>
      'La revision quedo obsoleta. Reabre la conciliacion sobre el estado actual del turno.',
    'close' =>
      'El cierre local ya no coincide con servidor. Revisa el turno vigente antes de cerrarlo otra vez.',
    _ => conflict.message,
  };
}

String conflictActionLabel(String operationType) {
  return switch (operationType) {
    'production' => 'Recapturar',
    'incident' => 'Recapturar',
    'validation' => 'Revisar',
    'evidence' => 'Adjuntar',
    _ => 'Abrir turno',
  };
}

bool conflictSupportsGuidedAction(String operationType) {
  return operationType == 'production' ||
      operationType == 'incident' ||
      operationType == 'validation' ||
      operationType == 'evidence';
}
