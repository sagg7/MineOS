import 'dart:ui';

import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

final class AppLocaleController extends ChangeNotifier {
  AppLocaleController({
    FlutterSecureStorage? storage,
  }) : _storage = storage ?? const FlutterSecureStorage();

  static const supportedLocales = <Locale>[
    Locale('es'),
    Locale('en'),
  ];

  static const _storageKey = 'app_locale';

  final FlutterSecureStorage _storage;

  Locale _locale = const Locale('es');
  Locale get locale => _locale;

  Future<void> restore() async {
    final saved = await _storage.read(key: _storageKey);
    if (saved == null) {
      return;
    }

    Locale? locale;
    for (final item in supportedLocales) {
      if (item.languageCode == saved) {
        locale = item;
        break;
      }
    }

    if (locale == null || locale == _locale) {
      return;
    }

    _locale = locale;
    notifyListeners();
  }

  Future<void> setLocale(Locale locale) async {
    if (_locale == locale) {
      return;
    }

    _locale = locale;
    await _storage.write(key: _storageKey, value: locale.languageCode);
    notifyListeners();
  }

  Future<void> toggle() async {
    await setLocale(
        _locale.languageCode == 'es' ? const Locale('en') : const Locale('es'));
  }
}
