final class ShiftProduction {
  const ShiftProduction({
    required this.id,
    required this.metricType,
    required this.quantity,
    required this.unit,
    this.notes,
  });

  final int id;
  final String metricType;
  final double quantity;
  final String unit;
  final String? notes;
}
