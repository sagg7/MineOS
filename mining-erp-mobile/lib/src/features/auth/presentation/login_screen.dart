import 'dart:math' as math;

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/application/session_controller.dart';
import 'package:mining_erp_mobile_blueprint/src/core/config/app_environment.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_strings.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/language_toggle_button.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({
    required this.sessionController,
    super.key,
  });

  final SessionController sessionController;

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  static const _backgroundAsset = 'assets/images/login_mining_bg.jpeg';

  final _formKey = GlobalKey<FormState>();
  final _emailController = TextEditingController(text: 'admin@mining-erp.test');
  final _passwordController = TextEditingController(text: 'password');

  bool _obscurePassword = true;

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final width = MediaQuery.sizeOf(context).width;
    final isCompact = width < 920;
    final viewportHeight = MediaQuery.sizeOf(context).height;
    final showPreviewEntry = kDebugMode || AppEnvironment.previewEntryEnabled;
    final useTightMobileLayout = isCompact && viewportHeight < 820;

    return Scaffold(
      body: LayoutBuilder(
        builder: (context, constraints) {
          return Stack(
            children: [
              const Positioned.fill(
                child: _BackgroundLayer(assetPath: _backgroundAsset),
              ),
              Positioned.fill(
                child: DecoratedBox(
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      begin: Alignment.topCenter,
                      end: Alignment.bottomCenter,
                      colors: [
                        Colors.black.withValues(alpha: 0.18),
                        const Color(0xFF08111E).withValues(alpha: 0.72),
                        const Color(0xFF060C14),
                      ],
                      stops: const [0.0, 0.48, 1.0],
                    ),
                  ),
                ),
              ),
              Positioned.fill(
                child: DecoratedBox(
                  decoration: BoxDecoration(
                    gradient: RadialGradient(
                      center: const Alignment(-0.2, -0.7),
                      radius: 1.05,
                      colors: [
                        const Color(0xFFEA580C).withValues(alpha: 0.18),
                        Colors.transparent,
                      ],
                    ),
                  ),
                ),
              ),
              SafeArea(
                child: Padding(
                  padding: EdgeInsets.symmetric(
                    horizontal: isCompact ? 18 : 32,
                    vertical: isCompact ? 14 : 28,
                  ),
                  child: ConstrainedBox(
                    constraints: BoxConstraints(
                      minHeight: math.max(
                        0,
                        constraints.maxHeight - (isCompact ? 28 : 56),
                      ),
                    ),
                    child: isCompact
                        ? SingleChildScrollView(
                            padding: EdgeInsets.only(
                              bottom:
                                  MediaQuery.viewInsetsOf(context).bottom + 12,
                            ),
                            child: _MobileLoginLayout(
                              tight: useTightMobileLayout,
                              form: _FormBlock(
                                compact: useTightMobileLayout,
                                formKey: _formKey,
                                emailController: _emailController,
                                passwordController: _passwordController,
                                sessionController: widget.sessionController,
                                obscurePassword: _obscurePassword,
                                onTogglePassword: () {
                                  setState(() {
                                    _obscurePassword = !_obscurePassword;
                                  });
                                },
                                onSubmit: _submit,
                                showPreviewEntry: showPreviewEntry,
                                onPreview:
                                    widget.sessionController.enterPreviewMode,
                              ),
                            ),
                          )
                        : _DesktopLoginLayout(
                            form: SizedBox(
                              width: 430,
                              child: _FormBlock(
                                formKey: _formKey,
                                emailController: _emailController,
                                passwordController: _passwordController,
                                sessionController: widget.sessionController,
                                obscurePassword: _obscurePassword,
                                onTogglePassword: () {
                                  setState(() {
                                    _obscurePassword = !_obscurePassword;
                                  });
                                },
                                onSubmit: _submit,
                                showPreviewEntry: showPreviewEntry,
                                onPreview:
                                    widget.sessionController.enterPreviewMode,
                              ),
                            ),
                          ),
                  ),
                ),
              ),
            ],
          );
        },
      ),
    );
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    widget.sessionController.clearError();

    await widget.sessionController.login(
      email: _emailController.text.trim(),
      password: _passwordController.text,
    );
  }
}

class _DesktopLoginLayout extends StatelessWidget {
  const _DesktopLoginLayout({required this.form});

