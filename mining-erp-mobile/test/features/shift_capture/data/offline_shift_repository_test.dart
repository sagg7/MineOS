import 'dart:typed_data';

import 'package:flutter_test/flutter_test.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/api_shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/evidence_file_store.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/offline_shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_local_store.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_operation_queue.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/offline_evidence_issue.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_catalogs.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_evidence.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_incident.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_production.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_conflict.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_status.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_validation.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_segment_summary.dart';

void main() {
  group('OfflineShiftRepository', () {
    late _FakeShiftRepository remote;
    late _MemoryShiftLocalStore localStore;
    late _MemoryShiftOperationQueue queue;
    late _MemoryEvidenceFileStore evidenceFileStore;
    late OfflineShiftRepository repository;

    setUp(() {
      remote = _FakeShiftRepository();
      localStore = _MemoryShiftLocalStore();
      queue = _MemoryShiftOperationQueue();
      evidenceFileStore = _MemoryEvidenceFileStore();
      repository = OfflineShiftRepository(
        remote: remote,
        localStore: localStore,
        operationQueue: queue,
        evidenceFileStore: evidenceFileStore,
      );
    });

    test('falls back to cached catalogs when offline', () async {
      const catalogs = ShiftCatalogs(
        fronts: [CatalogOption(code: 'FR-01', label: 'Frente Norte')],
      );
      await localStore.writeCatalogs(catalogs);
      remote.catalogsError = const ShiftApiException(
        'No se pudo conectar con el backend.',
      );

      final result = await repository.getCatalogs();

      expect(result.fronts.single.code, 'FR-01');
    });

    test('queues production offline and updates cached shift optimistically',
        () async {
      final baseShift = _sampleShift();
      await localStore.writeShift(baseShift);

      remote.addProductionError = const ShiftApiException(
        'No se pudo conectar con el backend.',
      );

      final updated = await repository.addProduction(
        shiftId: baseShift.id,
        metricType: 'volume',
        quantity: 15.5,
        unit: 'm3',
        notes: 'offline production',
      );

      expect(updated.productions, hasLength(1));
      expect(updated.productions.single.metricType, 'volume');
      expect((await queue.read()), hasLength(1));
      expect((await queue.read()).single.type, 'production');
    });

    test('queues evidence offline and marks it pending sync', () async {
      final baseShift = _sampleShift();
      await localStore.writeShift(baseShift);

      remote.uploadEvidenceError = const ShiftApiException(
        'No se pudo conectar con el backend.',
      );

      final updated = await repository.uploadEvidence(
        shiftId: baseShift.id,
        bytes: Uint8List.fromList([1, 2, 3, 4]),
        fileName: 'offline.jpg',
      );

      expect(updated.evidences, hasLength(1));
      expect(updated.evidences.single.isPendingSync, isTrue);
      expect((await queue.read()), hasLength(1));
      expect((await queue.read()).single.type, 'evidence');
    });

    test('lists pending and discarded offline evidence issues', () async {
      final baseShift = _sampleShift();
      await localStore.writeShift(baseShift);

      remote.uploadEvidenceError = const ShiftApiException(
        'No se pudo conectar con el backend.',
      );

      await repository.uploadEvidence(
        shiftId: baseShift.id,
        bytes: Uint8List.fromList([1, 2, 3, 4]),
        fileName: 'offline.jpg',
      );

      await queue.writeConflicts([
        const ShiftSyncConflictEntry(
          shiftId: 7,
          shiftCode: 'SHIFT-07',
          operationType: 'evidence',
          message: 'Conflicto de revision.',
          discardedAt: '2026-04-28T16:00:00Z',
          payload: {
            'fileName': 'discarded.jpg',
            'localPath': '/tmp/discarded.jpg',
            'sizeBytes': 5120,
          },
        ),
      ]);

      final issues = await repository.listOfflineEvidenceIssues(shiftId: 7);

      expect(issues, hasLength(2));
      expect(
          issues.any(
              (item) => item.status == OfflineEvidenceIssueStatus.pendingSync),
          isTrue);
      expect(
          issues.any(
              (item) => item.status == OfflineEvidenceIssueStatus.discarded),
          isTrue);
    });

    test('can discard offline evidence issues and delete orphan local files',
        () async {
      final baseShift = _sampleShift();
      await localStore.writeShift(baseShift);

      remote.uploadEvidenceError = const ShiftApiException(
        'No se pudo conectar con el backend.',
      );

      await repository.uploadEvidence(
        shiftId: baseShift.id,
        bytes: Uint8List.fromList([7, 7, 7]),
        fileName: 'pending.jpg',
      );

      await queue.writeConflicts([
        const ShiftSyncConflictEntry(
          shiftId: 7,
          shiftCode: 'SHIFT-07',
          operationType: 'evidence',
          message: 'Conflicto descartado.',
          discardedAt: '2026-04-28T16:00:00Z',
          payload: {
            'fileName': 'discarded.jpg',
            'localPath': '/tmp/discarded.jpg',
          },
        ),
      ]);
      evidenceFileStore._files['/tmp/discarded.jpg'] =
          Uint8List.fromList([1, 2, 3]);

      final issues = await repository.listOfflineEvidenceIssues(shiftId: 7);
      final pending = issues.firstWhere((item) => item.isPendingSync);
      final discarded = issues.firstWhere((item) => item.isDiscarded);

      await repository.discardOfflineEvidenceIssue(pending);
      await repository.discardOfflineEvidenceIssue(discarded);

      expect(await queue.read(), isEmpty);
      expect(await queue.readConflicts(), isEmpty);
      expect(evidenceFileStore._files.containsKey(pending.localPath), isFalse);
      expect(
          evidenceFileStore._files.containsKey(discarded.localPath), isFalse);
    });

    test('queues evidence relink offline and updates cached shift', () async {
      final baseShift = _sampleShift(
        incidents: const [
          ShiftIncident(
            id: 11,
            category: 'safety',
            description: 'Uso de EPP',
            isSensitive: false,
          ),
        ],
        evidences: const [
          ShiftEvidence(
            id: 21,
            shiftIncidentId: null,
            fileName: 'evidence.jpg',
            mimeType: 'image/jpeg',
            sizeBytes: 4096,
            uploadedAt: '2026-04-23T08:00:00Z',
          ),
        ],
      );
      await localStore.writeShift(baseShift);

      remote.relinkEvidenceError = const ShiftApiException(
        'No se pudo conectar con el backend.',
      );

      final updated = await repository.relinkEvidence(
        shiftId: baseShift.id,
        evidenceId: 21,
        shiftIncidentId: 11,
      );

      expect(updated.evidences.single.shiftIncidentId, 11);
      expect((await queue.read()), hasLength(1));
      expect((await queue.read()).single.type, 'evidence_relink');
    });

    test('syncPending flushes queue and updates sync status', () async {
      final baseShift = _sampleShift();
      await localStore.writeShift(baseShift);

      await queue.enqueue(
        const QueuedShiftOperation(
          type: 'production',
          shiftId: 7,
          payload: {
            'metricType': 'volume',
            'quantity': 20.0,
            'unit': 'm3',
            'notes': 'queued',
          },
        ),
      );

      remote.shiftById[7] = _sampleShift(
        productions: const [
          ShiftProduction(
            id: 99,
            metricType: 'volume',
            quantity: 20,
            unit: 'm3',
            notes: 'queued',
          ),
        ],
      );

      final status = await repository.syncPending();

      expect(status.pendingOperations, 0);
      expect(status.lastSuccessfulSyncAt, isNotNull);
      expect(remote.productionCalls, 1);
      expect((await localStore.readShift(7))?.productions, hasLength(1));
    });

    test('syncPending replaces local shift and drops operation on conflict',
        () async {
      final baseShift = _sampleShift();
      final currentShift = ShiftSummary(
        id: baseShift.id,
        shiftCode: baseShift.shiftCode,
        frontId: baseShift.frontId,
        crewName: baseShift.crewName,
        supervisorName: baseShift.supervisorName,
        status: 'closed',
        revision: '2026-04-22T09:30:00Z',
        closedAt: '2026-04-22T09:30:00Z',
        incidents: baseShift.incidents,
        evidences: baseShift.evidences,
        productions: baseShift.productions,
        validation: baseShift.validation,
      );
      await localStore.writeShift(baseShift);

      await queue.enqueue(
        const QueuedShiftOperation(
          type: 'production',
          shiftId: 7,
          payload: {
            'metricType': 'volume',
            'quantity': 20.0,
            'unit': 'm3',
            'notes': 'queued',
            'clientRevision': '2026-04-22T08:00:00Z',
          },
        ),
      );

      remote.addProductionError = ShiftConflictException(
        message: 'El turno cambio en servidor antes de aplicar la operacion.',
        currentShift: currentShift,
        clientRevision: '2026-04-22T08:00:00Z',
        currentRevision: currentShift.revision,
      );

      final status = await repository.syncPending();

      expect(status.pendingOperations, 0);
      expect((await localStore.readShift(7))?.status, 'closed');
      expect((await queue.read()), isEmpty);
      expect((await queue.readConflicts()), hasLength(1));
      expect((await queue.readConflicts()).single.operationType, 'production');
    });

    test(
        'syncPending retries close with current revision when shift is still open',
        () async {
      final baseShift = _sampleShift();
      final currentShift = ShiftSummary(
        id: baseShift.id,
        shiftCode: baseShift.shiftCode,
        frontId: baseShift.frontId,
        crewName: baseShift.crewName,
        supervisorName: baseShift.supervisorName,
        status: 'open',
        revision: '2026-04-22T09:30:00Z',
        incidents: baseShift.incidents,
        evidences: baseShift.evidences,
        productions: baseShift.productions,
        validation: baseShift.validation,
      );
      await localStore.writeShift(baseShift);
      remote.shiftById[7] = ShiftSummary(
        id: baseShift.id,
        shiftCode: baseShift.shiftCode,
        frontId: baseShift.frontId,
        crewName: baseShift.crewName,
        supervisorName: baseShift.supervisorName,
        status: 'closed',
        revision: '2026-04-22T09:35:00Z',
        closedAt: '2026-04-22T09:35:00Z',
        incidents: baseShift.incidents,
        evidences: baseShift.evidences,
        productions: baseShift.productions,
        validation: baseShift.validation,
      );

      await queue.enqueue(
        const QueuedShiftOperation(
          type: 'close',
          shiftId: 7,
          payload: {
            'clientRevision': '2026-04-22T08:00:00Z',
          },
        ),
      );

      remote.closeError = ShiftConflictException(
        message: 'El turno cambio en servidor antes de cerrar.',
        currentShift: currentShift,
        clientRevision: '2026-04-22T08:00:00Z',
        currentRevision: currentShift.revision,
      );

      final status = await repository.syncPending();

      expect(status.pendingOperations, 0);
      expect(remote.closeCalls, 2);
      expect(remote.closeClientRevisions, [
        '2026-04-22T08:00:00Z',
        '2026-04-22T09:30:00Z',
      ]);
      expect((await queue.readConflicts()), isEmpty);
      expect((await localStore.readShift(7))?.status, 'closed');
    });
  });
}

