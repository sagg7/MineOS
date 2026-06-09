import '../config/app_environment.dart';

final class ApiRuntimeConfig {
  const ApiRuntimeConfig._();

  static String resolveBaseUrl() {
    return AppEnvironment.apiBaseUrl;
  }
}
