import 'package:flutter/foundation.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/api_shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_catalogs.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/offline_evidence_issue.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_evidence.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_status.dart';

final class ShiftDetailController extends ChangeNotifier {
  ShiftDetailController({
    required ShiftRepository repository,
    required this.shiftId,
  }) : _repository = repository;

  final ShiftRepository _repository;
  final int shiftId;

  bool _isLoading = false;
  bool get isLoading => _isLoading;

  String? _errorMessage;
  String? get errorMessage => _errorMessage;

  ShiftCatalogs _catalogs = const ShiftCatalogs();
  ShiftCatalogs get catalogs => _catalogs;

  ShiftSummary? _shift;
  ShiftSummary? get shift => _shift;

  ShiftSyncStatus _syncStatus = const ShiftSyncStatus();
  ShiftSyncStatus get syncStatus => _syncStatus;

  List<OfflineEvidenceIssue> _offlineEvidenceIssues = const [];
  List<OfflineEvidenceIssue> get offlineEvidenceIssues =>
      _offlineEvidenceIssues;

  Future<void> load() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final results = await Future.wait([
        _repository.getById(shiftId),
        _repository.getCatalogs(),
      ]);
      _shift = results[0] as ShiftSummary;
      _catalogs = results[1] as ShiftCatalogs;
      _syncStatus = await _repository.getSyncStatus();
      _offlineEvidenceIssues = await _repository.listOfflineEvidenceIssues(
        shiftId: shiftId,
      );
    } on ShiftApiException catch (error) {
      _errorMessage = error.message;
      _syncStatus = await _repository.getSyncStatus();
      _offlineEvidenceIssues = await _repository.listOfflineEvidenceIssues(
        shiftId: shiftId,
      );
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> uploadEvidence({
    required Uint8List bytes,
    required String fileName,
    int? shiftIncidentId,
  }) async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      _shift = await _repository.uploadEvidence(
        shiftId: shiftId,
        bytes: bytes,
        fileName: fileName,
        shiftIncidentId: shiftIncidentId,
        clientRevision: _shift?.revision,
      );
      _syncStatus = await _repository.getSyncStatus();
      _offlineEvidenceIssues = await _repository.listOfflineEvidenceIssues(
        shiftId: shiftId,
      );

      return true;
    } on ShiftApiException catch (error) {
      _errorMessage = error.message;

      return false;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<DownloadedShiftEvidence?> downloadEvidence({
    required int evidenceId,
  }) async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      return await _repository.downloadEvidence(
        shiftId: shiftId,
        evidenceId: evidenceId,
      );
    } on ShiftApiException catch (error) {
      _errorMessage = error.message;
      return null;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<DownloadedShiftEvidence?> loadOfflineEvidence({
    required OfflineEvidenceIssue issue,
  }) async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      return await _repository.loadOfflineEvidence(
        localPath: issue.localPath,
        fileName: issue.fileName,
        mimeType: issue.mimeType,
      );
    } on ShiftApiException catch (error) {
      _errorMessage = error.message;
      return null;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> relinkEvidence({
    required int evidenceId,
    int? shiftIncidentId,
  }) async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      _shift = await _repository.relinkEvidence(
        shiftId: shiftId,
        evidenceId: evidenceId,
        shiftIncidentId: shiftIncidentId,
      );
      _syncStatus = await _repository.getSyncStatus();
      _offlineEvidenceIssues = await _repository.listOfflineEvidenceIssues(
        shiftId: shiftId,
      );
      return true;
    } on ShiftApiException catch (error) {
      _errorMessage = error.message;
      return false;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> addIncident({
    required String category,
    required String description,
    required bool isSensitive,
  }) async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      _shift = await _repository.addIncident(
        shiftId: shiftId,
        category: category,
        description: description,
        isSensitive: isSensitive,
        clientRevision: _shift?.revision,
      );
      _syncStatus = await _repository.getSyncStatus();
      _offlineEvidenceIssues = await _repository.listOfflineEvidenceIssues(
        shiftId: shiftId,
      );

      return true;
    } on ShiftApiException catch (error) {
      _errorMessage = error.message;

      return false;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> addProduction({
    required String metricType,
    required double quantity,
    required String unit,
    String? notes,
  }) async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      _shift = await _repository.addProduction(
        shiftId: shiftId,
        metricType: metricType,
        quantity: quantity,
        unit: unit,
        notes: notes,
        clientRevision: _shift?.revision,
      );
      _syncStatus = await _repository.getSyncStatus();
      _offlineEvidenceIssues = await _repository.listOfflineEvidenceIssues(
        shiftId: shiftId,
      );

      return true;
    } on ShiftApiException catch (error) {
      _errorMessage = error.message;

      return false;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> closeShift() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      _shift = await _repository.close(
        shiftId,
        clientRevision: _shift?.revision,
      );
      _syncStatus = await _repository.getSyncStatus();
      _offlineEvidenceIssues = await _repository.listOfflineEvidenceIssues(
        shiftId: shiftId,
      );

      return true;
    } on ShiftApiException catch (error) {
      _errorMessage = error.message;

      return false;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> reviewValidation({
    required String decision,
    String? notes,
  }) async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      _shift = await _repository.reviewValidation(
        shiftId: shiftId,
        decision: decision,
        notes: notes,
        clientRevision: _shift?.revision,
      );
      _syncStatus = await _repository.getSyncStatus();
      _offlineEvidenceIssues = await _repository.listOfflineEvidenceIssues(
        shiftId: shiftId,
      );

      return true;
    } on ShiftApiException catch (error) {
      _errorMessage = error.message;

      return false;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> syncPending() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      _syncStatus = await _repository.syncPending();
      _shift = await _repository.getById(shiftId);
      _syncStatus = await _repository.getSyncStatus();
      _offlineEvidenceIssues = await _repository.listOfflineEvidenceIssues(
        shiftId: shiftId,
      );
    } on ShiftApiException catch (error) {
      _errorMessage = error.message;
      _syncStatus = await _repository.getSyncStatus();
      _offlineEvidenceIssues = await _repository.listOfflineEvidenceIssues(
        shiftId: shiftId,
      );
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
