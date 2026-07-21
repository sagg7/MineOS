import 'package:flutter/foundation.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/auth_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/api_auth_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/domain/auth_session.dart';

enum SessionState {
  restoring,
  unauthenticated,
  authenticated,
}

final class SessionController extends ChangeNotifier {
  SessionController({
    required AuthRepository authRepository,
  }) : _authRepository = authRepository;

  final AuthRepository _authRepository;

  SessionState _state = SessionState.restoring;
  SessionState get state => _state;

  AuthSession? _session;
  AuthSession? get session => _session;
  bool get isPreviewSession => _session?.token == 'preview-token';

  String? _errorMessage;
  String? get errorMessage => _errorMessage;

  bool _isBusy = false;
  bool get isBusy => _isBusy;

  Future<void> restoreSession() async {
    _state = SessionState.restoring;
    _errorMessage = null;
    notifyListeners();

    try {
      _session = await _authRepository
          .restoreSession()
          .timeout(const Duration(seconds: 4), onTimeout: () => null);
      _state = _session == null
          ? SessionState.unauthenticated
          : SessionState.authenticated;
    } catch (_) {
      _session = null;
      _state = SessionState.unauthenticated;
      _errorMessage =
          'No fue posible restaurar la sesion local. Ingresa de nuevo.';
    }

    notifyListeners();
  }

  Future<void> login({
    required String email,
    required String password,
  }) async {
    _setBusy(true);
    _errorMessage = null;

    try {
      _session = await _authRepository.login(email: email, password: password);
      _state = SessionState.authenticated;
    } on AuthException catch (error) {
      _errorMessage = error.message;
      _state = SessionState.unauthenticated;
    } finally {
      _setBusy(false);
    }
  }

  Future<void> updatePreferences({
    String? preferredLocale,
    String? preferredTheme,
  }) async {
    final current = _session;
    if (current == null) {
      return;
    }

    if (isPreviewSession) {
      _session = current.copyWith(
        preferredLocale: preferredLocale,
        preferredTheme: preferredTheme,
      );
      notifyListeners();
      return;
    }

    try {
      _session = await _authRepository.updatePreferences(
        session: current,
        preferredLocale: preferredLocale,
        preferredTheme: preferredTheme,
      );
      _errorMessage = null;
    } on AuthException catch (error) {
      _errorMessage = error.message;
    }
    notifyListeners();
  }

  Future<void> logout() async {
    _setBusy(true);
    if (_session != null && !isPreviewSession) {
      await _authRepository.logout(_session!.token);
    }
    _session = null;
    _state = SessionState.unauthenticated;
    _setBusy(false);
  }

  void enterPreviewMode() {
    _errorMessage = null;
    _session = const AuthSession(
      userName: 'Supervisor Demo',
      email: 'supervisor.demo@mining-erp.test',
      token: 'preview-token',
      roles: ['supervisor', 'admin'],
      permissions: [
        'shift.capture.create',
        'shift.capture.view',
        'shift.capture.close',
        'shift.capture.evidence',
        'shift.capture.incident',
        'shift.production.create',
        'shift.validation.review',
        'operations.catalogs.manage',
        'system.admin',
      ],
    );
    _state = SessionState.authenticated;
    notifyListeners();
  }

  void clearError() {
    _errorMessage = null;
    notifyListeners();
  }

  void _setBusy(bool value) {
    _isBusy = value;
    notifyListeners();
  }
}
