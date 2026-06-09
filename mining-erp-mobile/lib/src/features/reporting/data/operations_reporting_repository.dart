import 'package:mining_erp_mobile_blueprint/src/features/reporting/domain/operations_report.dart';

abstract interface class OperationsReportingRepository {
  Future<OperationsReport> getOperationsReport({
    String? status,
    String? frontId,
    String? dateFrom,
    String? dateTo,
    bool onlyEvidenceGaps = false,
  });
}
