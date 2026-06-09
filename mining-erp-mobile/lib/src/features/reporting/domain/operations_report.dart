final class OperationsReport {
  const OperationsReport({
    required this.metrics,
    required this.fronts,
    required this.trend,
  });

  final OperationsReportMetrics metrics;
  final List<OperationsFrontReport> fronts;
  final List<OperationsTrendReport> trend;
}

final class OperationsReportMetrics {
  const OperationsReportMetrics({
    required this.shifts,
    required this.open,
    required this.closed,
    required this.closureRate,
    required this.productions,
    required this.incidents,
    required this.evidences,
    required this.evidenceGap,
    required this.approved,
  });

  final int shifts;
  final int open;
  final int closed;
  final int closureRate;
  final int productions;
  final int incidents;
  final int evidences;
  final int evidenceGap;
  final int approved;
}

final class OperationsFrontReport {
  const OperationsFrontReport({
    required this.frontId,
    required this.shifts,
    required this.closed,
    required this.open,
    required this.productions,
    required this.incidents,
    required this.evidences,
    required this.evidenceGap,
    required this.approved,
  });

  final String frontId;
  final int shifts;
  final int closed;
  final int open;
  final int productions;
  final int incidents;
  final int evidences;
  final int evidenceGap;
  final int approved;
}

final class OperationsTrendReport {
  const OperationsTrendReport({
    required this.date,
    required this.shifts,
    required this.closed,
    required this.productions,
    required this.incidents,
    required this.evidences,
  });

  final String date;
  final int shifts;
  final int closed;
  final int productions;
  final int incidents;
  final int evidences;
}
