final class ShiftSyncConflictEntry {
  const ShiftSyncConflictEntry({
    required this.shiftId,
    required this.shiftCode,
    required this.operationType,
    required this.message,
    required this.discardedAt,
    this.clientRevision,
    this.serverRevision,
    this.payload = const {},
  });

  final int shiftId;
  final String shiftCode;
  final String operationType;
  final String message;
  final String discardedAt;
  final String? clientRevision;
  final String? serverRevision;
  final Map<String, dynamic> payload;
}
