import 'package:flutter_test/flutter_test.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_conflict.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/presentation/shift_conflict_filters.dart';

void main() {
  group('shift conflict filters', () {
    const conflicts = [
      ShiftSyncConflictEntry(
        shiftId: 7,
        shiftCode: 'A-302',
        operationType: 'production',
        message: 'produccion descartada',
        discardedAt: '2026-04-22T10:30:00Z',
      ),
      ShiftSyncConflictEntry(
        shiftId: 8,
        shiftCode: 'B-144',
        operationType: 'validation',
        message: 'revision descartada',
        discardedAt: '2026-04-23T11:00:00Z',
      ),
      ShiftSyncConflictEntry(
        shiftId: 9,
        shiftCode: 'B-145',
        operationType: 'incident',
        message: 'incidencia critica',
        discardedAt: 'manual-date',
      ),
    ];

    test('filters by operation type, date and search query together', () {
      final filtered = filterShiftConflicts(
        conflicts,
        operationType: 'validation',
        date: '2026-04-23',
        searchQuery: 'B-144',
      );

      expect(filtered, hasLength(1));
      expect(filtered.single.shiftCode, 'B-144');
    });

    test('returns empty list when filters are incompatible', () {
      final filtered = filterShiftConflicts(
        conflicts,
        operationType: 'validation',
        date: '2026-04-23',
        searchQuery: 'A-302',
      );

      expect(filtered, isEmpty);
    });

    test('builds stable date buckets for parsed and raw values', () {
      expect(conflictFilterDate('2026-04-23T11:00:00Z'), '2026-04-23');
      expect(conflictFilterDate('manual-date'), 'manual-date');
      expect(
        availableConflictFilterDates(conflicts),
        ['2026-04-22', '2026-04-23', 'manual-date'],
      );
    });
  });
}
