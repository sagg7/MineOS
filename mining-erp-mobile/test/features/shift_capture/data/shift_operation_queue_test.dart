import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_operation_queue.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_conflict.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('ShiftOperationQueue', () {
    setUp(() {
      FlutterSecureStorage.setMockInitialValues({});
    });

    test('prunes old conflicts and keeps recent ledger', () async {
      const queue = ShiftOperationQueue();

      await queue.writeConflicts([
        ShiftSyncConflictEntry(
          shiftId: 7,
          shiftCode: 'A-302',
          operationType: 'production',
          message: 'recent',
          discardedAt: DateTime.now().toIso8601String(),
        ),
        ShiftSyncConflictEntry(
          shiftId: 6,
          shiftCode: 'A-301',
          operationType: 'validation',
          message: 'expired',
          discardedAt: DateTime.now()
              .subtract(const Duration(days: 45))
              .toIso8601String(),
        ),
      ]);

      final conflicts = await queue.readConflicts();

      expect(conflicts, hasLength(1));
      expect(conflicts.single.message, 'recent');
    });
  });
}
