import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';

final class ShiftCatalogs {
  const ShiftCatalogs({
    this.fronts = const [],
    this.crews = const [],
    this.incidentCategories = const [],
  });

  final List<CatalogOption> fronts;
  final List<CatalogOption> crews;
  final List<CatalogOption> incidentCategories;
}