  final Widget form;

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        const Align(
          alignment: Alignment.topRight,
          child: _TopBar(),
        ),
        Row(
          crossAxisAlignment: CrossAxisAlignment.end,
          children: [
            Expanded(
              child: Padding(
                padding: const EdgeInsets.only(right: 40),
                child: _EntranceMotion(
                  delayFactor: 0.0,
                  offset: const Offset(-20, 24),
                  child: const _BrandPanel(compact: false),
                ),
              ),
            ),
            _EntranceMotion(
              delayFactor: 0.12,
              offset: const Offset(20, 28),
              child: form,
            ),
          ],
        ),
      ],
    );
  }
}

class _MobileLoginLayout extends StatelessWidget {
  const _MobileLoginLayout({
    required this.form,
    required this.tight,
  });

  final Widget form;
  final bool tight;

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const Align(
          alignment: Alignment.topRight,
          child: _TopBar(),
        ),
        SizedBox(height: tight ? 2 : 8),
        Column(
          mainAxisAlignment: MainAxisAlignment.end,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            _EntranceMotion(
              delayFactor: 0.0,
              offset: const Offset(0, 20),
              child: _BrandPanel(compact: true, tight: tight),
            ),
            SizedBox(height: tight ? 8 : 12),
            _EntranceMotion(
              delayFactor: 0.12,
              offset: const Offset(0, 28),
              child: form,
            ),
          ],
        ),
      ],
    );
  }
}

class _TopBar extends StatelessWidget {
  const _TopBar();

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: Colors.black.withValues(alpha: 0.28),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: Colors.white.withValues(alpha: 0.16)),
      ),
      child: const LanguageToggleButton(),
    );
  }
}

class _BrandPanel extends StatelessWidget {
  const _BrandPanel({
    required this.compact,
    this.tight = false,
  });

  final bool compact;
  final bool tight;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final strings = context.strings;
    return Column(
      mainAxisAlignment: MainAxisAlignment.end,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (!compact) ...[
          _LoginBadge(label: strings.t('login.badge')),
          SizedBox(height: compact ? (tight ? 8 : 12) : 22),
        ],
        _MineOsWordmark(compact: compact),
        SizedBox(height: compact ? 8 : 24),
        if (!compact) ...[
          Text(
            strings.t('login.hero.title'),
            style: theme.textTheme.displaySmall?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.w800,
              letterSpacing: -1.2,
            ),
          ),
          const SizedBox(height: 10),
        ],
        if (!compact)
          ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 520),
            child: Text(
              strings.t('login.hero.subtitle'),
              style: theme.textTheme.bodyLarge?.copyWith(
                color: Colors.white.withValues(alpha: 0.82),
                height: 1.5,
              ),
            ),
          ),
        if (!compact && !tight) ...[
          SizedBox(height: compact ? 10 : 18),
          Text(
            strings.t('login.background_caption'),
            style: theme.textTheme.bodyMedium?.copyWith(
              color: Colors.white.withValues(alpha: 0.66),
            ),
          ),
        ],
      ],
    );
  }
}

class _MineOsWordmark extends StatelessWidget {
  const _MineOsWordmark({required this.compact});

  final bool compact;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: compact ? 58 : 72,
          height: compact ? 58 : 72,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(compact ? 18 : 22),
            gradient: const LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: [
                Color(0xFFF97316),
                Color(0xFFFB923C),
              ],
            ),
            boxShadow: const [
              BoxShadow(
                color: Color(0x44F97316),
                blurRadius: 18,
                offset: Offset(0, 10),
              ),
            ],
          ),
          child: Stack(
            alignment: Alignment.center,
            children: [
              Icon(
                Icons.hexagon_outlined,
                color: Colors.white.withValues(alpha: 0.2),
                size: compact ? 30 : 34,
              ),
              Icon(
                Icons.terrain_rounded,
                color: Colors.white,
                size: compact ? 24 : 28,
              ),
            ],
          ),
        ),
        const SizedBox(width: 16),
        Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'MineOS',
              style: (compact
                      ? theme.textTheme.headlineMedium
                      : theme.textTheme.displaySmall)
                  ?.copyWith(
                color: Colors.white,
                fontWeight: FontWeight.w800,
                letterSpacing: compact ? -0.8 : -1.4,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              'CONTROL',
              style: theme.textTheme.labelMedium?.copyWith(
                color: const Color(0xFFFDAA74),
                letterSpacing: 3.1,
              ),
            ),
          ],
        ),
      ],
    );
  }
}

