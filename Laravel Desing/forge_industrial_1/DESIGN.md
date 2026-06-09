---
name: Forge Industrial
colors:
  surface: '#f8f9ff'
  surface-dim: '#d4dae7'
  surface-bright: '#f8f9ff'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#eef4ff'
  surface-container: '#e8eefb'
  surface-container-high: '#e2e8f5'
  surface-container-highest: '#dce3ef'
  on-surface: '#151c25'
  on-surface-variant: '#3c4a42'
  inverse-surface: '#2a313a'
  inverse-on-surface: '#eaf1fe'
  outline: '#6c7a71'
  outline-variant: '#bbcabf'
  surface-tint: '#006c49'
  primary: '#006c49'
  on-primary: '#ffffff'
  primary-container: '#10b981'
  on-primary-container: '#00422b'
  inverse-primary: '#4edea3'
  secondary: '#5d5e61'
  on-secondary: '#ffffff'
  secondary-container: '#e2e2e5'
  on-secondary-container: '#636467'
  tertiary: '#5d5e64'
  on-tertiary: '#ffffff'
  tertiary-container: '#a1a2a8'
  on-tertiary-container: '#37393e'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#6ffbbe'
  primary-fixed-dim: '#4edea3'
  on-primary-fixed: '#002113'
  on-primary-fixed-variant: '#005236'
  secondary-fixed: '#e2e2e5'
  secondary-fixed-dim: '#c6c6c9'
  on-secondary-fixed: '#1a1c1e'
  on-secondary-fixed-variant: '#454749'
  tertiary-fixed: '#e2e2e8'
  tertiary-fixed-dim: '#c5c6cc'
  on-tertiary-fixed: '#191c20'
  on-tertiary-fixed-variant: '#45474c'
  background: '#f8f9ff'
  on-background: '#151c25'
  surface-variant: '#dce3ef'
typography:
  display-lg:
    fontFamily: Inter
    fontSize: 32px
    fontWeight: '600'
    lineHeight: '1.2'
    letterSpacing: -0.02em
  display-md:
    fontFamily: Inter
    fontSize: 24px
    fontWeight: '600'
    lineHeight: '1.3'
    letterSpacing: -0.01em
  headline:
    fontFamily: Inter
    fontSize: 18px
    fontWeight: '600'
    lineHeight: '1.4'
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
  label-md:
    fontFamily: Inter
    fontSize: 13px
    fontWeight: '500'
    lineHeight: '1.2'
    letterSpacing: 0.01em
  label-sm:
    fontFamily: Inter
    fontSize: 11px
    fontWeight: '600'
    lineHeight: '1.1'
    letterSpacing: 0.05em
rounded:
  sm: 0.125rem
  DEFAULT: 0.25rem
  md: 0.375rem
  lg: 0.5rem
  xl: 0.75rem
  full: 9999px
spacing:
  unit: 4px
  base: 8px
  container-margin: 24px
  gutter: 16px
  panel-padding: 20px
  stack-sm: 4px
  stack-md: 12px
  stack-lg: 24px
---

## Brand & Style

The visual identity of this design system is built upon the concept of "Machined Precision." It targets high-stakes industrial and enterprise environments where clarity is a safety requirement and aesthetic polish is a marker of reliability. 

The style is **Corporate Elegant Modern**, a synthesis of high-density data utility and premium finish. It avoids the playfulness of consumer apps in favor of a "Mission-Critical" aesthetic. This is achieved through a combination of **Minimalism** and **Tonal Layering**, utilizing hairline borders and a restricted palette to create a UI that feels like a high-end physical control console. The emotional response is one of absolute confidence, stability, and professional-grade performance.

## Colors

The palette is engineered for maximum legibility in complex environments. The foundations—**Graphite** and **Charcoal**—provide deep anchoring for navigation and structural elements, while **Off-white** and **Steel** create clean, expansive workspaces that reduce visual fatigue.

**Emerald** is the sole brand accent, reserved strictly for primary actions and successful system states, ensuring it retains high signal value. **Amber/Copper** and **Restrained Red** function as high-visibility alerts. The color application follows a "low-vibrancy" rule: saturation is used only where the user must take action or acknowledge a status change.

## Typography

This design system utilizes **Inter** for its neutral, functional character and excellent legibility at small sizes. The typographic scale is optimized for information density. 

Hierarchy is established through weight and tracking rather than drastic size shifts. Labels (used in data tables and status indicators) employ a slightly tighter, more technical feel with increased letter spacing on uppercase variants. For data-heavy views, use `label-md` to ensure that labels do not compete with the actual data values.

## Layout & Spacing

The layout follows a **Fixed-Fluid Hybrid** model. The sidebar remains at a fixed width (240px or 280px) to provide a constant "anchor," while the main content area fluidly expands to accommodate dense data tables.

A strict **4px/8px grid system** is used to maintain industrial alignment. High-density views should prioritize narrow gutters (16px) to maximize horizontal data space. Large-scale panels use 24px margins to denote clear separation between functional modules. Whitespace is used as a structural tool to group related data without the need for heavy physical dividers.

## Elevation & Depth

This design system avoids traditional drop shadows to prevent visual "fuzziness" in high-density views. Depth is communicated through **Tonal Layers** and **Low-Contrast Outlines**.

- **Level 0 (Base):** The `Off-white` foundation.
- **Level 1 (Subtle Panels):** White backgrounds with 1px `Steel` borders. This is the default for content sections.
- **Level 2 (In-app Overlays):** Used for menus or modals. These utilize a very subtle 8% opacity Charcoal shadow with a large blur (12px-24px) to suggest a soft lift without creating a hard edge.
- **Interactions:** Hover states are signaled by tonal shifts (e.g., a background moving from `Steel` to a slightly darker tint) rather than an increase in shadow depth.

## Shapes

The shape language is **Soft (Level 1)**, utilizing a 4px corner radius for most components. This subtle rounding softens the industrial "coldness" just enough to feel modern and premium, while maintaining the structural rigidity of a professional tool. 

- **Standard Elements:** 4px (Buttons, Inputs, Panels).
- **Status Badges:** 2px (to maintain a sharp, technical look).
- **Interactive Icons:** 6px (to create a clearer tap/click target visual).

## Components

### Buttons & Actions
Primary buttons use a solid `Emerald` fill with white text. Secondary buttons use a white background with a 1px `Steel` border and `Graphite` text. Subtle ghost buttons are reserved for utility actions within tables or sidebars.

### Sidebars & Navigation
The primary sidebar uses a `Graphite` background with `Slate` text for inactive items. Active items are highlighted with a vertical 2px `Emerald` indicator on the left edge and a subtle `Charcoal` background shift.

### High-Density Tables
Tables are the heart of the system. Rows use a 1px border-bottom in `Steel`. Header cells use `label-sm` (uppercase) in `Slate`. Cell padding is tight (8px vertical) to maximize data visibility. Zebra-striping is avoided; instead, use hover-row highlights in a faint 2% `Graphite` tint.

### Panels & Sync Indicators
Cards are replaced by "Subtle Panels"—border-only containers with no shadows. Sync indicators are represented by a small, pulsating 8px `Emerald` dot (for active) or a static `Slate` dot (for idle), always accompanied by `label-sm` text.

### Status Badges
Badges are non-pill-shaped (4px radius) with a low-opacity background tint and high-contrast text of the same hue (e.g., Warning uses a light amber background with dark copper text). This ensures accessibility without the "heaviness" of solid color blocks.