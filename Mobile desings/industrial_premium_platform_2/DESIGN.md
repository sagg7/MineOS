---
name: Industrial Premium Platform
colors:
  surface: '#f4fbf4'
  surface-dim: '#d4dcd5'
  surface-bright: '#f4fbf4'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#eef6ee'
  surface-container: '#e8f0e9'
  surface-container-high: '#e3eae3'
  surface-container-highest: '#dde4dd'
  on-surface: '#161d19'
  on-surface-variant: '#3c4a42'
  inverse-surface: '#2b322d'
  inverse-on-surface: '#ebf3eb'
  outline: '#6c7a71'
  outline-variant: '#bbcabf'
  surface-tint: '#006c49'
  primary: '#006c49'
  on-primary: '#ffffff'
  primary-container: '#10b981'
  on-primary-container: '#00422b'
  inverse-primary: '#4edea3'
  secondary: '#545f73'
  on-secondary: '#ffffff'
  secondary-container: '#d5e0f8'
  on-secondary-container: '#586377'
  tertiary: '#a43a3a'
  on-tertiary: '#ffffff'
  tertiary-container: '#fc7c78'
  on-tertiary-container: '#711419'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#6ffbbe'
  primary-fixed-dim: '#4edea3'
  on-primary-fixed: '#002113'
  on-primary-fixed-variant: '#005236'
  secondary-fixed: '#d8e3fb'
  secondary-fixed-dim: '#bcc7de'
  on-secondary-fixed: '#111c2d'
  on-secondary-fixed-variant: '#3c475a'
  tertiary-fixed: '#ffdad7'
  tertiary-fixed-dim: '#ffb3af'
  on-tertiary-fixed: '#410005'
  on-tertiary-fixed-variant: '#842225'
  background: '#f4fbf4'
  on-background: '#161d19'
  surface-variant: '#dde4dd'
typography:
  display:
    fontFamily: Inter
    fontSize: 36px
    fontWeight: '700'
    lineHeight: '1.2'
    letterSpacing: -0.02em
  h1:
    fontFamily: Inter
    fontSize: 24px
    fontWeight: '600'
    lineHeight: '1.3'
  h2:
    fontFamily: Inter
    fontSize: 20px
    fontWeight: '600'
    lineHeight: '1.3'
  h3:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '600'
    lineHeight: '1.4'
  body-lg:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: '1.5'
  body-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: '1.5'
  body-sm:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '400'
    lineHeight: '1.4'
  label-caps:
    fontFamily: Inter
    fontSize: 11px
    fontWeight: '600'
    lineHeight: '1'
    letterSpacing: 0.05em
  mono-data:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '500'
    lineHeight: '1'
rounded:
  sm: 0.125rem
  DEFAULT: 0.25rem
  md: 0.375rem
  lg: 0.5rem
  xl: 0.75rem
  full: 9999px
spacing:
  base: 4px
  xs: 4px
  sm: 8px
  md: 16px
  lg: 24px
  xl: 32px
  gutter: 16px
  margin: 24px
---

## Brand & Style

This design system is engineered for mission-critical industrial environments where clarity, speed of cognition, and operational reliability are paramount. The aesthetic is "Technical Minimalism"—a style that prioritizes functional density and high-visibility data over decorative elements. 

The brand personality is serious, authoritative, and precise. It evokes the feeling of high-end machinery and professional-grade instrumentation. By leveraging a high-contrast light mode, the design system ensures readability in brightly lit control rooms and mobile field units. The interface avoids unnecessary flourishes, using strict alignment and consistent geometry to convey a sense of structural integrity.

## Colors

The palette is anchored by a sophisticated slate-gray foundation that provides a calm, neutral backdrop for complex data visualizations. **#F8FAFC** serves as the primary canvas for content areas, while **#F1F5F9** is utilized for background layers and structural grouping to create subtle depth without relying on shadows.

