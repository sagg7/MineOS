import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;
import 'package:mining_erp_mobile_blueprint/src/core/network/api_runtime_config.dart';
import 'package:mining_erp_mobile_blueprint/src/core/network/user_agent_client.dart';
import 'package:mining_erp_mobile_blueprint/src/features/admin/data/admin_catalog_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/api_shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';

final class ApiAdminCatalogRepository implements AdminCatalogRepository {
  ApiAdminCatalogRepository({
    required String token,
    http.Client? client,
    String? baseUrl,
  })  : _token = token,
        _client = client ?? UserAgentClient(),
        _baseUrl = baseUrl ?? ApiRuntimeConfig.resolveBaseUrl();

  final String _token;
  final http.Client _client;
  final String _baseUrl;

  @override
  Future<void> createCatalogOption({
    required AdminCatalogKind kind,
    required CatalogOption option,
  }) async {
    await _sendJson(
      method: 'POST',
      path: _collectionPath(kind),
      body: _payloadFor(kind, option),
    );
  }

  @override
  Future<void> updateCatalogOption({
    required AdminCatalogKind kind,
    required String currentCode,
    required CatalogOption option,
  }) async {
    await _sendJson(
      method: 'PUT',
      path: '${_collectionPath(kind)}/$currentCode',
      body: _payloadFor(kind, option),
    );
  }

  @override
  Future<void> deleteCatalogOption({
    required AdminCatalogKind kind,
    required String code,
  }) async {
    await _sendJson(
      method: 'DELETE',
      path: '${_collectionPath(kind)}/$code',
    );
  }

  Future<void> _sendJson({
    required String method,
    required String path,
    Map<String, dynamic>? body,
  }) async {
    try {
      final request = http.Request(method, Uri.parse('$_baseUrl$path'))
        ..headers.addAll(_headers());

      if (body != null) {
        request.body = jsonEncode(body);
      }

      final streamed = await _client.send(request).timeout(
            const Duration(seconds: 10),
          );
      final response = await http.Response.fromStream(streamed);

      if (response.statusCode >= 400) {
        final payload = response.body.isEmpty
            ? <String, dynamic>{}
            : jsonDecode(response.body) as Map<String, dynamic>;
        throw ShiftApiException(
          payload['message'] as String? ??
              'No fue posible actualizar el catalogo.',
        );
      }
    } on SocketException {
      throw ShiftApiException(
        'No se pudo conectar con el backend en $_baseUrl.',
      );
    } on http.ClientException {
      throw ShiftApiException(
        'No se pudo conectar con el backend en $_baseUrl.',
      );
    } on TimeoutException {
      throw const ShiftApiException(
        'La conexion con el backend tardo demasiado.',
      );
    }
  }

  Map<String, String> _headers() {
    return {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      'Authorization': 'Bearer $_token',
    };
  }

  String _collectionPath(AdminCatalogKind kind) {
    return switch (kind) {
      AdminCatalogKind.front => '/admin/shift-catalogs/fronts',
      AdminCatalogKind.crew => '/admin/shift-catalogs/crews',
      AdminCatalogKind.incidentCategory =>
        '/admin/shift-catalogs/incident-categories',
    };
  }

  Map<String, dynamic> _payloadFor(
    AdminCatalogKind kind,
    CatalogOption option,
  ) {
    return {
      'code': option.code,
      'label': option.label,
      if (kind == AdminCatalogKind.incidentCategory)
        'is_sensitive_default': option.isSensitiveDefault,
    };
  }
}
