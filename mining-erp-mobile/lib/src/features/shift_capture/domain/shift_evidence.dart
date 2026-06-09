final class ShiftEvidence {
  const ShiftEvidence({
    required this.id,
    required this.fileName,
    required this.sizeBytes,
    this.shiftIncidentId,
    this.mimeType,
    this.uploadedAt,
    this.isPendingSync = false,
  });

  final int id;
  final int? shiftIncidentId;
  final String fileName;
  final String? mimeType;
  final int sizeBytes;
  final String? uploadedAt;
  final bool isPendingSync;
}

final class DownloadedShiftEvidence {
  const DownloadedShiftEvidence({
    required this.fileName,
    required this.bytes,
    this.mimeType,
  });

  final String fileName;
  final List<int> bytes;
  final String? mimeType;
}
