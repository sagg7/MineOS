import 'package:mining_erp_mobile_blueprint/src/core/auth/domain/auth_session.dart';

abstract interface class AuthRepository {
  Future<AuthSession> login({
    required String email,
    required String password,
  });

  Future<AuthSession?> restoreSession();

  Future<void> logout(String token);
}
