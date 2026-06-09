final class ShiftIncident {
  const ShiftIncident({
    required this.id,
    required this.category,
    required this.description,
    required this.isSensitive,
  });

  final int id;
  final String category;
  final String description;
  final bool isSensitive;
}
