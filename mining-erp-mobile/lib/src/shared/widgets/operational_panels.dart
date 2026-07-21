import 'package:flutter/material.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';

class OperationalSurface extends StatelessWidget {
  const OperationalSurface({
    required this.child,
    this.padding = const EdgeInsets.all(18),
    this.backgroundColor,
    this.borderColor,
    this.radius = 6,
    super.key,
  });

  final Widget child;
  final EdgeInsetsGeometry padding;
  final Color? backgroundColor;
  final Color? borderColor;
  final double radius;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return Container(
      padding: padding,
      decoration: BoxDecoration(
        color: backgroundColor ?? ops.surface,
        borderRadius: BorderRadius.circular(radius),
        border: Border.all(color: borderColor ?? ops.border),
        boxShadow: Theme.of(context).brightness == Brightness.light
            ? [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.03),
                  blurRadius: 18,
                  offset: const Offset(0, 6),
                ),
              ]
            : const [],
      ),
      child: child,
    );
  }
}

class SectionEyebrow extends StatelessWidget {
  const SectionEyebrow(this.label, {super.key, this.color});

  final String label;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    return Text(
      label.toUpperCase(),
      style: Theme.of(context).textTheme.labelMedium?.copyWith(
            color: color ?? context.operationalTheme.textMuted,
          ),
    );
  }
}

class StatusBadge extends StatelessWidget {
  const StatusBadge({
    required this.label,
    this.active = false,
    this.color,
    this.icon,
    super.key,
  });

  final String label;
  final bool active;
  final Color? color;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final ops = context.operationalTheme;
    final tone = color ?? (active ? ops.accent : ops.textMuted);

    return Semantics(
      label: 'Estado ${label.toUpperCase()}',
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
        decoration: BoxDecoration(
          color: tone.withValues(
              alpha: theme.brightness == Brightness.dark ? 0.12 : 0.08),
          borderRadius: BorderRadius.circular(4),
          border: Border.all(color: tone.withValues(alpha: 0.4)),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (icon != null) ...[
              Icon(icon, size: 14, color: tone),
              const SizedBox(width: 6),
            ],
            Text(
              label.toUpperCase(),
              style: theme.textTheme.labelMedium?.copyWith(color: tone),
            ),
          ],
        ),
      ),
    );
  }
}

class HeroSignal extends StatelessWidget {
  const HeroSignal({
    required this.value,
    required this.label,
    this.emphasisColor,
    super.key,
  });

  final String value;
  final String label;
  final Color? emphasisColor;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final ops = context.operationalTheme;
    final tone = emphasisColor ?? ops.accentStrong;

    return Container(
      padding: const EdgeInsets.fromLTRB(12, 12, 12, 10),
      decoration: BoxDecoration(
        color: theme.brightness == Brightness.dark
            ? Colors.white.withValues(alpha: 0.03)
            : ops.surface.withValues(alpha: 0.82),
        borderRadius: BorderRadius.circular(4),
        border: Border.all(color: ops.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 22,
            height: 3,
            decoration: BoxDecoration(
              color: tone,
              borderRadius: BorderRadius.circular(999),
            ),
          ),
          const SizedBox(height: 22),
          Text(
            value,
            style: theme.textTheme.titleLarge?.copyWith(
              color: theme.colorScheme.onSurface,
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            label.toUpperCase(),
            style: theme.textTheme.labelMedium?.copyWith(color: ops.textMuted),
          ),
        ],
      ),
    );
  }
}

class TelemetryTile extends StatelessWidget {
  const TelemetryTile({
    required this.label,
    required this.value,
    this.unit,
    this.statusLabel,
    this.statusColor,
    super.key,
  });

  final String label;
  final String value;
  final String? unit;
  final String? statusLabel;
  final Color? statusColor;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final ops = context.operationalTheme;
    final tone = statusColor ?? ops.accent;

    return OperationalSurface(
      padding: const EdgeInsets.all(14),
      backgroundColor: ops.surfaceAlt,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SectionEyebrow(label),
          const SizedBox(height: 10),
          Wrap(
            crossAxisAlignment: WrapCrossAlignment.end,
            spacing: 6,
            children: [
              Text(
                value,
                style: theme.textTheme.headlineMedium?.copyWith(
                  fontWeight: FontWeight.w800,
                ),
              ),
              if (unit != null)
                Text(
                  unit!,
                  style: theme.textTheme.bodyMedium,
                ),
            ],
          ),
          if (statusLabel != null) ...[
            const SizedBox(height: 10),
            Text(
              statusLabel!.toUpperCase(),
              style: theme.textTheme.labelMedium?.copyWith(color: tone),
            ),
          ],
        ],
      ),
    );
  }
}

class ActionTile extends StatelessWidget {
  const ActionTile({
    required this.label,
    required this.icon,
    required this.onTap,
    this.highlight = false,
    this.caption,
    this.compact = false,
    super.key,
  });

  final String label;
  final IconData icon;
  final VoidCallback? onTap;
  final bool highlight;
  final String? caption;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final ops = context.operationalTheme;

    final background = highlight ? theme.colorScheme.primary : ops.surface;
    final foreground =
        highlight ? theme.colorScheme.onPrimary : theme.colorScheme.onSurface;

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(4),
        child: Ink(
          padding: EdgeInsets.symmetric(
            horizontal: compact ? 12 : 14,
            vertical: compact ? 14 : 16,
          ),
          decoration: BoxDecoration(
            color: background,
            borderRadius: BorderRadius.circular(4),
            border: Border.all(
              color: highlight ? background : ops.border,
            ),
          ),
          child: Row(
            children: [
              Icon(icon, color: foreground),
              SizedBox(width: compact ? 10 : 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      label,
                      maxLines: compact ? 1 : 2,
                      overflow: TextOverflow.ellipsis,
                      style: theme.textTheme.labelLarge?.copyWith(
                        color: foreground,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    if (caption != null) ...[
                      SizedBox(height: compact ? 2 : 4),
                      Text(
                        caption!,
                        maxLines: compact ? 1 : 2,
                        overflow: TextOverflow.ellipsis,
                        style: theme.textTheme.bodyMedium?.copyWith(
                          color: foreground.withValues(alpha: 0.8),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              Icon(Icons.chevron_right, color: foreground),
            ],
          ),
        ),
      ),
    );
  }
}

class OperationalProgressBar extends StatelessWidget {
  const OperationalProgressBar({
    required this.value,
    super.key,
  });

  final double value;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return ClipRRect(
      borderRadius: BorderRadius.circular(999),
      child: LinearProgressIndicator(
        minHeight: 7,
        value: value.clamp(0, 1),
        backgroundColor: ops.surfaceRaised,
      ),
    );
  }
}

class OperationalHintCard extends StatelessWidget {
  const OperationalHintCard({
    required this.message,
    this.icon = Icons.info_outline,
    this.color,
    super.key,
  });

  final String message;
  final IconData icon;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;
    final tone = color ?? ops.accent;
    final theme = Theme.of(context);
    final backgroundColor = theme.brightness == Brightness.dark
        ? tone.withValues(alpha: 0.18)
        : tone;
    final iconColor = theme.brightness == Brightness.dark ? tone : Colors.white;
    final textColor = theme.brightness == Brightness.dark
        ? theme.colorScheme.onSurface
        : Colors.white;

    return OperationalSurface(
      backgroundColor: backgroundColor,
      borderColor: theme.brightness == Brightness.dark
          ? tone.withValues(alpha: 0.4)
          : tone,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 18, color: iconColor),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              message,
              style: theme.textTheme.bodyMedium?.copyWith(
                color: textColor,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
