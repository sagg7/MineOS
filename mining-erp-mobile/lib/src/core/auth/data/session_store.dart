import 'package:mining_erp_mobile_blueprint/src/core/auth/domain/auth_session.dart';

abstract interface class SessionStore {
  Future<AuthSession?> read();

  Future<void> write(AuthSession session);

  Future<void> clear();
}