class _FormBlock extends StatelessWidget {
  const _FormBlock({
    this.compact = false,
    required this.formKey,
    required this.emailController,
    required this.passwordController,
    required this.sessionController,
    required this.obscurePassword,
    required this.onTogglePassword,
    required this.onSubmit,
    required this.showPreviewEntry,
    required this.onPreview,
  });

  final bool compact;
  final GlobalKey<FormState> formKey;
  final TextEditingController emailController;
  final TextEditingController passwordController;
  final SessionController sessionController;
  final bool obscurePassword;
  final VoidCallback onTogglePassword;
  final Future<void> Function() onSubmit;
  final bool showPreviewEntry;
  final VoidCallback onPreview;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final strings = context.strings;
    return Container(
      padding: compact
          ? const EdgeInsets.fromLTRB(18, 14, 18, 16)
          : const EdgeInsets.fromLTRB(24, 24, 24, 22),
      decoration: BoxDecoration(
        color: const Color(0xFF08111E).withValues(alpha: 0.8),
        borderRadius: BorderRadius.circular(compact ? 24 : 30),
        border: Border.all(color: Colors.white.withValues(alpha: 0.14)),
        boxShadow: const [
          BoxShadow(
            color: Color(0x33000000),
            blurRadius: 28,
            offset: Offset(0, 14),
          ),
        ],
      ),
      child: Form(
        key: formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              strings.t('login.title'),
              style: (compact
                      ? theme.textTheme.headlineMedium
                      : theme.textTheme.headlineMedium)
                  ?.copyWith(
                color: Colors.white,
                fontWeight: FontWeight.w800,
              ),
            ),
            if (!compact) ...[
              SizedBox(height: compact ? 6 : 8),
              Text(
                strings.t('login.subtitle'),
                style: theme.textTheme.bodyMedium?.copyWith(
                  color: Colors.white.withValues(alpha: 0.78),
                  height: compact ? 1.4 : 1.5,
                ),
              ),
            ],
            SizedBox(height: compact ? 10 : 20),
            _GlassField(
              compact: compact,
              controller: emailController,
              keyboardType: TextInputType.emailAddress,
              autofillHints: const [
                AutofillHints.username,
                AutofillHints.email
              ],
              label: strings.t('login.email'),
              icon: Icons.mail_outline_rounded,
              validator: (value) {
                if (value == null || value.isEmpty || !value.contains('@')) {
                  return strings.t('login.email_error');
                }

                return null;
              },
            ),
            SizedBox(height: compact ? 10 : 14),
            _GlassField(
              compact: compact,
              controller: passwordController,
              obscureText: obscurePassword,
              autofillHints: const [AutofillHints.password],
              label: strings.t('login.password'),
              icon: Icons.lock_outline_rounded,
              trailing: IconButton(
                onPressed: onTogglePassword,
                icon: Icon(
                  obscurePassword
                      ? Icons.visibility_off_outlined
                      : Icons.visibility_outlined,
                  color: Colors.white.withValues(alpha: 0.74),
                ),
              ),
              validator: (value) {
                if (value == null || value.isEmpty) {
                  return strings.t('login.password_error');
                }

                return null;
              },
            ),
            if (sessionController.errorMessage case final message?) ...[
              const SizedBox(height: 14),
              _ErrorBanner(message: message),
            ],
            SizedBox(height: compact ? 12 : 22),
            SizedBox(
              width: double.infinity,
              child: FilledButton(
                style: FilledButton.styleFrom(
                  minimumSize: Size.fromHeight(compact ? 48 : 58),
                  backgroundColor: const Color(0xFFF97316),
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(18),
                  ),
                  textStyle: theme.textTheme.titleMedium?.copyWith(
                    fontWeight: FontWeight.w800,
                  ),
                ),
                onPressed: sessionController.isBusy ? null : onSubmit,
                child: sessionController.isBusy
                    ? const SizedBox.square(
                        dimension: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2.2,
                          color: Colors.white,
                        ),
                      )
                    : Text(strings.t('login.submit')),
              ),
            ),
            if (showPreviewEntry) ...[
              const SizedBox(height: 10),
              Center(
                child: TextButton(
                  onPressed: sessionController.isBusy ? null : onPreview,
                  child: Text(strings.t('login.preview_entry')),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _GlassField extends StatelessWidget {
  const _GlassField({
    this.compact = false,
    required this.controller,
    required this.label,
    required this.icon,
    required this.validator,
    this.keyboardType,
    this.autofillHints,
    this.obscureText = false,
    this.trailing,
  });

  final bool compact;
  final TextEditingController controller;
  final String label;
  final IconData icon;
  final String? Function(String?) validator;
  final TextInputType? keyboardType;
  final Iterable<String>? autofillHints;
  final bool obscureText;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return TextFormField(
      controller: controller,
      keyboardType: keyboardType,
      autofillHints: autofillHints,
      obscureText: obscureText,
      style: theme.textTheme.titleMedium?.copyWith(
        color: Colors.white,
        fontWeight: FontWeight.w600,
      ),
      cursorColor: Colors.white,
      decoration: InputDecoration(
        labelText: label,
        labelStyle: theme.textTheme.bodyLarge?.copyWith(
          color: Colors.white.withValues(alpha: 0.68),
        ),
        prefixIcon: Icon(icon, color: Colors.white.withValues(alpha: 0.78)),
        suffixIcon: trailing,
        filled: true,
        fillColor: Colors.white.withValues(alpha: 0.08),
        contentPadding: EdgeInsets.symmetric(
          horizontal: 18,
          vertical: compact ? 14 : 20,
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(compact ? 18 : 22),
          borderSide: BorderSide(color: Colors.white.withValues(alpha: 0.14)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(compact ? 18 : 22),
          borderSide: const BorderSide(color: Color(0xFFF97316), width: 1.3),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(compact ? 18 : 22),
          borderSide: const BorderSide(color: Color(0xFFF87171)),
        ),
        focusedErrorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(compact ? 18 : 22),
          borderSide: const BorderSide(color: Color(0xFFF87171), width: 1.3),
        ),
      ),
      validator: validator,
    );
  }
}

class _ErrorBanner extends StatelessWidget {
  const _ErrorBanner({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: const Color(0xFF991B1B).withValues(alpha: 0.88),
        borderRadius: BorderRadius.circular(18),
        border:
            Border.all(color: const Color(0xFFFCA5A5).withValues(alpha: 0.4)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Padding(
            padding: EdgeInsets.only(top: 1),
            child: Icon(
              Icons.error_outline_rounded,
              color: Colors.white,
              size: 18,
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              message,
              style: theme.textTheme.bodyMedium?.copyWith(
                color: Colors.white,
                height: 1.45,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _LoginBadge extends StatelessWidget {
  const _LoginBadge({required this.label});

  final String label;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: Colors.white.withValues(alpha: 0.14)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(
            Icons.radio_button_checked_rounded,
            size: 10,
            color: Color(0xFFF97316),
          ),
          const SizedBox(width: 8),
          Text(
            label.toUpperCase(),
            style: theme.textTheme.labelMedium?.copyWith(
              color: Colors.white.withValues(alpha: 0.9),
            ),
          ),
        ],
      ),
    );
  }
}

class _BackgroundLayer extends StatelessWidget {
  const _BackgroundLayer({required this.assetPath});

  final String assetPath;

  @override
  Widget build(BuildContext context) {
    return Image.asset(
      assetPath,
      fit: BoxFit.cover,
      alignment: Alignment.topCenter,
      errorBuilder: (context, error, stackTrace) {
        return const DecoratedBox(
          decoration: BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topCenter,
              end: Alignment.bottomCenter,
              colors: [
                Color(0xFF183047),
                Color(0xFF0B1420),
              ],
            ),
          ),
        );
      },
    );
  }
}

class _EntranceMotion extends StatelessWidget {
  const _EntranceMotion({
    required this.child,
    this.delayFactor = 0,
    this.offset = const Offset(0, 18),
  });

  final Widget child;
  final double delayFactor;
  final Offset offset;

  @override
  Widget build(BuildContext context) {
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0, end: 1),
      duration: Duration(milliseconds: 560 + (delayFactor * 240).round()),
      curve: Curves.easeOutCubic,
      builder: (context, value, animatedChild) {
        final dx = offset.dx * (1 - value);
        final dy = offset.dy * (1 - value);

        return Opacity(
          opacity: value,
          child: Transform.translate(
            offset: Offset(dx, dy),
            child: animatedChild,
          ),
        );
      },
      child: child,
    );
  }
}