final class _FakeShiftRepository implements ShiftRepository {
  ShiftCatalogs catalogs = const ShiftCatalogs();
  ShiftApiException? catalogsError;
  ShiftApiException? addProductionError;
  ShiftApiException? uploadEvidenceError;
  ShiftApiException? relinkEvidenceError;
  ShiftApiException? closeError;
  int productionCalls = 0;
  int closeCalls = 0;
  final List<String?> closeClientRevisions = <String?>[];
  final Map<int, ShiftSummary> shiftById = {
    7: _sampleShift(),
  };

  @override
  Future<ShiftSummary> addIncident({
    required int shiftId,
    required String category,
    required String description,
    required bool isSensitive,
    String? clientRevision,
  }) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSummary> addProduction({
    required int shiftId,
    required String metricType,
    required double quantity,
    required String unit,
    String? notes,
    String? clientRevision,
  }) async {
    if (addProductionError case final error?) {
      throw error;
    }
    productionCalls += 1;
    return shiftById[shiftId]!;
  }

  @override
  Future<ShiftSummary> addBlastingReport({
    required int shiftId,
    required int blastHoleCount,
    required String blastHoleType,
    required int loadedHoleCount,
    required bool fired,
    String? notes,
    Uint8List? photoBytes,
    String? photoFileName,
    String? clientRevision,
  }) async {
    return shiftById[shiftId]!;
  }

