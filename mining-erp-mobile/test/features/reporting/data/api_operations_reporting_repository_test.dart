import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/data/api_operations_reporting_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/data/operations_report_cache_store.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/api_shift_repository.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('ApiOperationsReportingRepository', () {
    setUp(() {
      FlutterSecureStorage.setMockInitialValues({});
    });

    test('requests operations report with filters and parses aggregate payload',
        () async {
      late Uri requestedUri;
      final repository = ApiOperationsReportingRepository(
        token: 'token-123',
        baseUrl: 'http://backend.test/api/v1',
        cacheStore: const OperationsReportCacheStore(),
        client: MockClient((request) async {
          requestedUri = request.url;
          expect(request.headers['Authorization'], 'Bearer token-123');

          return http.Response(_payload, 200);
        }),
      );

      final report = await repository.getOperationsReport(
        status: 'closed',
        frontId: 'FR-01',
        dateFrom: '2026-04-01',
        dateTo: '2026-04-23',
        onlyEvidenceGaps: true,
      );

      expect(requestedUri.queryParameters['status'], 'closed');
      expect(requestedUri.queryParameters['front_id'], 'FR-01');
      expect(requestedUri.queryParameters['date_from'], '2026-04-01');
      expect(requestedUri.queryParameters['date_to'], '2026-04-23');
      expect(requestedUri.queryParameters['only_evidence_gaps'], '1');
      expect(report.metrics.shifts, 2);
      expect(report.metrics.closureRate, 50);
      expect(report.fronts.single.frontId, 'FR-01');
      expect(report.trend.single.date, '2026-04-23');
    });

    test('returns cached report when network fails for the same filter',
        () async {
      final cacheStore = const OperationsReportCacheStore();
      final onlineRepository = ApiOperationsReportingRepository(
        token: 'token-123',
        baseUrl: 'http://backend.test/api/v1',
        cacheStore: cacheStore,
        client: MockClient((request) async => http.Response(_payload, 200)),
      );
      await onlineRepository.getOperationsReport(
        status: 'closed',
        dateFrom: '2026-04-01',
      );

      final offlineRepository = ApiOperationsReportingRepository(
        token: 'token-123',
        baseUrl: 'http://backend.test/api/v1',
        cacheStore: cacheStore,
        client: MockClient((request) async {
          throw http.ClientException('offline', request.url);
        }),
      );

      final report = await offlineRepository.getOperationsReport(
        status: 'closed',
        dateFrom: '2026-04-01',
      );

      expect(report.metrics.shifts, 2);
      expect(report.fronts.single.evidenceGap, 1);
    });

    test('throws when network fails and no cache exists', () async {
      final repository = ApiOperationsReportingRepository(
        token: 'token-123',
        baseUrl: 'http://backend.test/api/v1',
        client: MockClient((request) async {
          throw http.ClientException('offline', request.url);
        }),
      );

      await expectLater(
        repository.getOperationsReport(status: 'open'),
        throwsA(isA<ShiftApiException>()),
      );
    });
  });
}

const _payload = '''
{
  "data": {
    "filters": {
      "status": "closed",
      "front_id": "FR-01",
      "date_from": "2026-04-01",
      "date_to": "2026-04-23",
      "only_evidence_gaps": true
    },
    "metrics": {
      "shifts": 2,
      "open": 1,
      "closed": 1,
      "closure_rate": 50,
      "productions": 4,
      "incidents": 3,
      "evidences": 2,
      "evidence_gap": 1,
      "approved": 1
    },
    "fronts": [
      {
        "front_id": "FR-01",
        "shifts": 2,
        "closed": 1,
        "open": 1,
        "productions": 4,
        "incidents": 3,
        "evidences": 2,
        "evidence_gap": 1,
        "approved": 1
      }
    ],
    "trend": [
      {
        "date": "2026-04-23",
        "shifts": 2,
        "closed": 1,
        "productions": 4,
        "incidents": 3,
        "evidences": 2
      }
    ]
  }
}
''';
