import 'package:flutter/material.dart';

@immutable
class OperationalTheme extends ThemeExtension<OperationalTheme> {
  const OperationalTheme({
    required this.canvas,
    required this.surface,
    required this.surfaceAlt,
    required this.surfaceRaised,
    required this.border,
    required this.borderStrong,
    required this.hero,
    required this.heroAlt,
    required this.textMuted,
    required this.textFaint,
    required this.accent,
    required this.accentStrong,
    required this.warning,
    required this.danger,
  });

  final Color canvas;
  final Color surface;
  final Color surfaceAlt;
  final Color surfaceRaised;
  final Color border;
  final Color borderStrong;
  final Color hero;
  final Color heroAlt;
  final Color textMuted;
  final Color textFaint;
  final Color accent;
  final Color accentStrong;
  final Color warning;
  final Color danger;

  @override
  OperationalTheme copyWith({
    Color? canvas,
    Color? surface,
    Color? surfaceAlt,
    Color? surfaceRaised,
    Color? border,
    Color? borderStrong,
    Color? hero,
    Color? heroAlt,
    Color? textMuted,
    Color? textFaint,
    Color? accent,
    Color? accentStrong,
    Color? warning,
    Color? danger,
  }) {
    return OperationalTheme(
      canvas: canvas ?? this.canvas,
      surface: surface ?? this.surface,
      surfaceAlt: surfaceAlt ?? this.surfaceAlt,
      surfaceRaised: surfaceRaised ?? this.surfaceRaised,
      border: border ?? this.border,
      borderStrong: borderStrong ?? this.borderStrong,
      hero: hero ?? this.hero,
      heroAlt: heroAlt ?? this.heroAlt,
      textMuted: textMuted ?? this.textMuted,
      textFaint: textFaint ?? this.textFaint,
      accent: accent ?? this.accent,
      accentStrong: accentStrong ?? this.accentStrong,
      warning: warning ?? this.warning,
      danger: danger ?? this.danger,
    );
  }

  @override
  OperationalTheme lerp(ThemeExtension<OperationalTheme>? other, double t) {
    if (other is! OperationalTheme) {
      return this;
    }

    return OperationalTheme(
      canvas: Color.lerp(canvas, other.canvas, t) ?? canvas,
      surface: Color.lerp(surface, other.surface, t) ?? surface,
      surfaceAlt: Color.lerp(surfaceAlt, other.surfaceAlt, t) ?? surfaceAlt,
      surfaceRaised:
          Color.lerp(surfaceRaised, other.surfaceRaised, t) ?? surfaceRaised,
      border: Color.lerp(border, other.border, t) ?? border,
      borderStrong:
          Color.lerp(borderStrong, other.borderStrong, t) ?? borderStrong,
      hero: Color.lerp(hero, other.hero, t) ?? hero,
      heroAlt: Color.lerp(heroAlt, other.heroAlt, t) ?? heroAlt,
      textMuted: Color.lerp(textMuted, other.textMuted, t) ?? textMuted,
      textFaint: Color.lerp(textFaint, other.textFaint, t) ?? textFaint,
      accent: Color.lerp(accent, other.accent, t) ?? accent,
      accentStrong:
          Color.lerp(accentStrong, other.accentStrong, t) ?? accentStrong,
      warning: Color.lerp(warning, other.warning, t) ?? warning,
      danger: Color.lerp(danger, other.danger, t) ?? danger,
    );
  }
}

extension OperationalThemeLookup on BuildContext {
  OperationalTheme get operationalTheme =>
      Theme.of(this).extension<OperationalTheme>()!;
}

final class AppTheme {
  const AppTheme._();

  static ThemeData light() {
    const scheme = ColorScheme(
      brightness: Brightness.light,
      primary: Color(0xFF006C49),
      onPrimary: Color(0xFFFFFFFF),
      secondary: Color(0xFF545F73),
      onSecondary: Color(0xFFFFFFFF),
      error: Color(0xFFBA1A1A),
      onError: Color(0xFFFFFFFF),
      surface: Color(0xFFF8FAFC),
      onSurface: Color(0xFF161D19),
    );

    const ops = OperationalTheme(
      canvas: Color(0xFFF4FBF4),
      surface: Color(0xFFFFFFFF),
      surfaceAlt: Color(0xFFEEF6EE),
      surfaceRaised: Color(0xFFE8F0E9),
      border: Color(0xFFBBCABF),
      borderStrong: Color(0xFF6C7A71),
      hero: Color(0xFF161D19),
      heroAlt: Color(0xFF006C49),
      textMuted: Color(0xFF3C4A42),
      textFaint: Color(0xFF6C7A71),
      accent: Color(0xFF10B981),
      accentStrong: Color(0xFF006C49),
      warning: Color(0xFFF59E0B),
      danger: Color(0xFFBA1A1A),
    );

    return _buildTheme(
      scheme: scheme,
      scaffoldBackgroundColor: ops.canvas,
      operationalTheme: ops,
    );
  }

