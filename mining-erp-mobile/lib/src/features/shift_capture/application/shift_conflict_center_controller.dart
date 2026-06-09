import 'package:flutter/foundation.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/api_shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_status.dart';

final class ShiftConflictCenterController extends ChangeNotifier {
  ShiftConflictCenterController({
    required ShiftRepository repository,
  }) : _repository = repository;

  final ShiftRepository _repository;

  bool _isLoading = false;
  bool get isLoading => _isLoading;

  String? _errorMessage;
  String? get errorMessage => _errorMessage;

  ShiftSyncStatus _syncStatus = const ShiftSyncStatus();
  ShiftSyncStatus get syncStatus => _syncStatus;

  Map<int, ShiftSummary> _shiftsById = const {};
  Map<int, ShiftSummary> get shiftsById => _shiftsById;

  Future<void> load() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final shifts = await _repository.list();
      _shiftsById = {
        for (final shift in shifts) shift.id: shift,
      };
      _syncStatus = await _repository.getSyncStatus();
    } on ShiftApiException catch (error) {
      _errorMessage = error.message;
      _syncStatus = await _repository.getSyncStatus();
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
      await _repository.syncPending();
      final shifts = await _repository.list();
      _shiftsById = {
        for (final shift in shifts) shift.id: shift,
      };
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
