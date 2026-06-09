import 'package:flutter/material.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_locale_controller.dart';

class AppLocaleScope extends InheritedNotifier<AppLocaleController> {
  const AppLocaleScope({
    required this.controller,
    required super.child,
    super.key,
  }) : super(notifier: controller);

  final AppLocaleController controller;

  static AppLocaleController? maybeControllerOf(BuildContext context) {
    return context
        .dependOnInheritedWidgetOfExactType<AppLocaleScope>()
        ?.controller;
  }

  static Locale localeOf(BuildContext context) {
    return maybeControllerOf(context)?.locale ?? const Locale('es');
  }
}
