import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/session_store.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/domain/auth_session.dart';

final class SecureSessionStore implements SessionStore {
  const SecureSessionStore();

  static const _key = 'mining_erp_session';
  static const _storage = FlutterSecureStorage();

  @override
  Future<void> clear() {
    return _storage.delete(key: _key);
  }

  @override
  Future<AuthSession?> read() async {
    try {
      final rawValue = await _storage.read(key: _key);

      if (rawValue == null) {
        return null;
      }

      final json = jsonDecode(rawValue) as Map<String, dynamic>;

      return AuthSession(
        userName: json['userName'] as String,
        email: json['email'] as String,
        token: json['token'] as String,
        roles: (json['roles'] as List<dynamic>).cast<String>(),
        permissions: (json['permissions'] as List<dynamic>).cast<String>(),
        preferredLocale: json['preferredLocale'] as String? ?? 'es',
        preferredTheme: json['preferredTheme'] as String? ?? 'system',
      );
    } catch (_) {
      await clear();

      return null;
    }
  }

  @override
  Future<void> write(AuthSession session) {
    return _storage.write(
      key: _key,
      value: jsonEncode({
        'userName': session.userName,
        'email': session.email,
        'token': session.token,
        'roles': session.roles,
        'permissions': session.permissions,
        'preferredLocale': session.preferredLocale,
        'preferredTheme': session.preferredTheme,
      }),
    );
  }
}
