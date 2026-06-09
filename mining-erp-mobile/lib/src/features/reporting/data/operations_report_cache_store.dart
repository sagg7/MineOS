import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/domain/operations_report.dart';

class OperationsReportCacheStore {
  const OperationsReportCacheStore();

  static const FlutterSecureStorage _storage = FlutterSecureStorage();
  static const String _prefix = 'operations_report_cache_';

  Future<OperationsReport?> read({
    String? status,
    String? frontId,
    String? dateFrom,
    String? dateTo,
    bool onlyEvidenceGaps = false,
  }) async {
    final raw = await _storage.read(
      key: _key(
        status: status,
        frontId: frontId,
        dateFrom: dateFrom,
        dateTo: dateTo,
        onlyEvidenceGaps: onlyEvidenceGaps,
      ),
    );

    if (raw == null) {
      return null;
    }

    return _fromJson(jsonDecode(raw) as Map<String, dynamic>);
  }

  Future<void> write({
    required OperationsReport report,
    String? status,
    String? frontId,
    String? dateFrom,
    String? dateTo,
    bool onlyEvidenceGaps = false,
  }) {
    return _storage.write(
      key: _key(
        status: status,
        frontId: frontId,
        dateFrom: dateFrom,
        dateTo: dateTo,
        onlyEvidenceGaps: onlyEvidenceGaps,
      ),
      value: jsonEncode(_toJson(report)),
    );
  }

  String _key({
    String? status,
    String? frontId,
    String? dateFrom,
    String? dateTo,
    bool onlyEvidenceGaps = false,
  }) {
    return [
      _prefix,
      status ?? 'all',
      frontId ?? 'all',
      dateFrom ?? 'from',
      dateTo ?? 'to',
      onlyEvidenceGaps ? 'gaps' : 'all-gaps',
    ].join('|');
  }

  Map<String, dynamic> _toJson(OperationsReport report) => {
        'metrics': {
          'shifts': report.metrics.shifts,
          'open': report.metrics.open,
          'closed': report.metrics.closed,
          'closureRate': report.metrics.closureRate,
          'productions': report.metrics.productions,
          'incidents': report.metrics.incidents,
          'evidences': report.metrics.evidences,
          'evidenceGap': report.metrics.evidenceGap,
          'approved': report.metrics.approved,
        },
        'fronts': report.fronts
            .map(
              (row) => {
                'frontId': row.frontId,
                'shifts': row.shifts,
                'closed': row.closed,
                'open': row.open,
                'productions': row.productions,
                'incidents': row.incidents,
                'evidences': row.evidences,
                'evidenceGap': row.evidenceGap,
                'approved': row.approved,
              },
            )
            .toList(),
        'trend': report.trend
            .map(
              (row) => {
                'date': row.date,
                'shifts': row.shifts,
                'closed': row.closed,
                'productions': row.productions,
                'incidents': row.incidents,
                'evidences': row.evidences,
              },
            )
            .toList(),
      };

  OperationsReport _fromJson(Map<String, dynamic> json) {
    final metrics = json['metrics'] as Map<String, dynamic>;

    return OperationsReport(
      metrics: OperationsReportMetrics(
        shifts: metrics['shifts'] as int,
        open: metrics['open'] as int,
        closed: metrics['closed'] as int,
        closureRate: metrics['closureRate'] as int,
        productions: metrics['productions'] as int,
        incidents: metrics['incidents'] as int,
        evidences: metrics['evidences'] as int,
        evidenceGap: metrics['evidenceGap'] as int,
        approved: metrics['approved'] as int,
      ),
      fronts: (json['fronts'] as List<dynamic>? ?? const [])
          .map(
            (item) => OperationsFrontReport(
              frontId: (item as Map<String, dynamic>)['frontId'] as String,
              shifts: item['shifts'] as int,
              closed: item['closed'] as int,
              open: item['open'] as int,
              productions: item['productions'] as int,
              incidents: item['incidents'] as int,
              evidences: item['evidences'] as int,
              evidenceGap: item['evidenceGap'] as int,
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
