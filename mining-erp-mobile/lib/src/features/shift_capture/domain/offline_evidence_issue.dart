final class OfflineEvidenceIssue {
  const OfflineEvidenceIssue({
    required this.shiftId,
    required this.fileName,
    required this.localPath,
    required this.status,
    required this.recordedAt,
    this.shiftIncidentId,
    this.mimeType,
    this.sizeBytes,
    this.message,
  });

  final int shiftId;
  final int? shiftIncidentId;
  final String fileName;
  final String localPath;
  final String status;
  final String recordedAt;
  final String? mimeType;
  final int? sizeBytes;
  final String? message;

  bool get isPendingSync => status == OfflineEvidenceIssueStatus.pendingSync;
  bool get isDiscarded => status == OfflineEvidenceIssueStatus.discarded;
}

abstract final class OfflineEvidenceIssueStatus {
  static const String pendingSync = 'pending_sync';
  static const String discarded = 'discarded';
}
