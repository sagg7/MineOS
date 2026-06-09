import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/auth_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/application/session_controller.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/api_auth_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/secure_session_store.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_locale_controller.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_locale_scope.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';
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

  @override
  void initState() {
    super.initState();
    _localeController = AppLocaleController()..restore();
    _sessionController = SessionController(
      authRepository: widget.authRepository ??
          ApiAuthRepository(
            sessionStore: const SecureSessionStore(),
          ),
    )..restoreSession();
  }

  @override
  void dispose() {
    _localeController.dispose();
    _sessionController.dispose();
    super.dispose();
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
            title: 'Mining ERP',
            debugShowCheckedModeBanner: false,
            theme: AppTheme.light(),
            darkTheme: AppTheme.dark(),
            themeMode: ThemeMode.system,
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
      body: Center(
        child: CircularProgressIndicator(),
      ),
    );
  }
}
