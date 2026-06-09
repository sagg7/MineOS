import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/auth_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/core/network/api_runtime_config.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/session_store.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/domain/auth_session.dart';

final class ApiAuthRepository implements AuthRepository {
  ApiAuthRepository({
    required SessionStore sessionStore,
    http.Client? client,
    String? baseUrl,
  })  : _sessionStore = sessionStore,
        _client = client ?? http.Client(),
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
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
            body: jsonEncode({
              'email': email,
              'password': password,
            }),
          )
          .timeout(const Duration(seconds: 10));

      final payload = jsonDecode(response.body) as Map<String, dynamic>;

      if (response.statusCode >= 400) {
        throw AuthException(
          payload['message'] as String? ?? 'No fue posible iniciar sesion.',
        );
      }

      final user = payload['user'] as Map<String, dynamic>;
      final session = AuthSession(
        userName: user['name'] as String,
        email: user['email'] as String,
        token: payload['token'] as String,
        roles: (user['roles'] as List<dynamic>).cast<String>(),
        permissions: (user['permissions'] as List<dynamic>).cast<String>(),
      );

      await _sessionStore.write(session);

      return session;
    } on SocketException {
      throw AuthException(
        'No se pudo conectar con el backend en $_baseUrl. Verifica que Laravel este corriendo y que la URL sea accesible desde este dispositivo.',
      );
    } on http.ClientException {
      throw AuthException(
        'No se pudo conectar con el backend en $_baseUrl. Verifica la configuracion de red.',
      );
    } on FormatException {
      throw const AuthException(
        'La respuesta del backend no tiene el formato esperado.',
      );
    } on HttpException {
      throw const AuthException(
        'El backend devolvio una respuesta invalida.',
      );
    } on TimeoutException {
      throw const AuthException(
        'La conexion con el backend tardo demasiado.',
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
}

final class AuthException implements Exception {
  const AuthException(this.message);

  final String message;
}
