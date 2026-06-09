final class ShiftValidation {
  const ShiftValidation({
    required this.id,
    required this.decision,
    this.notes,
    this.reviewedBy,
    this.reviewedByName,
    this.reviewedAt,
  });

  final int id;
  final String decision;
  final String? notes;
  final int? reviewedBy;
  final String? reviewedByName;
  final String? reviewedAt;
}
