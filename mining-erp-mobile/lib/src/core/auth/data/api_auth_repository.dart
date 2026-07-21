import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/auth_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/session_store.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/domain/auth_session.dart';
import 'package:mining_erp_mobile_blueprint/src/core/network/api_runtime_config.dart';
import 'package:mining_erp_mobile_blueprint/src/core/network/user_agent_client.dart';

final class ApiAuthRepository implements AuthRepository {
  ApiAuthRepository({
    required SessionStore sessionStore,
    http.Client? client,
    String? baseUrl,
  })  : _sessionStore = sessionStore,
        _client = client ?? UserAgentClient(),
        _baseUrl = baseUrl ?? ApiRuntimeConfig.resolveBaseUrl();

  final SessionStore _sessionStore;
  final http.Client _client;
  final String _baseUrl;

  @override
  Future<AuthSession> login({
    required String email,
    required String password,
  }) async {
    try {
      final response = await _client
          .post(
            Uri.parse('$_baseUrl/auth/login'),
            headers: const {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
            body: jsonEncode({'email': email, 'password': password}),
          )
          .timeout(const Duration(seconds: 10));
      final payload = _decodeResponse(response);

      if (response.statusCode >= 400) {
        throw AuthException(
          payload['message'] as String? ?? 'No fue posible iniciar sesión.',
        );
      }

      final session = _sessionFromPayload(
        payload['user'] as Map<String, dynamic>,
        token: payload['token'] as String,
      );
      await _sessionStore.write(session);

      return session;
    } on TimeoutException {
      throw const AuthException('La conexión con el backend tardó demasiado.');
    } on SocketException catch (error) {
      throw AuthException(
        'No se pudo conectar con el backend en $_baseUrl. ${error.message}',
      );
    } on http.ClientException catch (error) {
      throw AuthException(
        'No se pudo conectar con el backend en $_baseUrl. ${error.message}',
      );
    } on FormatException {
      throw const AuthException(
        'La respuesta del backend no tiene el formato esperado.',
      );
    }
  }

  @override
  Future<AuthSession> updatePreferences({
    required AuthSession session,
    String? preferredLocale,
    String? preferredTheme,
  }) async {
    try {
      final response = await _client
          .put(
            Uri.parse('$_baseUrl/auth/preferences'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer ${session.token}',
              'Content-Type': 'application/json',
            },
            body: jsonEncode({
              if (preferredLocale != null) 'preferred_locale': preferredLocale,
              if (preferredTheme != null) 'preferred_theme': preferredTheme,
            }),
          )
          .timeout(const Duration(seconds: 10));
      final payload = _decodeResponse(response);

      if (response.statusCode >= 400) {
        throw AuthException(
          payload['message'] as String? ??
              'No fue posible guardar las preferencias.',
        );
      }

      final user = payload['user'] as Map<String, dynamic>;
      final updated = session.copyWith(
        preferredLocale:
            user['preferred_locale'] as String? ?? session.preferredLocale,
        preferredTheme:
            user['preferred_theme'] as String? ?? session.preferredTheme,
      );
      await _sessionStore.write(updated);

      return updated;
    } on TimeoutException {
      throw const AuthException('La conexión con el backend tardó demasiado.');
    } on SocketException catch (error) {
      throw AuthException(
          'No se pudo guardar la preferencia. ${error.message}');
    } on http.ClientException catch (error) {
      throw AuthException(
          'No se pudo guardar la preferencia. ${error.message}');
    } on FormatException {
      throw const AuthException(
        'La respuesta del backend no tiene el formato esperado.',
      );
    }
  }

  @override
  Future<void> logout(String token) async {
    await _client.post(
      Uri.parse('$_baseUrl/auth/logout'),
      headers: {
        'Accept': 'application/json',
        'Authorization': 'Bearer $token',
      },
    );
    await _sessionStore.clear();
  }

  @override
  Future<AuthSession?> restoreSession() {
    return _sessionStore.read();
  }

  Map<String, dynamic> _decodeResponse(http.Response response) {
    return jsonDecode(response.body) as Map<String, dynamic>;
  }

  AuthSession _sessionFromPayload(
    Map<String, dynamic> user, {
    required String token,
  }) {
    return AuthSession(
      userName: user['name'] as String,
      email: user['email'] as String,
      token: token,
      roles: (user['roles'] as List<dynamic>).cast<String>(),
      permissions: (user['permissions'] as List<dynamic>).cast<String>(),
      preferredLocale: user['preferred_locale'] as String? ?? 'es',
      preferredTheme: user['preferred_theme'] as String? ?? 'system',
    );
  }
}

final class AuthException implements Exception {
  const AuthException(this.message);

  final String message;
}