  @override
  Future<ShiftSummary> addHaulageRecord({
    required int shiftId,
    required String equipmentType,
    required String operatorName,
    String? frontId,
    int? bucketCount,
    int? tripCount,
    String? notes,
    required List<Map<String, dynamic>> lines,
    String? clientRevision,
  }) async {
    return shiftById[shiftId]!;
  }

  @override
  Future<ShiftSummary> closeSegment({
    required int shiftId,
    required int segmentId,
    String? clientRevision,
  }) async {
    return shiftById[shiftId]!;
  }

  @override
  Future<ShiftSummary> close(
    int shiftId, {
    String? clientRevision,
  }) async {
    closeCalls += 1;
    closeClientRevisions.add(clientRevision);
    if (closeError case final error?) {
      closeError = null;
      throw error;
    }
    return shiftById[shiftId]!;
  }

  @override
  Future<ShiftSummary> create({
    required String frontId,
    required String crewName,
    required String supervisorName,
    String? notes,
  }) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSummary> startOperationalShift({
    required String supervisorName,
    required List<ShiftSegmentSummary> segments,
    String? notes,
    int? previousShiftId,
    String? previousFrontId,
    String? previousCrewCode,
    double? previousAdvanceMeters,
    double? previousMeasuredVolume,
    String? previousMeasurementComments,
    String? previousMeasuredAt,
  }) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftCatalogs> getCatalogs() async {
    if (catalogsError case final error?) {
      throw error;
    }
    return catalogs;
  }

