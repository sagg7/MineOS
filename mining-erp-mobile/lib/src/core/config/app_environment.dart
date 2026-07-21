final class AppEnvironment {
  const AppEnvironment._();

  static const String apiBaseUrlEnvKey = 'MINING_ERP_API_BASE_URL';
  static const String previewModeEnvKey = 'MINING_ERP_PREVIEW_MODE';
  static const String previewEntryEnvKey = 'MINING_ERP_ENABLE_PREVIEW_ENTRY';

  // Fallback local para desarrollo. Si cambia el backend base, ajústalo aquí.
  static const String defaultApiBaseUrl = 'https://mine.codeshore.net/api/v1';

  static String get apiBaseUrl {
    const configured = String.fromEnvironment(apiBaseUrlEnvKey);

    if (configured.isEmpty) {
      return _normalizeUrl(defaultApiBaseUrl);
    }

    return _normalizeUrl(configured);
  }

  static bool get previewModeEnabled {
    const configured = String.fromEnvironment(previewModeEnvKey);
    return configured.toLowerCase() == 'true';
  }

  static bool get previewEntryEnabled {
    const configured = String.fromEnvironment(previewEntryEnvKey);
    return configured.toLowerCase() == 'true';
  }

  static String _normalizeUrl(String value) {
    return value.endsWith('/') ? value.substring(0, value.length - 1) : value;
  }
}
