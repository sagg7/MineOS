import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/application/session_controller.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/api_auth_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/auth_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/fake_auth_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/secure_session_store.dart';
import 'package:mining_erp_mobile_blueprint/src/core/config/app_environment.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_locale_controller.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_locale_scope.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';
import 'package:mining_erp_mobile_blueprint/src/dev/preview_repositories.dart';
import 'package:mining_erp_mobile_blueprint/src/features/auth/presentation/login_screen.dart';
import 'package:mining_erp_mobile_blueprint/src/features/dashboard/presentation/dashboard_screen.dart';

class MiningErpApp extends StatefulWidget {
  const MiningErpApp({
    this.authRepository,
    super.key,
  });

  final AuthRepository? authRepository;

  @override
  State<MiningErpApp> createState() => _MiningErpAppState();
}

class _MiningErpAppState extends State<MiningErpApp> {
  late final SessionController _sessionController;
  late final AppLocaleController _localeController;
  late final PreviewShiftRepository _previewShiftRepository;
  late final PreviewAdminCatalogRepository _previewAdminRepository;
  static const _previewReportingRepository =
      PreviewOperationsReportingRepository();

  ThemeMode _themeMode = ThemeMode.system;
  bool _applyingSessionPreferences = false;

  @override
  void initState() {
    super.initState();
    _previewShiftRepository = PreviewShiftRepository();
    _previewAdminRepository =
        PreviewAdminCatalogRepository(_previewShiftRepository);
    _sessionController = SessionController(
      authRepository: widget.authRepository ??
          (AppEnvironment.previewModeEnabled
              ? FakeAuthRepository(initialSession: kPreviewSession)
              : ApiAuthRepository(
                  sessionStore: const SecureSessionStore(),
                )),
    );
    _localeController = AppLocaleController();
    _sessionController.addListener(_applySessionPreferences);
    _localeController.addListener(_persistLocalePreference);
    _localeController.restore();
    _sessionController.restoreSession();
  }

  @override
  void dispose() {
    _sessionController.removeListener(_applySessionPreferences);
    _localeController.removeListener(_persistLocalePreference);
    _localeController.dispose();
    _sessionController.dispose();
    super.dispose();
  }

  void _applySessionPreferences() {
    final session = _sessionController.session;
    if (session == null) {
      return;
    }

    final locale = Locale(session.preferredLocale);
    if (_localeController.locale != locale) {
      _applyingSessionPreferences = true;
      _localeController.setLocale(locale).whenComplete(() {
        _applyingSessionPreferences = false;
      });
    }

    final themeMode = switch (session.preferredTheme) {
      'light' => ThemeMode.light,
      'dark' => ThemeMode.dark,
      _ => ThemeMode.system,
    };
    if (_themeMode != themeMode && mounted) {
      setState(() => _themeMode = themeMode);
    }
  }

  void _persistLocalePreference() {
    if (_applyingSessionPreferences ||
        _sessionController.state != SessionState.authenticated) {
      return;
    }

    final locale = _localeController.locale.languageCode;
    if (_sessionController.session?.preferredLocale != locale) {
      _sessionController.updatePreferences(preferredLocale: locale);
    }
  }

  void _setThemePreference(String value) {
    _sessionController.updatePreferences(preferredTheme: value);
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: Listenable.merge([
        _sessionController,
        _localeController,
      ]),
      builder: (context, child) {
        return AppLocaleScope(
          controller: _localeController,
          child: MaterialApp(
            title: 'MineOS Control',
            debugShowCheckedModeBanner: false,
            theme: AppTheme.light(),
            darkTheme: AppTheme.dark(),
            themeMode: _themeMode,
            locale: _localeController.locale,
            supportedLocales: AppLocaleController.supportedLocales,
            localizationsDelegates: const [
              GlobalMaterialLocalizations.delegate,
              GlobalWidgetsLocalizations.delegate,
              GlobalCupertinoLocalizations.delegate,
            ],
            home: switch (_sessionController.state) {
              SessionState.restoring => const _SplashScreen(),
              SessionState.authenticated => DashboardScreen(
                  sessionController: _sessionController,
                  preferredTheme: _sessionController.session!.preferredTheme,
                  onThemeChanged: _setThemePreference,
                  repository: _sessionController.isPreviewSession
                      ? _previewShiftRepository
                      : null,
                  reportingRepository: _sessionController.isPreviewSession
                      ? _previewReportingRepository
                      : null,
                  adminRepository: _sessionController.isPreviewSession
                      ? _previewAdminRepository
                      : null,
                ),
              SessionState.unauthenticated => LoginScreen(
                  sessionController: _sessionController,
                ),
            },
          ),
        );
      },
    );
  }
}

class _SplashScreen extends StatelessWidget {
  const _SplashScreen();

  @override
  Widget build(BuildContext context) {
    return const Scaffold(
      body: Center(child: CircularProgressIndicator()),
    );
  }
}
