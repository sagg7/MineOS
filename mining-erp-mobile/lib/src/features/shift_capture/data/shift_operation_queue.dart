import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_conflict.dart';

final class QueuedShiftOperation {
  const QueuedShiftOperation({
    required this.type,
    required this.shiftId,
    required this.payload,
  });

  final String type;
  final int shiftId;
  final Map<String, dynamic> payload;

  Map<String, dynamic> toJson() => {
        'type': type,
        'shiftId': shiftId,
        'payload': payload,
      };

  static QueuedShiftOperation fromJson(Map<String, dynamic> json) =>
      QueuedShiftOperation(
        type: json['type'] as String,
        shiftId: json['shiftId'] as int,
        payload: (json['payload'] as Map<String, dynamic>?) ?? const {},
      );
}

class ShiftOperationQueue {
  const ShiftOperationQueue({
    int maxConflicts = 200,
    Duration conflictRetention = const Duration(days: 30),
  })  : _maxConflicts = maxConflicts,
        _conflictRetention = conflictRetention;

  static const FlutterSecureStorage _storage = FlutterSecureStorage();
  static const String _key = 'shift_operation_queue';
  static const String _lastSyncKey = 'shift_operation_last_successful_sync_at';
  static const String _conflictsKey = 'shift_operation_sync_conflicts';
  final int _maxConflicts;
  final Duration _conflictRetention;

  Future<List<QueuedShiftOperation>> read() async {
    final raw = await _storage.read(key: _key);
    if (raw == null) {
      return const [];
    }

    final json = jsonDecode(raw) as List<dynamic>;
    return json
        .map((item) =>
            QueuedShiftOperation.fromJson(item as Map<String, dynamic>))
        .toList();
  }

  Future<void> write(List<QueuedShiftOperation> operations) {
    return _storage.write(
      key: _key,
      value: jsonEncode(operations.map((item) => item.toJson()).toList()),
    );
  }

  Future<void> enqueue(QueuedShiftOperation operation) async {
    final operations = await read();
    operations.add(operation);
    await write(operations);
  }

  Future<String?> readLastSuccessfulSyncAt() {
    return _storage.read(key: _lastSyncKey);
  }

  Future<void> writeLastSuccessfulSyncAt(String value) {
    return _storage.write(key: _lastSyncKey, value: value);
  }

  Future<List<ShiftSyncConflictEntry>> readConflicts() async {
    final raw = await _storage.read(key: _conflictsKey);
    if (raw == null) {
      return const [];
    }

    final json = jsonDecode(raw) as List<dynamic>;
    return json
        .map((item) => _conflictFromJson(item as Map<String, dynamic>))
        .toList();
  }

  Future<void> writeConflicts(List<ShiftSyncConflictEntry> conflicts) {
    final retained = _retainRecentConflicts(conflicts);
    return _storage.write(
      key: _conflictsKey,
      value: jsonEncode(retained.map(_conflictToJson).toList()),
    );
  }

  Future<void> addConflict(ShiftSyncConflictEntry conflict) async {
    final conflicts = await readConflicts();
    final next = [
      conflict,
      ...conflicts.where(
        (item) =>
            item.shiftId != conflict.shiftId ||
            item.operationType != conflict.operationType ||
            item.discardedAt != conflict.discardedAt,
      ),
    ];
    await writeConflicts(next);
  }

  List<ShiftSyncConflictEntry> _retainRecentConflicts(
    List<ShiftSyncConflictEntry> conflicts,
  ) {
    final threshold = DateTime.now().subtract(_conflictRetention);

    return conflicts
        .where((item) {
          final parsed = DateTime.tryParse(item.discardedAt);
          return parsed == null || !parsed.isBefore(threshold);
        })
        .take(_maxConflicts)
        .toList();
  }

  Map<String, dynamic> _conflictToJson(ShiftSyncConflictEntry item) => {
        'shiftId': item.shiftId,
        'shiftCode': item.shiftCode,
        'operationType': item.operationType,
        'message': item.message,
        'discardedAt': item.discardedAt,
        'clientRevision': item.clientRevision,
        'serverRevision': item.serverRevision,
        'payload': item.payload,
      };

  ShiftSyncConflictEntry _conflictFromJson(Map<String, dynamic> json) =>
      ShiftSyncConflictEntry(
        shiftId: json['shiftId'] as int,
        shiftCode: json['shiftCode'] as String,
        operationType: json['operationType'] as String,
        message: json['message'] as String,
        discardedAt: json['discardedAt'] as String,
        clientRevision: json['clientRevision'] as String?,
        serverRevision: json['serverRevision'] as String?,
        payload: (json['payload'] as Map<String, dynamic>?) ?? const {},
      );
}
