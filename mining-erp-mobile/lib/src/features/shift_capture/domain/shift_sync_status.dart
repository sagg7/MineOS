import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_conflict.dart';

final class ShiftSyncStatus {
  const ShiftSyncStatus({
    this.pendingOperations = 0,
    this.isSyncing = false,
    this.lastSuccessfulSyncAt,
    this.recentConflicts = const [],
  });

  final int pendingOperations;
  final bool isSyncing;
  final String? lastSuccessfulSyncAt;
  final List<ShiftSyncConflictEntry> recentConflicts;

  int get conflictCount => recentConflicts.length;
}
