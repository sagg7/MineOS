final class AppEnvironment {
  const AppEnvironment._();

  static const String apiBaseUrlEnvKey = 'MINING_ERP_API_BASE_URL';

  // Fallback local para desarrollo. Si cambia el backend base, ajústalo aquí.
  static const String defaultApiBaseUrl = 'http://10.0.2.2:8000/api/v1';

  static String get apiBaseUrl {
    const configured = String.fromEnvironment(apiBaseUrlEnvKey);

    if (configured.isEmpty) {
      return _normalizeUrl(defaultApiBaseUrl);
    }

    return _normalizeUrl(configured);
  }

  static String _normalizeUrl(String value) {
    return value.endsWith('/') ? value.substring(0, value.length - 1) : value;
  }
}
