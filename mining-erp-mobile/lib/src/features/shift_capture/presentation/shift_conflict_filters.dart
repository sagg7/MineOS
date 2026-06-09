import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_conflict.dart';

List<ShiftSyncConflictEntry> filterShiftConflicts(
  List<ShiftSyncConflictEntry> conflicts, {
  String? operationType,
  String? date,
  String searchQuery = '',
}) {
  final query = searchQuery.trim().toLowerCase();

  return conflicts.where((conflict) {
    if (operationType != null && conflict.operationType != operationType) {
      return false;
    }

    if (date != null && conflictFilterDate(conflict.discardedAt) != date) {
      return false;
    }

    if (query.isEmpty) {
      return true;
    }

    return conflict.shiftCode.toLowerCase().contains(query) ||
        conflict.message.toLowerCase().contains(query);
  }).toList();
}

String conflictFilterDate(String discardedAt) {
  final parsed = DateTime.tryParse(discardedAt);
  if (parsed == null) {
    return discardedAt;
  }

  final month = parsed.month.toString().padLeft(2, '0');
  final day = parsed.day.toString().padLeft(2, '0');
  return '${parsed.year}-$month-$day';
}

List<String> availableConflictFilterDates(
  List<ShiftSyncConflictEntry> conflicts,
) {
  final dates = conflicts
      .map((item) => conflictFilterDate(item.discardedAt))
      .toSet()
      .toList()
    ..sort();

  return dates;
}
