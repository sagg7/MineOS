import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_incident.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_evidence.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_production.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_validation.dart';

final class ShiftSummary {
  const ShiftSummary({
    required this.id,
    required this.shiftCode,
    required this.frontId,
    required this.crewName,
    required this.supervisorName,
    required this.status,
    this.createdAt,
    this.operationalDate,
    this.revision,
    this.notes,
    this.closedAt,
    this.incidents = const [],
    this.evidences = const [],
    this.productions = const [],
    this.validation,
  });

  final int id;
  final String shiftCode;
  final String frontId;
  final String crewName;
  final String supervisorName;
  final String status;
  final String? createdAt;
  final String? operationalDate;
  final String? revision;
  final String? notes;
  final String? closedAt;
  final List<ShiftIncident> incidents;
  final List<ShiftEvidence> evidences;
  final List<ShiftProduction> productions;
  final ShiftValidation? validation;
}
