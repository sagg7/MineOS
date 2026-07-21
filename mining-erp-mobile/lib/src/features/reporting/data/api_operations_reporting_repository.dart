import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;
import 'package:mining_erp_mobile_blueprint/src/core/network/api_runtime_config.dart';
import 'package:mining_erp_mobile_blueprint/src/core/network/user_agent_client.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/data/operations_reporting_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/data/operations_report_cache_store.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/domain/operations_report.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/api_shift_repository.dart';

final class ApiOperationsReportingRepository
    implements OperationsReportingRepository {
  ApiOperationsReportingRepository({
    required String token,
    http.Client? client,
    String? baseUrl,
    OperationsReportCacheStore? cacheStore,
  })  : _token = token,
        _client = client ?? UserAgentClient(),
        _baseUrl = baseUrl ?? ApiRuntimeConfig.resolveBaseUrl(),
        _cacheStore = cacheStore ?? const OperationsReportCacheStore();

  final String _token;
  final http.Client _client;
  final String _baseUrl;
  final OperationsReportCacheStore _cacheStore;

  @override
  Future<OperationsReport> getOperationsReport({
    String? status,
    String? frontId,
    String? dateFrom,
    String? dateTo,
    bool onlyEvidenceGaps = false,
  }) async {
    try {
      final uri = Uri.parse('$_baseUrl/reporting/operations').replace(
        queryParameters: {
          if (status != null) 'status': status,
          if (frontId != null) 'front_id': frontId,
          if (dateFrom != null) 'date_from': dateFrom,
          if (dateTo != null) 'date_to': dateTo,
          if (onlyEvidenceGaps) 'only_evidence_gaps': '1',
        },
      );
      final response = await _client.get(
        uri,
        headers: {
          'Accept': 'application/json',
          'Authorization': 'Bearer $_token',
        },
      ).timeout(const Duration(seconds: 10));
      final payload = jsonDecode(response.body) as Map<String, dynamic>;

      if (response.statusCode >= 400) {
        throw ShiftApiException(
          payload['message'] as String? ??
              'No fue posible cargar reporting operativo.',
        );
      }

      final report = _fromJson(payload['data'] as Map<String, dynamic>);
      await _cacheStore.write(
        report: report,
        status: status,
        frontId: frontId,
        dateFrom: dateFrom,
        dateTo: dateTo,
        onlyEvidenceGaps: onlyEvidenceGaps,
      );

      return report;
    } on SocketException {
      return _cachedOrThrow(
        status: status,
        frontId: frontId,
        dateFrom: dateFrom,
        dateTo: dateTo,
        onlyEvidenceGaps: onlyEvidenceGaps,
        message: 'No se pudo conectar con el backend en $_baseUrl.',
      );
    } on http.ClientException {
      return _cachedOrThrow(
        status: status,
        frontId: frontId,
        dateFrom: dateFrom,
        dateTo: dateTo,
        onlyEvidenceGaps: onlyEvidenceGaps,
        message: 'No se pudo conectar con el backend en $_baseUrl.',
      );
    } on TimeoutException {
      return _cachedOrThrow(
        status: status,
        frontId: frontId,
        dateFrom: dateFrom,
        dateTo: dateTo,
        onlyEvidenceGaps: onlyEvidenceGaps,
        message: 'La conexion con el backend tardo demasiado.',
      );
    }
  }

  Future<OperationsReport> _cachedOrThrow({
    required String message,
    String? status,
    String? frontId,
    String? dateFrom,
    String? dateTo,
    bool onlyEvidenceGaps = false,
  }) async {
    final cached = await _cacheStore.read(
      status: status,
      frontId: frontId,
      dateFrom: dateFrom,
      dateTo: dateTo,
      onlyEvidenceGaps: onlyEvidenceGaps,
    );

    if (cached != null) {
      return cached;
    }

    throw ShiftApiException(message);
  }

  OperationsReport _fromJson(Map<String, dynamic> json) {
    final metrics = json['metrics'] as Map<String, dynamic>;

    return OperationsReport(
      metrics: OperationsReportMetrics(
        shifts: metrics['shifts'] as int,
        open: metrics['open'] as int,
        closed: metrics['closed'] as int,
        closureRate: metrics['closure_rate'] as int,
        productions: metrics['productions'] as int,
        incidents: metrics['incidents'] as int,
        evidences: metrics['evidences'] as int,
        evidenceGap: metrics['evidence_gap'] as int,
        approved: metrics['approved'] as int,
      ),
      fronts: (json['fronts'] as List<dynamic>? ?? const [])
          .map(
            (item) => OperationsFrontReport(
              frontId: (item as Map<String, dynamic>)['front_id'] as String,
              shifts: item['shifts'] as int,
              closed: item['closed'] as int,
              open: item['open'] as int,
              productions: item['productions'] as int,
              incidents: item['incidents'] as int,
              evidences: item['evidences'] as int,
              evidenceGap: item['evidence_gap'] as int,
              approved: item['approved'] as int,
            ),
          )
          .toList(),
      trend: (json['trend'] as List<dynamic>? ?? const [])
          .map(
            (item) => OperationsTrendReport(
              date: (item as Map<String, dynamic>)['date'] as String,
              shifts: item['shifts'] as int,
              closed: item['closed'] as int,
              productions: item['productions'] as int,
              incidents: item['incidents'] as int,
              evidences: item['evidences'] as int,
            ),
          )
          .toList(),
    );
  }
}
