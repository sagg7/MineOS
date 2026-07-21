final class AdvanceMeasurementSummary {
  const AdvanceMeasurementSummary({
    required this.id,
    required this.shiftId,
    required this.frontId,
    this.crewCode,
    required this.measuredAt,
    required this.advanceMeters,
    required this.measuredVolume,
    this.comments,
  });

  final int? id;
  final int? shiftId;
  final String frontId;
  final String? crewCode;
  final String? measuredAt;
  final double advanceMeters;
  final double measuredVolume;
  final String? comments;
}
