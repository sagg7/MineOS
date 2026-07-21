import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_incident.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_evidence.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_production.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_validation.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_segment_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/advance_measurement_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_blasting_report_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/haulage_record_summary.dart';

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
    this.segments = const [],
    this.capturedMeasurements = const [],
    this.haulageRecords = const [],
    this.blastingReport,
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
  final List<ShiftSegmentSummary> segments;
  final List<AdvanceMeasurementSummary> capturedMeasurements;
  final ShiftBlastingReportSummary? blastingReport;
  final List<HaulageRecordSummary> haulageRecords;
  final ShiftValidation? validation;
}
