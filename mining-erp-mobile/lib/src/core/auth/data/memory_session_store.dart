import 'package:mining_erp_mobile_blueprint/src/core/auth/data/session_store.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/domain/auth_session.dart';

final class MemorySessionStore implements SessionStore {
  AuthSession? _session;

  @override
  Future<void> clear() async {
    _session = null;
  }

  @override
  Future<AuthSession?> read() async => _session;

  @override
  Future<void> write(AuthSession session) async {
    _session = session;
  }
}