  static ThemeData dark() {
    const scheme = ColorScheme(
      brightness: Brightness.dark,
      primary: Color(0xFF4EDEA3),
      onPrimary: Color(0xFF003824),
      secondary: Color(0xFFC5C6CC),
      onSecondary: Color(0xFF2E3035),
      error: Color(0xFFFFB4AB),
      onError: Color(0xFF690005),
      surface: Color(0xFF121416),
      onSurface: Color(0xFFE2E2E5),
    );

    const ops = OperationalTheme(
      canvas: Color(0xFF121416),
      surface: Color(0xFF1A1C1E),
      surfaceAlt: Color(0xFF1E2022),
      surfaceRaised: Color(0xFF282A2C),
      border: Color(0xFF3C4A42),
      borderStrong: Color(0xFF86948A),
      hero: Color(0xFF0C0E10),
      heroAlt: Color(0xFF1E2022),
      textMuted: Color(0xFFBBCABF),
      textFaint: Color(0xFF86948A),
      accent: Color(0xFF10B981),
      accentStrong: Color(0xFF4EDEA3),
      warning: Color(0xFFF59E0B),
      danger: Color(0xFFFF8A80),
    );

    return _buildTheme(
      scheme: scheme,
      scaffoldBackgroundColor: ops.canvas,
      operationalTheme: ops,
    );
  }

  static ThemeData _buildTheme({
    required ColorScheme scheme,
    required Color scaffoldBackgroundColor,
    required OperationalTheme operationalTheme,
  }) {
    final isDark = scheme.brightness == Brightness.dark;

    final textTheme = TextTheme(
      displaySmall: TextStyle(
        fontSize: 32,
        height: 1.05,
        fontWeight: FontWeight.w700,
        letterSpacing: -1.4,
        color: scheme.onSurface,
      ),
      headlineMedium: TextStyle(
        fontSize: 24,
        height: 1.15,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.6,
        color: scheme.onSurface,
      ),
      titleLarge: TextStyle(
        fontSize: 19,
        height: 1.2,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.4,
        color: scheme.onSurface,
      ),
      titleMedium: TextStyle(
        fontSize: 15,
        height: 1.25,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.15,
        color: scheme.onSurface,
      ),
      bodyLarge: TextStyle(
        fontSize: 15,
        height: isDark ? 1.58 : 1.52,
        color: scheme.onSurface,
      ),
      bodyMedium: TextStyle(
        fontSize: 13,
        height: isDark ? 1.52 : 1.48,
        color: operationalTheme.textMuted,
      ),
      labelLarge: TextStyle(
        fontSize: 11,
        height: 1,
        fontWeight: FontWeight.w700,
        letterSpacing: 1.35,
        color: operationalTheme.textMuted,
      ),
      labelMedium: TextStyle(
        fontSize: 11,
        height: 1,
        fontWeight: FontWeight.w700,
        letterSpacing: 1.45,
        color: operationalTheme.textMuted,
      ),
    );

    return ThemeData(
      colorScheme: scheme,
      scaffoldBackgroundColor: scaffoldBackgroundColor,
      useMaterial3: true,
      fontFamily: 'Inter',
      textTheme: textTheme,
      extensions: const [],
    ).copyWith(
      extensions: [operationalTheme],
      appBarTheme: AppBarTheme(
        centerTitle: false,
        backgroundColor: scaffoldBackgroundColor,
        foregroundColor: scheme.onSurface,
        elevation: 0,
        scrolledUnderElevation: 0,
        surfaceTintColor: Colors.transparent,
        titleTextStyle: textTheme.titleMedium,
      ),
      dividerColor: operationalTheme.border,
      cardTheme: CardThemeData(
        elevation: 0,
        margin: EdgeInsets.zero,
        color: operationalTheme.surface,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(6),
          side: BorderSide(color: operationalTheme.border),
        ),
      ),
      chipTheme: ChipThemeData(
        side: BorderSide(color: operationalTheme.border),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(4)),
        selectedColor: operationalTheme.accent,
        backgroundColor: operationalTheme.surfaceAlt,
        disabledColor: operationalTheme.surfaceRaised,
        labelStyle: textTheme.labelMedium!,
        secondaryLabelStyle: textTheme.labelMedium!.copyWith(
          color: scheme.onPrimary,
        ),
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          minimumSize: const Size.fromHeight(52),
          backgroundColor: scheme.primary,
          foregroundColor: scheme.onPrimary,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(4),
          ),
          textStyle: textTheme.titleMedium,
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          minimumSize: const Size.fromHeight(52),
          side: BorderSide(color: operationalTheme.border),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(4),
          ),
          foregroundColor: scheme.onSurface,
          textStyle: textTheme.titleMedium,
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: operationalTheme.surface,
        labelStyle: textTheme.bodyMedium,
        helperStyle: textTheme.bodyMedium?.copyWith(fontSize: 12),
        contentPadding:
            const EdgeInsets.symmetric(horizontal: 14, vertical: 16),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(4),
          borderSide: BorderSide(color: operationalTheme.border),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(4),
          borderSide: BorderSide(color: operationalTheme.border),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(4),
          borderSide: BorderSide(color: operationalTheme.accent, width: 1.4),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(4),
          borderSide: BorderSide(color: scheme.error),
        ),
        focusedErrorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(4),
          borderSide: BorderSide(color: scheme.error, width: 1.4),
        ),
      ),
      snackBarTheme: SnackBarThemeData(
        backgroundColor: operationalTheme.surfaceRaised,
        contentTextStyle: textTheme.bodyMedium?.copyWith(
          color: scheme.onSurface,
        ),
      ),
      progressIndicatorTheme: ProgressIndicatorThemeData(
        color: operationalTheme.accent,
        linearTrackColor: operationalTheme.surfaceRaised,
      ),
    );
  }
}
