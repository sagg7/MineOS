final class HaulageLineSummary {
  const HaulageLineSummary({
    required this.id,
    required this.originType,
    this.originReference,
    required this.destinationType,
    this.destinationReference,
    this.tripCount,
    this.bucketCount,
  });

  final int id;
  final String originType;
  final String? originReference;
  final String destinationType;
  final String? destinationReference;
  final int? tripCount;
  final int? bucketCount;
}