The primary action color is an energetic **Emerald (#10B981)**, chosen for its association with "system-go" status and high legibility against light backgrounds. Primary text is rendered in **Deep Charcoal (#1E293B)** to maximize contrast and reduce eye strain during long-duration monitoring. Use slate tints for borders and secondary text to maintain a monochromatic hierarchy that allows the Emerald accent to command immediate attention for interactive elements.

## Typography

The design system utilizes **Inter** exclusively to leverage its exceptional legibility and neutral, utilitarian character. The type scale is compact, designed to handle high-density information displays without sacrificing hierarchy.

Headlines use tighter tracking and heavier weights to anchor sections of the interface. For data-heavy tables and telemetry readouts, enable tabular numbers (`tnum`) to ensure numerical columns align perfectly. Use the `label-caps` style for non-interactive metadata and table headers to provide a clear visual distinction from actionable body text.

## Layout & Spacing

The design system employs a strict **4px baseline grid** to ensure mathematical precision in all component alignments. The layout follows a 12-column fluid grid system with a fixed 16px gutter, allowing the interface to scale from desktop monitoring stations to ruggedized tablets.

Margins and padding are kept tight (8px to 16px) to maximize the "above-the-fold" data visibility. Elements should be grouped into logical modules using the `md` (16px) spacing unit, while internal component elements should utilize `xs` or `sm` (4px/8px) to maintain a cohesive, technical feel.

## Elevation & Depth

To maintain a high-visibility, "flat-industrial" look, the design system avoids heavy, ambient shadows. Instead, it uses **Tonal Layering** and **Structural Outlines** to communicate hierarchy.

- **Level 0 (Background):** #F1F5F9 — The primary canvas.
- **Level 1 (Cards/Modules):** #F8FAFC with a 1px solid border (#CBD5E1).
- **Level 2 (Active Elements):** White (#FFFFFF) with a slightly darker border or a very subtle 2px blur shadow to indicate focus or "lift."
- **Level 3 (Overlays/Modals):** White with a sharp, 4px spread shadow at 10% opacity for clear separation from the background.

Use thin, high-contrast borders rather than shadows to define interactive zones, reinforcing the precise, blueprint-like aesthetic.

## Shapes

The shape language is defined by **mathematical rigidity**. All standard components (buttons, inputs, cards) use a **4px corner radius**. This slight rounding prevents the UI from feeling aggressive while maintaining the sharp, technical look of industrial hardware.

Status indicators and badges should remain rectangular or use the same 4px radius; avoid fully circular "pill" shapes unless used for specific hardware-mimicking toggles. This consistency in rounding ensures that the interface feels like a single, integrated tool.

## Components

### Buttons
- **Primary:** Solid Emerald (#10B981) background, White text. No gradients.
- **Secondary:** Solid Deep Charcoal (#1E293B) background, White text.
- **Outline:** 1px border (#CBD5E1) with Charcoal text.
- **States:** Hover states should involve a 10% darken or lighten shift; avoid opacity changes to keep contrast high.

### Input Fields
- **Default:** White background, 1px border (#CBD5E1), 4px radius.
- **Focus:** 1px Emerald (#10B981) border with a subtle 2px Emerald outer glow.
- **Labels:** Always placed above the field in `body-sm` weight 600 for instant recognition.

### Cards & Modules
- Use a white background (#FFFFFF) against the light slate background (#F1F5F9).
- Headers within cards should have a subtle bottom border (#F1F5F9) to separate controls from content.

### Data Tables
- Row height: 40px (Standard) or 32px (Compact).
- Zebra striping: Use #F8FAFC for alternating rows.
- Header: Deep Charcoal text, 1px solid bottom border, uppercase labels.

### Status Indicators
- Use the primary Emerald for "Normal/Running."
- Use Amber (#F59E0B) for "Warning."
- Use Rose (#E11D48) for "Critical/Stop."
- Indicators should be small squares or 4px rounded rectangles to match the shape language.