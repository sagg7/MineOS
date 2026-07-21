import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/haulage_line_summary.dart';

final class HaulageRecordSummary {
  const HaulageRecordSummary({
    required this.id,
    required this.equipmentType,
    required this.operatorName,
    this.frontId,
    this.bucketCount,
    this.tripCount,
    this.notes,
    this.createdAt,
    this.lines = const [],
  });

  final int id;
  final String equipmentType;
  final String operatorName;
  final String? frontId;
  final int? bucketCount;
  final int? tripCount;
  final String? notes;
  final String? createdAt;
  final List<HaulageLineSummary> lines;
}