  @override
  Future<ShiftSummary> getById(int shiftId) async => shiftById[shiftId]!;

  @override
  Future<List<ShiftSummary>> list({String? status}) async => shiftById.values
      .where((shift) => status == null || shift.status == status)
      .toList();

  @override
  Future<ShiftSummary> reviewValidation({
    required int shiftId,
    required String decision,
    String? notes,
    String? clientRevision,
  }) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSyncStatus> getSyncStatus() async => const ShiftSyncStatus();

  @override
  Future<ShiftSyncStatus> syncPending() async => const ShiftSyncStatus();

  @override
  Future<List<OfflineEvidenceIssue>> listOfflineEvidenceIssues({
    int? shiftId,
  }) async =>
      const [];

  @override
  Future<DownloadedShiftEvidence> loadOfflineEvidence({
    required String localPath,
    required String fileName,
    String? mimeType,
  }) async {
    return DownloadedShiftEvidence(
      fileName: fileName,
      bytes: const [104, 101, 108, 108, 111],
      mimeType: mimeType,
    );
  }

  @override
  Future<ShiftSummary> uploadEvidence({
    required int shiftId,
    required Uint8List bytes,
    required String fileName,
    int? shiftIncidentId,
    String? clientRevision,
  }) async {
    if (uploadEvidenceError case final error?) {
      throw error;
    }
    return shiftById[shiftId]!;
  }

  @override
  Future<DownloadedShiftEvidence> downloadEvidence({
    required int shiftId,
    required int evidenceId,
  }) async {
    return const DownloadedShiftEvidence(
      fileName: 'evidence.txt',
      bytes: [104, 101, 108, 108, 111],
      mimeType: 'text/plain',
    );
  }

  @override
  Future<ShiftSummary> relinkEvidence({
    required int shiftId,
    required int evidenceId,
    int? shiftIncidentId,
  }) async {
    if (relinkEvidenceError case final error?) {
      throw error;
    }

    final shift = shiftById[shiftId]!;
    return ShiftSummary(
      id: shift.id,
      shiftCode: shift.shiftCode,
      frontId: shift.frontId,
      crewName: shift.crewName,
      supervisorName: shift.supervisorName,
      status: shift.status,
      createdAt: shift.createdAt,
      operationalDate: shift.operationalDate,
      revision: shift.revision,
      notes: shift.notes,
      closedAt: shift.closedAt,
      incidents: shift.incidents,
      evidences: shift.evidences
          .map(
            (evidence) => evidence.id == evidenceId
                ? ShiftEvidence(
                    id: evidence.id,
                    shiftIncidentId: shiftIncidentId,
                    fileName: evidence.fileName,
                    mimeType: evidence.mimeType,
                    sizeBytes: evidence.sizeBytes,
                    uploadedAt: evidence.uploadedAt,
                    isPendingSync: evidence.isPendingSync,
                  )
                : evidence,
          )
          .toList(),
      productions: shift.productions,
      validation: shift.validation,
    );
  }
}

