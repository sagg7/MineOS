---
name: Forge Industrial
colors:
  surface: '#131313'
  surface-dim: '#131313'
  surface-bright: '#393939'
  surface-container-lowest: '#0e0e0e'
  surface-container-low: '#1c1b1b'
  surface-container: '#201f1f'
  surface-container-high: '#2a2a2a'
  surface-container-highest: '#353534'
  on-surface: '#e5e2e1'
  on-surface-variant: '#bbcabf'
  inverse-surface: '#e5e2e1'
  inverse-on-surface: '#313030'
  outline: '#86948a'
  outline-variant: '#3c4a42'
  surface-tint: '#4edea3'
  primary: '#4edea3'
  on-primary: '#003824'
  primary-container: '#10b981'
  on-primary-container: '#00422b'
  inverse-primary: '#006c49'
  secondary: '#ffb95f'
  on-secondary: '#472a00'
  secondary-container: '#ee9800'
  on-secondary-container: '#5b3800'
  tertiary: '#ffb4ac'
  on-tertiary: '#690007'
  tertiary-container: '#ff7a6f'
  on-tertiary-container: '#790009'
  error: '#ffb4ab'
  on-error: '#690005'
  error-container: '#93000a'
  on-error-container: '#ffdad6'
  primary-fixed: '#6ffbbe'
  primary-fixed-dim: '#4edea3'
  on-primary-fixed: '#002113'
  on-primary-fixed-variant: '#005236'
  secondary-fixed: '#ffddb8'
  secondary-fixed-dim: '#ffb95f'
  on-secondary-fixed: '#2a1700'
  on-secondary-fixed-variant: '#653e00'
  tertiary-fixed: '#ffdad6'
  tertiary-fixed-dim: '#ffb4ac'
  on-tertiary-fixed: '#410002'
  on-tertiary-fixed-variant: '#8e1214'
  background: '#131313'
  on-background: '#e5e2e1'
  surface-variant: '#353534'
typography:
  display:
    fontFamily: Space Grotesk
    fontSize: 48px
    fontWeight: '700'
    lineHeight: '1.1'
    letterSpacing: -0.02em
  headline-lg:
    fontFamily: Space Grotesk
    fontSize: 32px
    fontWeight: '600'
    lineHeight: '1.2'
  headline-md:
    fontFamily: Space Grotesk
    fontSize: 24px
    fontWeight: '600'
    lineHeight: '1.2'
  body-lg:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: '1.6'
  body-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: '1.5'
  label-caps:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '600'
    lineHeight: '1'
    letterSpacing: 0.05em
  mono-data:
    fontFamily: monospace
    fontSize: 13px
    fontWeight: '500'
    lineHeight: '1.4'
rounded:
  sm: 0.125rem
  DEFAULT: 0.25rem
  md: 0.375rem
  lg: 0.5rem
  xl: 0.75rem
  full: 9999px
spacing:
  unit: 4px
  xs: 4px
  sm: 8px
  md: 16px
  lg: 24px
  xl: 48px
  gutter: 16px
  margin: 24px
---

## Brand & Style

This design system is built for mission-critical environments where precision and operational uptime are paramount. The aesthetic is **Linear-inspired and Industrial**, prioritizing high data density without sacrificing clarity. It evokes a sense of "command and control" through a utilitarian lens.

The visual language balances the cold efficiency of heavy machinery with the sophisticated feedback of modern aerospace interfaces. By utilizing a deep, monochromatic foundation punctuated by vibrant, functional accents, the UI reduces cognitive load and eye strain during long-duration monitoring. Every element feels intentional, structural, and engineered for reliability.

## Colors

The palette is anchored in a "True Dark" philosophy. The base layers utilize **Graphite (#121212)** for the canvas and **Charcoal (#181818)** for raised surfaces, ensuring sufficient depth without relying on heavy shadows. 

- **Primary (Emerald):** Reserved for "Healthy" states, active connections, and successful deployments. It is the heartbeat of the system.
- **Warning (Amber):** Used for non-blocking issues or maintenance requirements.
- **Critical (Deep Red):** A restrained, high-saturation red used sparingly for system failures or data loss risks.
- **Typography:** Headlines use an off-white for maximum legibility, while secondary metadata uses a silver/muted grey to establish a clear information hierarchy.

## Typography

The typographic system utilizes a dual-font approach to balance technical character with readability. 

**Space Grotesk** is used for headlines and telemetry readouts to provide a futuristic, geometric edge that feels engineered. **Inter** is the workhorse font for all body copy, inputs, and labels, chosen for its exceptional legibility in dark mode and high-density layouts.

For technical data points (latencies, serial numbers, coordinates), use a monospaced font to ensure character alignment and rapid scanning. Uppercase labels are used for section headers to reinforce the industrial "stenciled" feel.

## Layout & Spacing

This design system employs a **12-column fluid grid** with a tight 8px baseline rhythm. High density is encouraged to allow operators to see a maximum amount of data at once without scrolling.

- **Gutters:** Standard 16px gutters keep information distinct but compact.
- **Padding:** Internal card padding should remain consistent at 16px or 20px to prevent visual clutter.
- **Alignment:** All elements must snap to the 4px grid unit. Precision in alignment is a core visual indicator of system quality in this industrial context.

## Elevation & Depth

Elevation is conveyed through **Tonal Layering** and **Crisp Outlines** rather than traditional shadows. This maintains a "flat" industrial feel while clearly defining the interface's Z-axis.

- **Level 0 (Canvas):** Graphite (#121212) - The furthest background layer.
- **Level 1 (Cards/Panels):** Charcoal (#181818) - The primary container color.
- **Borders:** Every container uses a 1px border. Use `border_subtle` for standard containers and `border_contrast` for hovered or focused elements.
- **Interactions:** When an element is active or elevated, use a subtle 10% opacity white inner-stroke or a 1px solid Primary (Emerald) border to indicate focus. Shadows, if used, should be extremely sharp (0-2px blur) and low opacity.

## Shapes

The shape language is strictly **"Soft-Geometric."** 

A radius of 4px (`rounded-sm`) is the standard for buttons, input fields, and cards. This slight rounding prevents the UI from feeling overly aggressive or "brutalist," yet remains sharp enough to feel like machined metal or glass. Large components like main dashboard containers may use an 8px radius, but never exceed this to maintain the industrial rigor.

## Components

- **Buttons:** Primary buttons are solid Emerald with high-contrast dark text. Secondary buttons are ghost-style with a silver border and text. All buttons use a 1px border and 4px corner radius.
- **Inputs:** Darker than the surface color (#0F0F0F) with a subtle 1px border. Focus state is indicated by a solid Emerald border and a 2px outer glow of the same color.
- **Status Chips:** Use a "pill" shape but with the system-standard 4px radius. They feature a 10% opacity background of the state color (Emerald, Amber, Red) and a high-saturation text/icon label.
- **Data Tables:** High-density, zebra-striped with alternating Charcoal and Graphite rows. Borders are horizontal only to emphasize horizontal scanning of telemetry.
- **KPI Cards:** Feature a large Space Grotesk value with a secondary label in uppercase Inter. A 2px vertical "accent bar" on the left edge of the card indicates the current health status (Emerald/Amber/Red).
- **Navigation:** Vertical sidebar using a "dim-to-bright" interaction model. Icons are monochromatic until hovered, where they transition to Emerald.