import 'dart:typed_data';

import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/api_shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/evidence_file_store.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_local_store.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_operation_queue.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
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

final class OfflineShiftRepository implements ShiftRepository {
  OfflineShiftRepository({
    required ShiftRepository remote,
    ShiftLocalStore? localStore,
    ShiftOperationQueue? operationQueue,
    EvidenceFileStore? evidenceFileStore,
    int maxConflicts = 200,
    Duration conflictRetention = const Duration(days: 30),
    Duration offlineEvidenceRetention = const Duration(days: 30),
  })  : _remote = remote,
        _localStore = localStore ?? const ShiftLocalStore(),
        _operationQueue = operationQueue ??
            ShiftOperationQueue(
              maxConflicts: maxConflicts,
              conflictRetention: conflictRetention,
            ),
        _evidenceFileStore = evidenceFileStore ?? const EvidenceFileStore(),
        _offlineEvidenceRetention = offlineEvidenceRetention;

  final ShiftRepository _remote;
  final ShiftLocalStore _localStore;
  final ShiftOperationQueue _operationQueue;
  final EvidenceFileStore _evidenceFileStore;
  final Duration _offlineEvidenceRetention;
  bool _isSyncing = false;

  int get offlineEvidenceRetentionDays => _offlineEvidenceRetention.inDays;

  @override
  Future<ShiftCatalogs> getCatalogs() async {
    try {
      await _syncPending();
      final catalogs = await _remote.getCatalogs();
      await _localStore.writeCatalogs(catalogs);
      return catalogs;
    } on ShiftApiException catch (error) {
      final cached = await _localStore.readCatalogs();
      if (cached != null && _isConnectivityError(error)) {
        return cached;
      }
      rethrow;
    }
  }

  @override
  Future<List<ShiftSummary>> list({String? status}) async {
    try {
      await _syncPending();
      final shifts = await _remote.list(status: status);
      await _localStore.writeShiftList(shifts);
      return _filter(shifts, status);
    } on ShiftApiException catch (error) {
      final cached = await _localStore.readShiftList();
      if (cached.isNotEmpty && _isConnectivityError(error)) {
        return _filter(cached, status);
      }
      rethrow;
    }
  }