final class _MemoryShiftLocalStore extends ShiftLocalStore {
  _MemoryShiftLocalStore();

  ShiftCatalogs? _catalogs;
  final Map<int, ShiftSummary> _shifts = <int, ShiftSummary>{};
  List<ShiftSummary> _shiftList = const [];

  @override
  Future<ShiftCatalogs?> readCatalogs() async => _catalogs;

  @override
  Future<void> writeCatalogs(ShiftCatalogs catalogs) async {
    _catalogs = catalogs;
  }

  @override
  Future<List<ShiftSummary>> readShiftList() async => _shiftList;

  @override
  Future<void> writeShiftList(List<ShiftSummary> shifts) async {
    _shiftList = shifts;
    for (final shift in shifts) {
      _shifts[shift.id] = shift;
    }
  }

  @override
  Future<ShiftSummary?> readShift(int shiftId) async => _shifts[shiftId];

  @override
  Future<void> writeShift(ShiftSummary shift) async {
    _shifts[shift.id] = shift;
    _shiftList = [
      shift,
      ..._shiftList.where((item) => item.id != shift.id),
    ];
  }
}

final class _MemoryShiftOperationQueue extends ShiftOperationQueue {
  _MemoryShiftOperationQueue();

  List<QueuedShiftOperation> _operations = <QueuedShiftOperation>[];
  String? _lastSyncAt;
  List<ShiftSyncConflictEntry> _conflicts = <ShiftSyncConflictEntry>[];

  @override
  Future<List<QueuedShiftOperation>> read() async => List.of(_operations);

  @override
  Future<void> write(List<QueuedShiftOperation> operations) async {
    _operations = List.of(operations);
  }

  @override
  Future<void> enqueue(QueuedShiftOperation operation) async {
    _operations = [..._operations, operation];
  }

  @override
  Future<String?> readLastSuccessfulSyncAt() async => _lastSyncAt;

  @override
  Future<void> writeLastSuccessfulSyncAt(String value) async {
    _lastSyncAt = value;
  }

  @override
  Future<List<ShiftSyncConflictEntry>> readConflicts() async =>
      List.of(_conflicts);

  @override
  Future<void> writeConflicts(List<ShiftSyncConflictEntry> conflicts) async {
    _conflicts = List.of(conflicts);
  }

  @override
  Future<void> addConflict(ShiftSyncConflictEntry conflict) async {
    _conflicts = [conflict, ..._conflicts];
  }
}

final class _MemoryEvidenceFileStore extends EvidenceFileStore {
  _MemoryEvidenceFileStore();

  final Map<String, Uint8List> _files = <String, Uint8List>{};
  Set<String> lastRetainedPaths = <String>{};

  @override
  Future<PendingEvidenceFile> save({
    required Uint8List bytes,
    required String fileName,
  }) async {
    final path = '/tmp/$fileName';
    _files[path] = bytes;
    return PendingEvidenceFile(path: path, sizeBytes: bytes.length);
  }

  @override
  Future<Uint8List> read(String path) async => _files[path]!;

  @override
  Future<void> delete(String path) async {
    _files.remove(path);
  }

  @override
  Future<void> prune({
    required Set<String> retainedPaths,
    required Duration maxAge,
  }) async {
    lastRetainedPaths = retainedPaths;
  }
}

ShiftSummary _sampleShift({
  List<ShiftIncident> incidents = const [],
  List<ShiftEvidence> evidences = const [],
  List<ShiftProduction> productions = const [],
  ShiftValidation? validation,
}) {
  return ShiftSummary(
    id: 7,
    shiftCode: 'SHIFT-07',
    frontId: 'FR-07',
    crewName: 'CREW-SIERRA',
    supervisorName: 'Saul Garcia',
    status: 'open',
    revision: '2026-04-22T08:00:00Z',
    incidents: incidents,
    evidences: evidences,
    productions: productions,
    validation: validation,
  );
}
