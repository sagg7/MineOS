import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:http/http.dart' as http;
import 'package:mining_erp_mobile_blueprint/src/core/network/api_runtime_config.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/offline_evidence_issue.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_catalogs.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_incident.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_evidence.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_production.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_status.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_validation.dart';

final class ApiShiftRepository implements ShiftRepository {
  ApiShiftRepository({
    required String token,
    http.Client? client,
    String? baseUrl,
  })  : _token = token,
        _client = client ?? http.Client(),
        _baseUrl = baseUrl ?? ApiRuntimeConfig.resolveBaseUrl();

  final String _token;
  final http.Client _client;
  final String _baseUrl;

  @override
  Future<ShiftCatalogs> getCatalogs() async {
    try {
      final response = await _client
          .get(
            Uri.parse('$_baseUrl/shift-catalogs'),
            headers: _headers(),
          )
          .timeout(const Duration(seconds: 10));
      final payload = jsonDecode(response.body) as Map<String, dynamic>;

      if (response.statusCode >= 400) {
        throw _exceptionFromPayload(
          response.statusCode,
          payload,
          fallbackMessage: 'No fue posible cargar los catalogos.',
        );
      }

      final data = payload['data'] as Map<String, dynamic>;

      return ShiftCatalogs(
        fronts: _catalogFromJson(data['fronts'] as List<dynamic>? ?? const []),
        crews: _catalogFromJson(data['crews'] as List<dynamic>? ?? const []),
        incidentCategories: _catalogFromJson(
          data['incident_categories'] as List<dynamic>? ?? const [],
        ),
      );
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

  @override
  Future<ShiftSummary> create({
    required String shiftCode,
    required String frontId,
    required String crewName,
    required String supervisorName,
    String? notes,
  }) async {
    try {
      final response = await _client
          .post(
            Uri.parse('$_baseUrl/shifts'),
            headers: _headers(),
            body: jsonEncode({
              'shift_code': shiftCode,
              'front_id': frontId,
              'crew_name': crewName,
              'supervisor_name': supervisorName,
              'notes': notes,
            }),
          )
          .timeout(const Duration(seconds: 10));

      final payload = jsonDecode(response.body) as Map<String, dynamic>;

      if (response.statusCode >= 400) {
        throw _exceptionFromPayload(
          response.statusCode,
          payload,
          fallbackMessage: 'No fue posible crear el turno.',
        );
      }

      return _fromJson(payload['data'] as Map<String, dynamic>);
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

  @override
  Future<ShiftSummary> getById(int shiftId) async {
    try {
      final response = await _client
          .get(
            Uri.parse('$_baseUrl/shifts/$shiftId'),
            headers: _headers(),
          )
          .timeout(const Duration(seconds: 10));
      final payload = jsonDecode(response.body) as Map<String, dynamic>;

      if (response.statusCode >= 400) {
        throw _exceptionFromPayload(
          response.statusCode,
          payload,
          fallbackMessage: 'No fue posible cargar el turno.',
        );
      }

      return _fromJson(payload['data'] as Map<String, dynamic>);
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

  @override
  Future<ShiftSummary> addIncident({
    required int shiftId,
    required String category,
    required String description,
    required bool isSensitive,
    String? clientRevision,
  }) async {
    try {
      final response = await _client
          .post(
            Uri.parse('$_baseUrl/shifts/$shiftId/incidents'),
            headers: _headers(),
            body: jsonEncode({
              'category': category,
              'description': description,
              'is_sensitive': isSensitive,
              'client_revision': clientRevision,
            }),
          )
          .timeout(const Duration(seconds: 10));
      final payload = jsonDecode(response.body) as Map<String, dynamic>;

      if (response.statusCode >= 400) {
        throw _exceptionFromPayload(
          response.statusCode,
          payload,
          fallbackMessage: 'No fue posible registrar la incidencia.',
        );
      }

      return _fromJson(payload['data'] as Map<String, dynamic>);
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

  @override
  Future<ShiftSummary> uploadEvidence({
    required int shiftId,
    required Uint8List bytes,
    required String fileName,
    int? shiftIncidentId,
    String? clientRevision,
  }) async {
    try {
      final request = http.MultipartRequest(
        'POST',
        Uri.parse('$_baseUrl/shifts/$shiftId/evidences'),
      )
        ..headers.addAll(_multipartHeaders())
        ..files.add(
          http.MultipartFile.fromBytes(
            'file',
            bytes,
            filename: fileName,
          ),
        );

      if (shiftIncidentId != null) {
        request.fields['shift_incident_id'] = '$shiftIncidentId';
      }
      if (clientRevision != null) {
        request.fields['client_revision'] = clientRevision;
      }

      final streamed =
          await request.send().timeout(const Duration(seconds: 20));
      final response = await http.Response.fromStream(streamed);
      final payload = jsonDecode(response.body) as Map<String, dynamic>;

      if (response.statusCode >= 400) {
        throw _exceptionFromPayload(
          response.statusCode,
          payload,
          fallbackMessage: 'No fue posible cargar la evidencia.',
        );
      }

      return _fromJson(payload['data'] as Map<String, dynamic>);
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

  @override
  Future<DownloadedShiftEvidence> downloadEvidence({
    required int shiftId,
    required int evidenceId,
  }) async {
    try {
      final response = await _client.get(
        Uri.parse('$_baseUrl/shifts/$shiftId/evidences/$evidenceId/download'),
        headers: {
          'Accept': 'application/octet-stream',
          'Authorization': 'Bearer $_token',
        },
      ).timeout(const Duration(seconds: 20));

      if (response.statusCode >= 400) {
        Map<String, dynamic> payload = const {};
        if (response.body.isNotEmpty) {
          final decoded = jsonDecode(response.body);
          if (decoded is Map<String, dynamic>) {
            payload = decoded;
          }
        }

        throw _exceptionFromPayload(
          response.statusCode,
          payload,
          fallbackMessage: 'No fue posible descargar la evidencia.',
        );
      }

      final disposition = response.headers['content-disposition'];
      final fileName = disposition != null && disposition.contains('filename=')
          ? disposition.split('filename=').last.replaceAll('"', '').trim()
          : 'evidence-$evidenceId';

      return DownloadedShiftEvidence(
        fileName: fileName,
        bytes: response.bodyBytes,
        mimeType: response.headers['content-type'],
      );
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

  @override
  Future<ShiftSummary> relinkEvidence({
    required int shiftId,
    required int evidenceId,
    int? shiftIncidentId,
  }) async {
    try {
      final response = await _client
          .put(
            Uri.parse('$_baseUrl/shifts/$shiftId/evidences/$evidenceId'),
            headers: _headers(),
            body: jsonEncode({
              'shift_incident_id': shiftIncidentId,
            }),
          )
          .timeout(const Duration(seconds: 10));
      final payload = jsonDecode(response.body) as Map<String, dynamic>;

      if (response.statusCode >= 400) {
        throw _exceptionFromPayload(
          response.statusCode,
          payload,
          fallbackMessage: 'No fue posible re-vincular la evidencia.',
        );
      }

      return _fromJson(payload['data'] as Map<String, dynamic>);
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

  @override
  Future<ShiftSummary> addProduction({
    required int shiftId,
    required String metricType,
    required double quantity,
    required String unit,
    String? notes,
    String? clientRevision,
  }) async {
    try {
      final response = await _client
          .post(
            Uri.parse('$_baseUrl/shifts/$shiftId/productions'),
            headers: _headers(),
            body: jsonEncode({
              'metric_type': metricType,
              'quantity': quantity,
              'unit': unit,
              'notes': notes,
              'client_revision': clientRevision,
            }),
          )
          .timeout(const Duration(seconds: 10));
      final payload = jsonDecode(response.body) as Map<String, dynamic>;

      if (response.statusCode >= 400) {
        throw _exceptionFromPayload(
          response.statusCode,
          payload,
          fallbackMessage: 'No fue posible registrar la produccion.',
        );
      }

      return _fromJson(payload['data'] as Map<String, dynamic>);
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

  @override
  Future<ShiftSummary> close(
    int shiftId, {
    String? clientRevision,
  }) async {
    try {
      final response = await _client
          .post(
            Uri.parse('$_baseUrl/shifts/$shiftId/close'),
            headers: _headers(),
            body: jsonEncode({
              'client_revision': clientRevision,
            }),
          )
          .timeout(const Duration(seconds: 10));
      final payload = jsonDecode(response.body) as Map<String, dynamic>;

      if (response.statusCode >= 400) {
        throw _exceptionFromPayload(
          response.statusCode,
          payload,
          fallbackMessage: 'No fue posible cerrar el turno.',
        );
      }

      return _fromJson(payload['data'] as Map<String, dynamic>);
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

  @override
  Future<ShiftSummary> reviewValidation({
    required int shiftId,
    required String decision,
    String? notes,
    String? clientRevision,
  }) async {
    try {
      final response = await _client
          .put(
            Uri.parse('$_baseUrl/shifts/$shiftId/validation'),
            headers: _headers(),
            body: jsonEncode({
              'decision': decision,
              'notes': notes,
              'client_revision': clientRevision,
            }),
          )
          .timeout(const Duration(seconds: 10));
      final payload = jsonDecode(response.body) as Map<String, dynamic>;

      if (response.statusCode >= 400) {
        throw _exceptionFromPayload(
          response.statusCode,
          payload,
          fallbackMessage: 'No fue posible registrar la validacion.',
        );
      }

      return getById(shiftId);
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

  @override
  Future<ShiftSyncStatus> getSyncStatus() async {
    return const ShiftSyncStatus();
  }

  @override
  Future<ShiftSyncStatus> syncPending() async {
    return const ShiftSyncStatus();
  }

  @override
  Future<List<OfflineEvidenceIssue>> listOfflineEvidenceIssues({
    int? shiftId,
  }) async {
    return const [];
  }

  @override
  Future<DownloadedShiftEvidence> loadOfflineEvidence({
    required String localPath,
    required String fileName,
    String? mimeType,
  }) {
    throw const ShiftApiException(
      'La evidencia offline solo esta disponible en el repositorio local.',
    );
  }

  @override
  Future<List<ShiftSummary>> list({
    String? status,
  }) async {
    final uri = Uri.parse('$_baseUrl/shifts').replace(
      queryParameters: status == null ? null : {'status': status},
    );

    try {
      final response = await _client.get(uri, headers: _headers()).timeout(
            const Duration(seconds: 10),
          );
      final payload = jsonDecode(response.body) as Map<String, dynamic>;

      if (response.statusCode >= 400) {
        throw _exceptionFromPayload(
          response.statusCode,
          payload,
          fallbackMessage: 'No fue posible cargar turnos.',
        );
      }

      return (payload['data'] as List<dynamic>)
          .map((item) => _fromJson(item as Map<String, dynamic>))
          .toList();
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

  Map<String, String> _multipartHeaders() {
    return {
      'Accept': 'application/json',
      'Authorization': 'Bearer $_token',
    };
  }

  ShiftSummary _fromJson(Map<String, dynamic> json) {
    return ShiftSummary(
      id: json['id'] as int,
      shiftCode: json['shift_code'] as String,
      frontId: json['front_id'] as String,
      crewName: json['crew_name'] as String,
      supervisorName: json['supervisor_name'] as String,
      status: json['status'] as String,
      createdAt: json['created_at'] as String?,
      operationalDate: json['operational_date'] as String?,
      revision: json['revision'] as String?,
      notes: json['notes'] as String?,
      closedAt: json['closed_at'] as String?,
      incidents: (json['incidents'] as List<dynamic>? ?? const [])
          .map(
            (item) => ShiftIncident(
              id: item['id'] as int,
              category: item['category'] as String,
              description: item['description'] as String,
              isSensitive: item['is_sensitive'] as bool,
            ),
          )
          .toList(),
      evidences: (json['evidences'] as List<dynamic>? ?? const [])
          .map(
            (item) => ShiftEvidence(
              id: item['id'] as int,
              shiftIncidentId: item['shift_incident_id'] as int?,
              fileName: item['file_name'] as String,
              mimeType: item['mime_type'] as String?,
              sizeBytes: item['size_bytes'] as int,
              uploadedAt: item['uploaded_at'] as String?,
              isPendingSync: false,
            ),
          )
          .toList(),
      productions: (json['productions'] as List<dynamic>? ?? const [])
          .map(
            (item) => ShiftProduction(
              id: item['id'] as int,
              metricType: item['metric_type'] as String,
              quantity: (item['quantity'] as num).toDouble(),
              unit: item['unit'] as String,
              notes: item['notes'] as String?,
            ),
          )
          .toList(),
      validation: switch (json['validation']) {
        final Map<String, dynamic> item => ShiftValidation(
            id: item['id'] as int,
            decision: item['decision'] as String,
            notes: item['notes'] as String?,
            reviewedBy: item['reviewed_by'] as int?,
            reviewedByName: item['reviewed_by_name'] as String?,
            reviewedAt: item['reviewed_at'] as String?,
          ),
        _ => null,
      },
    );
  }

  List<CatalogOption> _catalogFromJson(List<dynamic> items) {
    return items
        .map(
          (item) => CatalogOption(
            code: item['code'] as String,
            label: item['label'] as String,
            isSensitiveDefault: item['is_sensitive_default'] as bool? ?? false,
          ),
        )
        .toList();
  }

  ShiftApiException _exceptionFromPayload(
    int statusCode,
    Map<String, dynamic> payload, {
    required String fallbackMessage,
  }) {
    final message = payload['message'] as String? ?? fallbackMessage;

    if (statusCode == 409) {
      final conflict = payload['conflict'] as Map<String, dynamic>?;
      final currentShift = conflict?['current_shift'] as Map<String, dynamic>?;

      if (currentShift != null) {
        return ShiftConflictException(
          message: message,
          currentShift: _fromJson(currentShift),
          clientRevision: conflict?['client_revision'] as String?,
          currentRevision: conflict?['current_revision'] as String?,
        );
      }
    }

    return ShiftApiException(message);
  }
}

class ShiftApiException implements Exception {
  const ShiftApiException(this.message);

  final String message;
}

final class ShiftConflictException extends ShiftApiException {
  const ShiftConflictException({
    required String message,
    required this.currentShift,
    this.clientRevision,
    this.currentRevision,
  }) : super(message);

  final ShiftSummary currentShift;
  final String? clientRevision;
  final String? currentRevision;
}
