final class ShiftSegmentSummary {
  const ShiftSegmentSummary({
    required this.id,
    required this.sequence,
    required this.frontId,
    required this.crewCode,
    this.notes,
    this.startedAt,
    this.endedAt,
  });

  final int? id;
  final int sequence;
  final String frontId;
  final String crewCode;
  final String? notes;
  final String? startedAt;
  final String? endedAt;
}
