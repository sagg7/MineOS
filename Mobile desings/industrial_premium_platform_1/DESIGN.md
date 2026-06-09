---
name: Industrial Premium Platform
colors:
  surface: '#121416'
  surface-dim: '#121416'
  surface-bright: '#37393b'
  surface-container-lowest: '#0c0e10'
  surface-container-low: '#1a1c1e'
  surface-container: '#1e2022'
  surface-container-high: '#282a2c'
  surface-container-highest: '#333537'
  on-surface: '#e2e2e5'
  on-surface-variant: '#bbcabf'
  inverse-surface: '#e2e2e5'
  inverse-on-surface: '#2f3133'
  outline: '#86948a'
  outline-variant: '#3c4a42'
  surface-tint: '#4edea3'
  primary: '#4edea3'
  on-primary: '#003824'
  primary-container: '#10b981'
  on-primary-container: '#00422b'
  inverse-primary: '#006c49'
  secondary: '#c5c6cc'
  on-secondary: '#2e3035'
  secondary-container: '#47494e'
  on-secondary-container: '#b7b8be'
  tertiary: '#c4c6cf'
  on-tertiary: '#2d3037'
  tertiary-container: '#a0a2aa'
  on-tertiary-container: '#363940'
  error: '#ffb4ab'
  on-error: '#690005'
  error-container: '#93000a'
  on-error-container: '#ffdad6'
  primary-fixed: '#6ffbbe'
  primary-fixed-dim: '#4edea3'
  on-primary-fixed: '#002113'
  on-primary-fixed-variant: '#005236'
  secondary-fixed: '#e2e2e8'
  secondary-fixed-dim: '#c5c6cc'
  on-secondary-fixed: '#191c20'
  on-secondary-fixed-variant: '#45474c'
  tertiary-fixed: '#e0e2eb'
  tertiary-fixed-dim: '#c4c6cf'
  on-tertiary-fixed: '#181c22'
  on-tertiary-fixed-variant: '#44474e'
  background: '#121416'
  on-background: '#e2e2e5'
  surface-variant: '#333537'
typography:
  display-xl:
    fontFamily: Inter
    fontSize: 36px
    fontWeight: '600'
    lineHeight: '1.1'
    letterSpacing: -0.02em
  headline-lg:
    fontFamily: Inter
    fontSize: 24px
    fontWeight: '600'
    lineHeight: '1.2'
    letterSpacing: -0.015em
  headline-md:
    fontFamily: Inter
    fontSize: 18px
    fontWeight: '600'
    lineHeight: '1.4'
    letterSpacing: -0.01em
  body-lg:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: '1.5'
    letterSpacing: -0.005em
  body-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: '1.5'
    letterSpacing: '0'
  label-caps:
    fontFamily: Inter
    fontSize: 11px
    fontWeight: '700'
    lineHeight: '1'
    letterSpacing: 0.05em
  mono-data:
    fontFamily: monospace
    fontSize: 13px
    fontWeight: '500'
    lineHeight: '1'
    letterSpacing: '0'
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
  xl: 40px
  gutter: 16px
  margin-mobile: 16px
  margin-desktop: 32px
---

## Brand & Style

This design system is engineered for the high-stakes environment of global mining operations. The brand personality is **authoritative, resilient, and ultra-functional**. It avoids the "fragility" of consumer tech in favor of a **Corporate Elegant** aesthetic that mirrors the machinery it monitors: heavy-duty, precise, and dependable.

The visual style blends **Modern Corporate** structure with **Industrial Premium** details. It utilizes a high-density information architecture inspired by technical tools, ensuring that mission-critical data is always at the forefront. The interface communicates stability through a monochromatic foundation, punctuated by purposeful, high-visibility signals. Every element is designed to feel permanent and intentional, fostering a sense of "Mission-Critical" reliability for operators and executives alike.

## Colors

