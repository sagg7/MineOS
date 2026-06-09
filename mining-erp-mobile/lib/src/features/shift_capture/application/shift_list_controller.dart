import 'package:flutter/foundation.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/api_shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_status.dart';

final class ShiftListController extends ChangeNotifier {
  ShiftListController({
    required ShiftRepository repository,
  }) : _repository = repository;

  final ShiftRepository _repository;

  bool _isLoading = false;
  bool get isLoading => _isLoading;

  String? _errorMessage;
  String? get errorMessage => _errorMessage;

  List<ShiftSummary> _shifts = const [];
  List<ShiftSummary> get shifts => _shifts;

  ShiftSyncStatus _syncStatus = const ShiftSyncStatus();
  ShiftSyncStatus get syncStatus => _syncStatus;

  Future<void> load({
    String? status,
  }) async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      _shifts = await _repository.list(status: status);
      _syncStatus = await _repository.getSyncStatus();
    } on ShiftApiException catch (error) {
      _errorMessage = error.message;
      _syncStatus = await _repository.getSyncStatus();
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> syncPending({
    String? status,
  }) async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      _syncStatus = await _repository.syncPending();
      _shifts = await _repository.list(status: status);
      _syncStatus = await _repository.getSyncStatus();
    } on ShiftApiException catch (error) {
      _errorMessage = error.message;
      _syncStatus = await _repository.getSyncStatus();
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