  @override
  Future<ShiftSummary> create({
    required String frontId,
    required String crewName,
    required String supervisorName,
    String? notes,
  }) async {
    final shift = await _remote.create(
      frontId: frontId,
      crewName: crewName,
      supervisorName: supervisorName,
      notes: notes,
    );
    await _localStore.writeShift(shift);
    return shift;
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
  }) async {
    final shift = await _remote.startOperationalShift(
      supervisorName: supervisorName,
      segments: segments,
      notes: notes,
      previousShiftId: previousShiftId,
      previousFrontId: previousFrontId,
      previousCrewCode: previousCrewCode,
      previousAdvanceMeters: previousAdvanceMeters,
      previousMeasuredVolume: previousMeasuredVolume,
      previousMeasurementComments: previousMeasurementComments,
      previousMeasuredAt: previousMeasuredAt,
    );
    await _localStore.writeShift(shift);
    return shift;
  }

  @override
  Future<ShiftSyncStatus> getSyncStatus() async {
    final operations = await _operationQueue.read();
    final lastSuccessfulSyncAt =
        await _operationQueue.readLastSuccessfulSyncAt();
    final recentConflicts = await _operationQueue.readConflicts();
    await _cleanupOfflineEvidenceFiles(
      operations: operations,
      conflicts: recentConflicts,
    );

    return ShiftSyncStatus(
      pendingOperations: operations.length,
      isSyncing: _isSyncing,
      lastSuccessfulSyncAt: lastSuccessfulSyncAt,
      recentConflicts: recentConflicts,
    );
  }

  @override
  Future<ShiftSyncStatus> syncPending() async {
    await _syncPending();
    return getSyncStatus();
  }

  @override
  Future<List<OfflineEvidenceIssue>> listOfflineEvidenceIssues({
    int? shiftId,
  }) async {
    final operations = await _operationQueue.read();
    final recentConflicts = await _operationQueue.readConflicts();
    await _cleanupOfflineEvidenceFiles(
      operations: operations,
      conflicts: recentConflicts,
    );

    final issues = <OfflineEvidenceIssue>[
      ...operations.where((operation) => operation.type == 'evidence').map(
            (operation) => OfflineEvidenceIssue(
              shiftId: operation.shiftId,
              shiftIncidentId: operation.payload['shiftIncidentId'] as int?,
              fileName: operation.payload['fileName'] as String,
              localPath: operation.payload['localPath'] as String,
              status: OfflineEvidenceIssueStatus.pendingSync,
              recordedAt: (operation.payload['queuedAt'] as String?) ??
                  DateTime.now().toIso8601String(),
              mimeType: operation.payload['mimeType'] as String?,
              sizeBytes: operation.payload['sizeBytes'] as int?,
              message: 'Adjunto pendiente de sincronizar.',
            ),
          ),
      ...recentConflicts
          .where(
            (conflict) =>
                conflict.operationType == 'evidence' &&
                conflict.payload['localPath'] is String &&
                conflict.payload['fileName'] is String,
          )
          .map(
            (conflict) => OfflineEvidenceIssue(
              shiftId: conflict.shiftId,
              shiftIncidentId: conflict.payload['shiftIncidentId'] as int?,
              fileName: conflict.payload['fileName'] as String,
              localPath: conflict.payload['localPath'] as String,
              status: OfflineEvidenceIssueStatus.discarded,
              recordedAt: conflict.discardedAt,
              mimeType: conflict.payload['mimeType'] as String?,
              sizeBytes: conflict.payload['sizeBytes'] as int?,
              message: conflict.message,
            ),
          ),
    ];

    final filtered = shiftId == null
        ? issues
        : issues.where((issue) => issue.shiftId == shiftId).toList();

    filtered.sort((left, right) => right.recordedAt.compareTo(left.recordedAt));
    return filtered;
  }

  @override
  Future<DownloadedShiftEvidence> loadOfflineEvidence({
    required String localPath,
    required String fileName,
    String? mimeType,
  }) async {
    final bytes = await _evidenceFileStore.read(localPath);
    return DownloadedShiftEvidence(
      fileName: fileName,
      bytes: bytes,
      mimeType: mimeType,
    );
  }

  Future<void> discardOfflineEvidenceIssue(OfflineEvidenceIssue issue) async {
    final operations = await _operationQueue.read();
    final conflicts = await _operationQueue.readConflicts();

    final filteredOperations = operations.where((operation) {
      if (operation.type != 'evidence') {
        return true;
      }

      return operation.payload['localPath'] != issue.localPath;
    }).toList();

    final filteredConflicts = conflicts.where((conflict) {
      if (conflict.operationType != 'evidence') {
        return true;
      }

      return conflict.payload['localPath'] != issue.localPath;
    }).toList();

    await _operationQueue.write(filteredOperations);
    await _operationQueue.writeConflicts(filteredConflicts);

    final stillReferenced = filteredOperations.any(
          (operation) => operation.payload['localPath'] == issue.localPath,
        ) ||
        filteredConflicts.any(
          (conflict) => conflict.payload['localPath'] == issue.localPath,
        );

    if (!stillReferenced) {
      await _evidenceFileStore.delete(issue.localPath);
    }
  }

  @override
  Future<ShiftSummary> getById(int shiftId) async {
    try {
      await _syncPending();
      final shift = await _remote.getById(shiftId);
      await _localStore.writeShift(shift);
      return shift;
    } on ShiftApiException catch (error) {
      final cached = await _localStore.readShift(shiftId);
      if (cached != null && _isConnectivityError(error)) {
        return cached;
      }
      rethrow;
    }
  }

  @override
  Future<ShiftSummary> addIncident({
    required int shiftId,
    required String category,
    required String description,
    required bool isSensitive,
    String? clientRevision,
  }) async {
    try {
      final cached = await _requireCachedShift(shiftId);
      final shift = await _remote.addIncident(
        shiftId: shiftId,
        category: category,
        description: description,
        isSensitive: isSensitive,
        clientRevision: clientRevision ?? cached.revision,
      );
      await _localStore.writeShift(shift);
      return shift;
    } on ShiftConflictException catch (error) {
      await _recordConflict(
        error,
        operationType: 'incident',
        payload: {
          'category': category,
          'description': description,
          'isSensitive': isSensitive,
        },
      );
      await _localStore.writeShift(error.currentShift);
      rethrow;
    } on ShiftApiException catch (error) {
      if (!_isConnectivityError(error)) {
        rethrow;
      }

      final cached = await _requireCachedShift(shiftId);
      final optimistic = ShiftSummary(
        id: cached.id,
        shiftCode: cached.shiftCode,
        frontId: cached.frontId,
        crewName: cached.crewName,
        supervisorName: cached.supervisorName,
        status: cached.status,
        notes: cached.notes,
        closedAt: cached.closedAt,
        incidents: [
          ...cached.incidents,
          ShiftIncident(
            id: -DateTime.now().millisecondsSinceEpoch,
            category: category,
            description: description,
            isSensitive: isSensitive,
          ),
        ],
        evidences: cached.evidences,
        productions: cached.productions,
        validation: cached.validation,
        revision: cached.revision,
      );
      await _localStore.writeShift(optimistic);
      await _operationQueue.enqueue(
        QueuedShiftOperation(
          type: 'incident',
          shiftId: shiftId,
          payload: {
            'category': category,
            'description': description,
            'isSensitive': isSensitive,
            'clientRevision': cached.revision,
          },
        ),
      );
      return optimistic;
    }
  }

  @override
  Future<ShiftSummary> uploadEvidence({
    required int shiftId,
    required Uint8List bytes,
    required String fileName,
    int? shiftIncidentId,
    String? clientRevision,
  }) async {
    try {
      final cached = await _requireCachedShift(shiftId);
      final shift = await _remote.uploadEvidence(
        shiftId: shiftId,
        bytes: bytes,
        fileName: fileName,
        shiftIncidentId: shiftIncidentId,
        clientRevision: clientRevision ?? cached.revision,
      );
      await _localStore.writeShift(shift);
      return shift;
    } on ShiftConflictException catch (error) {
      await _recordConflict(
        error,
        operationType: 'evidence',
        payload: {
          'fileName': fileName,
          'shiftIncidentId': shiftIncidentId,
        },
      );
      await _localStore.writeShift(error.currentShift);
      rethrow;
    } on ShiftApiException catch (error) {
      if (!_isConnectivityError(error)) {
        rethrow;
      }

      final cached = await _requireCachedShift(shiftId);
      final pendingFile = await _evidenceFileStore.save(
        bytes: bytes,
        fileName: fileName,
      );
      final optimistic = ShiftSummary(
        id: cached.id,
        shiftCode: cached.shiftCode,
        frontId: cached.frontId,
        crewName: cached.crewName,
        supervisorName: cached.supervisorName,
        status: cached.status,
        notes: cached.notes,
        closedAt: cached.closedAt,
        incidents: cached.incidents,
        evidences: [
          ...cached.evidences,
          ShiftEvidence(
            id: -DateTime.now().millisecondsSinceEpoch,
            shiftIncidentId: shiftIncidentId,
            fileName: fileName,
            mimeType: null,
            sizeBytes: pendingFile.sizeBytes,
            uploadedAt: DateTime.now().toIso8601String(),
            isPendingSync: true,
          ),
        ],
        productions: cached.productions,
        validation: cached.validation,
        revision: cached.revision,
      );
      await _localStore.writeShift(optimistic);
      await _operationQueue.enqueue(
        QueuedShiftOperation(
          type: 'evidence',
          shiftId: shiftId,
          payload: {
            'fileName': fileName,
            'shiftIncidentId': shiftIncidentId,
            'localPath': pendingFile.path,
            'sizeBytes': pendingFile.sizeBytes,
            'mimeType': null,
            'queuedAt': DateTime.now().toIso8601String(),
            'clientRevision': cached.revision,
          },
        ),
      );
      return optimistic;
    }
  }

  @override
  Future<DownloadedShiftEvidence> downloadEvidence({
    required int shiftId,
    required int evidenceId,
  }) async {
    final cached = await _requireCachedShift(shiftId);
    ShiftEvidence? evidence;
    for (final item in cached.evidences) {
      if (item.id == evidenceId) {
        evidence = item;
        break;
      }
    }

    if (evidence == null) {
      throw const ShiftApiException(
          'La evidencia solicitada ya no existe en cache.');
    }

    if (evidence.isPendingSync) {
      throw const ShiftApiException(
        'La evidencia pendiente de sincronizar aun no se puede descargar desde backend.',
      );
    }

    return _remote.downloadEvidence(
      shiftId: shiftId,
      evidenceId: evidenceId,
    );
  }

  @override
  Future<ShiftSummary> relinkEvidence({
    required int shiftId,
    required int evidenceId,
    int? shiftIncidentId,
  }) async {
    try {
      final shift = await _remote.relinkEvidence(
        shiftId: shiftId,
        evidenceId: evidenceId,
        shiftIncidentId: shiftIncidentId,
      );
      await _localStore.writeShift(shift);
      return shift;
    } on ShiftApiException catch (error) {
      if (!_isConnectivityError(error)) {
        rethrow;
      }

      final cached = await _requireCachedShift(shiftId);
      final optimistic = ShiftSummary(
        id: cached.id,
        shiftCode: cached.shiftCode,
        frontId: cached.frontId,
        crewName: cached.crewName,
        supervisorName: cached.supervisorName,
        status: cached.status,
        notes: cached.notes,
        closedAt: cached.closedAt,
        incidents: cached.incidents,
        evidences: cached.evidences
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
        productions: cached.productions,
        validation: cached.validation,
        revision: cached.revision,
      );
      await _localStore.writeShift(optimistic);
      await _operationQueue.enqueue(
        QueuedShiftOperation(
          type: 'evidence_relink',
          shiftId: shiftId,
          payload: {
            'evidenceId': evidenceId,
            'shiftIncidentId': shiftIncidentId,
          },
        ),
      );
      return optimistic;
    }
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
    try {
      final cached = await _requireCachedShift(shiftId);
      final shift = await _remote.addProduction(
        shiftId: shiftId,
        metricType: metricType,
        quantity: quantity,
        unit: unit,
        notes: notes,
        clientRevision: clientRevision ?? cached.revision,
      );
      await _localStore.writeShift(shift);
      return shift;
    } on ShiftConflictException catch (error) {
      await _recordConflict(
        error,
        operationType: 'production',
        payload: {
          'metricType': metricType,
          'quantity': quantity,
          'unit': unit,
          'notes': notes,
        },
      );
      await _localStore.writeShift(error.currentShift);
      rethrow;
    } on ShiftApiException catch (error) {
      if (!_isConnectivityError(error)) {
        rethrow;
      }

      final cached = await _requireCachedShift(shiftId);
      final optimistic = ShiftSummary(
        id: cached.id,
        shiftCode: cached.shiftCode,
        frontId: cached.frontId,
        crewName: cached.crewName,
        supervisorName: cached.supervisorName,
        status: cached.status,
        notes: cached.notes,
        closedAt: cached.closedAt,
        incidents: cached.incidents,
        evidences: cached.evidences,
        productions: [
          ...cached.productions,
          ShiftProduction(
            id: -DateTime.now().millisecondsSinceEpoch,
            metricType: metricType,
            quantity: quantity,
            unit: unit,
            notes: notes,
          ),
        ],
        validation: cached.validation,
        revision: cached.revision,
      );
      await _localStore.writeShift(optimistic);
      await _operationQueue.enqueue(
        QueuedShiftOperation(
          type: 'production',
          shiftId: shiftId,
          payload: {
            'metricType': metricType,
            'quantity': quantity,
            'unit': unit,
            'notes': notes,
            'clientRevision': cached.revision,
          },
        ),
      );
      return optimistic;
    }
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
    final cached = await _requireCachedShift(shiftId);
    final shift = await _remote.addBlastingReport(
      shiftId: shiftId,
      blastHoleCount: blastHoleCount,
      blastHoleType: blastHoleType,
      loadedHoleCount: loadedHoleCount,
      fired: fired,
      notes: notes,
      photoBytes: photoBytes,
      photoFileName: photoFileName,
      clientRevision: clientRevision ?? cached.revision,
    );
    await _localStore.writeShift(shift);
    return shift;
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
    final cached = await _requireCachedShift(shiftId);
    final shift = await _remote.addHaulageRecord(
      shiftId: shiftId,
      equipmentType: equipmentType,
      operatorName: operatorName,
      frontId: frontId,
      bucketCount: bucketCount,
      tripCount: tripCount,
      notes: notes,
      lines: lines,
      clientRevision: clientRevision ?? cached.revision,
    );
    await _localStore.writeShift(shift);
    return shift;
  }

  @override
  Future<ShiftSummary> closeSegment({
    required int shiftId,
    required int segmentId,
    String? clientRevision,
  }) async {
    final cached = await _requireCachedShift(shiftId);
    final shift = await _remote.closeSegment(
      shiftId: shiftId,
      segmentId: segmentId,
      clientRevision: clientRevision ?? cached.revision,
    );
    await _localStore.writeShift(shift);
    return shift;
  }

  @override
  Future<ShiftSummary> close(
    int shiftId, {
    String? clientRevision,
  }) async {
    try {
      final cached = await _requireCachedShift(shiftId);
      final shift = await _remote.close(
        shiftId,
        clientRevision: clientRevision ?? cached.revision,
      );
      await _localStore.writeShift(shift);
      return shift;
    } on ShiftConflictException catch (error) {
      await _recordConflict(error, operationType: 'close');
      await _localStore.writeShift(error.currentShift);
      rethrow;
    } on ShiftApiException catch (error) {
      if (!_isConnectivityError(error)) {
        rethrow;
      }

      final cached = await _requireCachedShift(shiftId);
      final optimistic = ShiftSummary(
        id: cached.id,
        shiftCode: cached.shiftCode,
        frontId: cached.frontId,
        crewName: cached.crewName,
        supervisorName: cached.supervisorName,
        status: 'closed',
        notes: cached.notes,
        closedAt: DateTime.now().toIso8601String(),
        incidents: cached.incidents,
        evidences: cached.evidences,
        productions: cached.productions,
        validation: cached.validation,
        revision: cached.revision,
      );
      await _localStore.writeShift(optimistic);
      await _operationQueue.enqueue(
        QueuedShiftOperation(
          type: 'close',
          shiftId: shiftId,
          payload: {
            'clientRevision': cached.revision,
          },
        ),
      );
      return optimistic;
    }
  }

  @override
  Future<ShiftSummary> reviewValidation({
    required int shiftId,
    required String decision,
    String? notes,
    String? clientRevision,
  }) async {
    try {
      final cached = await _requireCachedShift(shiftId);
      final shift = await _remote.reviewValidation(
        shiftId: shiftId,
        decision: decision,
        notes: notes,
        clientRevision: clientRevision ?? cached.revision,
      );
      await _localStore.writeShift(shift);
      return shift;
    } on ShiftConflictException catch (error) {
      await _recordConflict(
        error,
        operationType: 'validation',
        payload: {
          'decision': decision,
          'notes': notes,
        },
      );
      await _localStore.writeShift(error.currentShift);
      rethrow;
    } on ShiftApiException catch (error) {
      if (!_isConnectivityError(error)) {
        rethrow;
      }

      final cached = await _requireCachedShift(shiftId);
      final optimistic = ShiftSummary(
        id: cached.id,
        shiftCode: cached.shiftCode,
        frontId: cached.frontId,
        crewName: cached.crewName,
        supervisorName: cached.supervisorName,
        status: cached.status,
        notes: cached.notes,
        closedAt: cached.closedAt,
        incidents: cached.incidents,
        evidences: cached.evidences,
        productions: cached.productions,
        validation: ShiftValidation(
          id: cached.validation?.id ?? -DateTime.now().millisecondsSinceEpoch,
          decision: decision,
          notes: notes,
          reviewedBy: cached.validation?.reviewedBy,
          reviewedByName: 'Pendiente de sincronizar',
          reviewedAt: DateTime.now().toIso8601String(),
        ),
        revision: cached.revision,
      );
      await _localStore.writeShift(optimistic);
      await _operationQueue.enqueue(
        QueuedShiftOperation(
          type: 'validation',
          shiftId: shiftId,
          payload: {
            'decision': decision,
            'notes': notes,
            'clientRevision': cached.revision,
          },
        ),
      );
      return optimistic;
    }
  }

  Future<void> _syncPending() async {
    if (_isSyncing) {
      return;
    }

    _isSyncing = true;
    final operations = await _operationQueue.read();
    if (operations.isEmpty) {
      _isSyncing = false;
      return;
    }

    final remaining = <QueuedShiftOperation>[];
    var syncedAny = false;

    for (final operation in operations) {
      try {
        switch (operation.type) {
          case 'incident':
            await _remote.addIncident(
              shiftId: operation.shiftId,
              category: operation.payload['category'] as String,
              description: operation.payload['description'] as String,
              isSensitive: operation.payload['isSensitive'] as bool,
              clientRevision: operation.payload['clientRevision'] as String?,
            );
          case 'production':
            await _remote.addProduction(
              shiftId: operation.shiftId,
              metricType: operation.payload['metricType'] as String,
              quantity: (operation.payload['quantity'] as num).toDouble(),
              unit: operation.payload['unit'] as String,
              notes: operation.payload['notes'] as String?,
              clientRevision: operation.payload['clientRevision'] as String?,
            );
          case 'close':
            await _syncCloseOperation(operation);
          case 'validation':
            await _remote.reviewValidation(
              shiftId: operation.shiftId,
              decision: operation.payload['decision'] as String,
              notes: operation.payload['notes'] as String?,
              clientRevision: operation.payload['clientRevision'] as String?,
            );
          case 'evidence':
            final bytes = await _evidenceFileStore
                .read(operation.payload['localPath'] as String);
            await _remote.uploadEvidence(
              shiftId: operation.shiftId,
              bytes: bytes,
              fileName: operation.payload['fileName'] as String,
              shiftIncidentId: operation.payload['shiftIncidentId'] as int?,
              clientRevision: operation.payload['clientRevision'] as String?,
            );
            await _evidenceFileStore
                .delete(operation.payload['localPath'] as String);
          case 'evidence_relink':
            await _remote.relinkEvidence(
              shiftId: operation.shiftId,
              evidenceId: operation.payload['evidenceId'] as int,
              shiftIncidentId: operation.payload['shiftIncidentId'] as int?,
            );
          default:
            remaining.add(operation);
            continue;
        }

        final refreshed = await _remote.getById(operation.shiftId);
        await _localStore.writeShift(refreshed);
        syncedAny = true;
      } on ShiftConflictException catch (error) {
        await _recordConflict(
          error,
          operationType: operation.type,
          payload: operation.payload,
        );
        await _localStore.writeShift(error.currentShift);
      } on ShiftApiException catch (error) {
        if (_isConnectivityError(error)) {
          remaining.add(operation);
        }
      }
    }

    await _operationQueue.write(remaining);

    if (syncedAny) {
      await _operationQueue.writeLastSuccessfulSyncAt(
        DateTime.now().toIso8601String(),
      );
    }

    _isSyncing = false;
  }

  bool _isConnectivityError(ShiftApiException error) {
    return error.message.contains('No se pudo conectar') ||
        error.message.contains('tardo demasiado');
  }

  Future<ShiftSummary> _requireCachedShift(int shiftId) async {
    final cached = await _localStore.readShift(shiftId);
    if (cached != null) {
      return cached;
    }
    throw const ShiftApiException(
      'No hay datos locales del turno para operar sin conexion.',
    );
  }

  List<ShiftSummary> _filter(List<ShiftSummary> shifts, String? status) {
    if (status == null) {
      return shifts;
    }

    return shifts.where((shift) => shift.status == status).toList();
  }

  Future<void> _recordConflict(
    ShiftConflictException error, {
    required String operationType,
    Map<String, dynamic> payload = const {},
  }) {
    return _operationQueue.addConflict(
      ShiftSyncConflictEntry(
        shiftId: error.currentShift.id,
        shiftCode: error.currentShift.shiftCode,
        operationType: operationType,
        message: error.message,
        discardedAt: DateTime.now().toIso8601String(),
        clientRevision: error.clientRevision,
        serverRevision: error.currentRevision,
        payload: payload,
      ),
    );
  }

  Future<void> _cleanupOfflineEvidenceFiles({
    required List<QueuedShiftOperation> operations,
    required List<ShiftSyncConflictEntry> conflicts,
  }) {
    final retainedPaths = <String>{
      for (final operation in operations)
        if (operation.type == 'evidence' &&
            operation.payload['localPath'] is String)
          operation.payload['localPath'] as String,
      for (final conflict in conflicts)
        if (conflict.operationType == 'evidence' &&
            conflict.payload['localPath'] is String)
          conflict.payload['localPath'] as String,
    };

    return _evidenceFileStore.prune(
      retainedPaths: retainedPaths,
      maxAge: _offlineEvidenceRetention,
    );
  }

  Future<void> _syncCloseOperation(QueuedShiftOperation operation) async {
    try {
      await _remote.close(
        operation.shiftId,
        clientRevision: operation.payload['clientRevision'] as String?,
      );
    } on ShiftConflictException catch (error) {
      if (error.currentShift.status != 'open') {
        rethrow;
      }

      await _remote.close(
        operation.shiftId,
        clientRevision: error.currentRevision,
      );
    }
  }
}
