final class ShiftBlastingReportSummary {
  const ShiftBlastingReportSummary({
    required this.id,
    required this.blastHoleCount,
    required this.blastHoleType,
    required this.loadedHoleCount,
    required this.fired,
    this.notes,
    this.photoName,
    this.photoMimeType,
    this.photoSizeBytes,
    this.createdAt,
  });

  final int id;
  final int blastHoleCount;
  final String blastHoleType;
  final int loadedHoleCount;
  final bool fired;
  final String? notes;
  final String? photoName;
  final String? photoMimeType;
  final int? photoSizeBytes;
  final String? createdAt;
}
