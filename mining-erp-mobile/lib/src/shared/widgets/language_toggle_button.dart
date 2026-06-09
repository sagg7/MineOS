import 'package:flutter/material.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_locale_scope.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_strings.dart';

class LanguageToggleButton extends StatelessWidget {
  const LanguageToggleButton({
    super.key,
  });

  @override
  Widget build(BuildContext context) {
    final controller = AppLocaleScope.maybeControllerOf(context);

    return IconButton(
      onPressed: controller?.toggle,
      tooltip: context.strings.t('language.tooltip'),
      icon: Text(
        context.strings.t('language.toggle'),
        style: Theme.of(context).textTheme.labelLarge?.copyWith(
              fontWeight: FontWeight.w800,
            ),
      ),
    );
  }
}
