final class CatalogOption {
  const CatalogOption({
    required this.code,
    required this.label,
    this.isSensitiveDefault = false,
  });

  final String code;
  final String label;
  final bool isSensitiveDefault;
}
