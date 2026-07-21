import 'package:mining_erp_mobile_blueprint/src/core/auth/data/auth_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/domain/auth_session.dart';

final class FakeAuthRepository implements AuthRepository {
  FakeAuthRepository({
    this.initialSession,
  });

  final AuthSession? initialSession;

  @override
  Future<AuthSession> login({
    required String email,
    required String password,
  }) async {
    return AuthSession(
      userName: 'Fake User',
      email: email,
      token: 'fake-token',
      roles: const ['admin'],
      permissions: const ['system.admin'],
    );
  }

  @override
  Future<void> logout(String token) async {}

  @override
  Future<AuthSession?> restoreSession() async => initialSession;

  @override
  Future<AuthSession> updatePreferences({
    required AuthSession session,
    String? preferredLocale,
    String? preferredTheme,
  }) async {
    return session.copyWith(
      preferredLocale: preferredLocale,
      preferredTheme: preferredTheme,
    );
  }
}