The palette is anchored in deep, "foundational" darks to reduce eye strain in control room environments and field tablets. **Charcoal (#121416)** serves as the primary canvas, while **Graphite (#1A1C1E)** provides structural containment for primary interface regions.

**Steel** and **Slate** are used exclusively for surfaces, borders, and nested containers, creating a sophisticated layered effect without relying on heavy shadows. **Emerald (#10B981)** is the sole brand accent, used sparingly for primary actions and "Active/Go" states. **Amber** and **Ruby** are reserved strictly for system health and safety warnings, ensuring these signals are never lost in a "noisy" UI. All text is rendered in **Off-white (#F0F2F5)** to maintain high contrast while avoiding the harshness of pure white.

## Typography

The system utilizes **Inter** for its neutral, systematic character and exceptional legibility at small sizes. The typographic hierarchy is driven by **tight tracking** and intentional weight distribution. 

Headlines use semi-bold weights with negative letter-spacing to feel "compact" and engineered. Body text prioritizes vertical rhythm to ensure long-form data logs remain readable. For technical data—such as GPS coordinates or ore grades—a monospace fallback is used to ensure numerical alignment. Labels use a distinctive uppercase style to differentiate metadata from actionable content.

## Layout & Spacing

This design system employs a **Fluid-Fixed Hybrid Grid**. The main navigation and sidebar structures are fixed to provide a stable "cockpit" feel, while the central data area uses a 12-column fluid grid with **16px gutters**.

A strict **4px baseline grid** governs all internal spacing. Density is a priority; padding is minimized in data-heavy views (Linear-style density) but expands significantly for interactive targets to accommodate gloved hands or field usage. Layouts should utilize "safe margins" of 32px on desktop to maintain a premium, centered focus for critical workflows.

## Elevation & Depth

Depth is conveyed through **Tonal Layering** and **Subtle Outlines** rather than traditional drop shadows. Surfaces are stacked according to their importance: 

1. **Canvas (Level 0):** Charcoal (#121416) - The base background.
2. **Surface (Level 1):** Graphite (#1A1C1E) - Primary cards and panels.
3. **Elevated (Level 2):** Steel (#2C2E33) - Hover states, tooltips, and active modals.

Each layer is separated by a **1px subtle border** (Slate #3D4047) with a low-opacity alpha. When shadows are used for modals, they must be "Ambient Shadows"—ultra-diffused, 15% opacity blacks with a 20px blur, making the element appear to float slightly above the industrial machinery of the UI without breaking the flat, rugged aesthetic.

## Shapes

The shape language is **Soft (0.25rem)**. This provides a subtle "machined" edge that feels more modern than sharp 0px corners, yet avoids the "bubbly" or "fragile" feel of consumer-grade apps. 

- **Small elements** (Checkboxes, Tags): 2px radius.
- **Standard elements** (Buttons, Inputs, Cards): 4px radius.
- **Large containers** (Modals, Sidebars): 8px radius.

Buttons and inputs maintain a rectangular structural presence, ensuring the UI feels architectural and grounded.

## Components

### Buttons & Inputs
Buttons feature high-contrast fills (Emerald for primary) or subtle Steel borders. In mobile views, all interactive components must meet a **48px minimum tap target height**, even if the visual element appears smaller. Input fields use a Graphite fill with a Slate border that brightens to Emerald on focus.

### Status Indicators
The "Mission-Critical" state is communicated via a persistent **Sync Status Bar**. Offline states utilize a "Dimmed" Slate treatment for data, with a clear Amber warning icon. Active syncing is shown via a non-distracting 2px Emerald pulse on the status indicator.

### Cards & Lists
Lists use Zebra-striping (Graphite/Charcoal) in high-density data tables to ensure horizontal tracking across many columns. Cards utilize "Inner Borders" rather than shadows to define boundaries.

### Critical Components
- **Telemetry Readouts:** High-contrast monospace digits for real-time sensor data.
- **Safety Overrides:** Large, Ruby-bordered buttons with double-confirmation patterns.
- **Connectivity Badges:** Small, high-density icons indicating satellite vs. local mesh connectivity.