import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/api_shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/offline_shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';

ShiftRepository buildShiftRepository({
  required String token,
}) {
  return OfflineShiftRepository(
    remote: ApiShiftRepository(token: token),
  );
}
