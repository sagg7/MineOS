import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';

enum AdminCatalogKind {
  front,
  crew,
  incidentCategory,
}

abstract interface class AdminCatalogRepository {
  Future<void> createCatalogOption({
    required AdminCatalogKind kind,
    required CatalogOption option,
  });

  Future<void> updateCatalogOption({
    required AdminCatalogKind kind,
    required String currentCode,
    required CatalogOption option,
  });

  Future<void> deleteCatalogOption({
    required AdminCatalogKind kind,
    required String code,
  });
}
