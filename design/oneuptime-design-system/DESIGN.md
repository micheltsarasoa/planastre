---
name: "OneUptime"
description: "Monochrome Tailwind-gray marketing system on a white canvas, set in Geist, with a single green brand dot and colour-coded product tiles. Extracted from https://oneuptime.com (5 pages) with dembrandt 0.39.2 on 2026-10-16, then curated by hand."
colors:
  brand: "#7ED957"
  brand-ink: "#121212"
  primary: "#111827"
  primary-deep: "#030712"
  primary-soft: "#1F2937"
  on-primary: "#FFFFFF"
  surface: "#FFFFFF"
  surface-subtle: "#F9FAFB"
  surface-muted: "#F3F4F6"
  surface-inverse: "#111827"
  ink: "#111827"
  ink-secondary: "#374151"
  body: "#4B5563"
  muted: "#6B7280"
  muted-subtle: "#9CA3AF"
  on-dark-muted: "#D1D5DB"
  hairline: "#E5E7EB"
  hairline-soft: "#F3F4F6"
  hairline-strong: "#D1D5DB"
  focus-ring: "#3B82F6"
  success: "#059669"
  success-bright: "#10B981"
  danger: "#E11D48"
  danger-bright: "#F43F5E"
  warning: "#D97706"
  warning-bright: "#F59E0B"
  info: "#2563EB"
  accent-indigo: "#4F46E5"
  accent-violet: "#9333EA"
typography:
  hero-display:
    fontFamily: "Geist"
    fontSize: "72px"
    fontWeight: 600
    lineHeight: 1
    letterSpacing: "-2.52px"
  display:
    fontFamily: "Geist"
    fontSize: "60px"
    fontWeight: 600
    lineHeight: 1.1
    letterSpacing: "-1.5px"
  display-alt:
    fontFamily: "Geist"
    fontSize: "56px"
    fontWeight: 500
    lineHeight: 1.15
    letterSpacing: "-1.4px"
  heading-xl:
    fontFamily: "Geist"
    fontSize: "48px"
    fontWeight: 600
    lineHeight: 1
    letterSpacing: "-1.2px"
  heading-lg:
    fontFamily: "Geist"
    fontSize: "36px"
    fontWeight: 600
    lineHeight: 1.11
    letterSpacing: "-0.9px"
  heading-md:
    fontFamily: "Geist"
    fontSize: "30px"
    fontWeight: 600
    lineHeight: 1.2
  heading-sm:
    fontFamily: "Geist"
    fontSize: "24px"
    fontWeight: 600
    lineHeight: 1.33
    letterSpacing: "-0.6px"
  title-lg:
    fontFamily: "Geist"
    fontSize: "20px"
    fontWeight: 600
    lineHeight: 1.38
  title:
    fontFamily: "Geist"
    fontSize: "18px"
    fontWeight: 600
    lineHeight: 1.56
  title-sm:
    fontFamily: "Geist"
    fontSize: "16px"
    fontWeight: 600
    lineHeight: 1.5
  body-lg:
    fontFamily: "Geist"
    fontSize: "20px"
    fontWeight: 400
    lineHeight: 1.4
  body-md:
    fontFamily: "Geist"
    fontSize: "18px"
    fontWeight: 400
    lineHeight: 1.78
    letterSpacing: "-0.18px"
  body:
    fontFamily: "Geist"
    fontSize: "16px"
    fontWeight: 400
    lineHeight: 1.5
  ui:
    fontFamily: "Geist"
    fontSize: "16px"
    fontWeight: 500
    lineHeight: 1.5
  body-sm:
    fontFamily: "Geist"
    fontSize: "14px"
    fontWeight: 400
    lineHeight: 1.63
  button:
    fontFamily: "Geist"
    fontSize: "14px"
    fontWeight: 500
    lineHeight: 1.43
  label:
    fontFamily: "Geist"
    fontSize: "14px"
    fontWeight: 600
    lineHeight: 1.43
  caption:
    fontFamily: "Geist"
    fontSize: "12px"
    fontWeight: 400
    lineHeight: 1.33
  caption-strong:
    fontFamily: "Geist"
    fontSize: "12px"
    fontWeight: 500
    lineHeight: 1.33
  eyebrow:
    fontFamily: "Geist"
    fontSize: "12px"
    fontWeight: 600
    lineHeight: 1.33
    letterSpacing: "0.6px"
    textTransform: "uppercase"
  eyebrow-sm:
    fontFamily: "Geist"
    fontSize: "11px"
    fontWeight: 600
    lineHeight: 1.5
    letterSpacing: "1.76px"
    textTransform: "uppercase"
  micro:
    fontFamily: "Geist"
    fontSize: "10px"
    fontWeight: 600
    lineHeight: 1.5
    letterSpacing: "1px"
    textTransform: "uppercase"
  code:
    fontFamily: "ui-monospace"
    fontSize: "14px"
    fontWeight: 400
    lineHeight: 1.43
  code-sm:
    fontFamily: "ui-monospace"
    fontSize: "12px"
    fontWeight: 500
    lineHeight: 1.33
rounded:
  xs: "4px"
  sm: "6px"
  md: "8px"
  lg: "12px"
  xl: "16px"
  2xl: "24px"
  full: "9999px"
spacing:
  base: "4px"
  "0.5": "2px"
  "1": "4px"
  "1.5": "6px"
  "2": "8px"
  "2.5": "10px"
  "3": "12px"
  "4": "16px"
  "5": "20px"
  "6": "24px"
  "8": "32px"
  "10": "40px"
  "12": "48px"
  "16": "64px"
  "24": "96px"
  "32": "128px"
  "40": "160px"
components:
  button-primary:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.on-primary}"
    typography: "{typography.ui}"
    rounded: "{rounded.sm}"
    padding: "8px 16px"
  button-primary-lg:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.on-primary}"
    typography: "{typography.button}"
    rounded: "{rounded.md}"
    padding: "10px 24px"
  button-secondary:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink-secondary}"
    typography: "{typography.button}"
    rounded: "{rounded.md}"
    padding: "10px 24px"
  button-hero-light:
    backgroundColor: "{colors.surface}"
    textColor: "#0F172A"
    rounded: "{rounded.lg}"
    padding: "16px 32px"
  button-glass:
    backgroundColor: "rgba(255, 255, 255, 0.08)"
    textColor: "{colors.on-primary}"
    rounded: "{rounded.full}"
    padding: "14px 28px"
  chip:
    backgroundColor: "{colors.surface-subtle}"
    textColor: "{colors.body}"
    typography: "{typography.caption-strong}"
    rounded: "{rounded.sm}"
    padding: "6px 12px"
  pill-tag:
    backgroundColor: "{colors.surface-subtle}"
    textColor: "{colors.body}"
    typography: "{typography.body-sm}"
    rounded: "{rounded.full}"
    padding: "6px 16px"
---

# OneUptime Design System

> Source: https://oneuptime.com, crawled pages `/`, `/pricing`, `/about`, `/solutions/devops`, `/solutions/sre` at 1920×1080, light scheme.
> Extractor: dembrandt 0.39.2, then curated by hand. Raw evidence is in [`raw/`](raw/) and the screenshot in [`screenshots/`](screenshots/).
> Coverage score reported by dembrandt: **65**. Stack detected: **Tailwind CSS 3.4.5** and **Heroicons 2**.
> Cross-page consistency per family (dembrandt `coverage.byFamily`, the mean share of the 5 pages on which each token appears): Colors 63%, Typography 50%, Spacing 87%, Shapes 85%, Borders 48%, Shadows 54%.
> dembrandt 0.39.2's `--dark-mode` and `--mobile` flags had no effect: both runs reported a 1920px viewport and the light scheme. Dark scheme, the 390px mobile view, and the header, footer, card and container measurements were therefore checked separately with Playwright. Results are in [`raw/playwright-probe.json`](raw/playwright-probe.json).

## Overview

OneUptime's marketing site is a **white canvas with near-black ink and almost no brand colour**. The entire neutral system is the stock Tailwind gray ladder (`#111827` → `#F9FAFB`). The only true brand mark is the **green dot `#7ED957`** in the logo. Colour shows up elsewhere only as *category coding*: each product (Monitoring, Status Page, Incidents, Logs, Traces…) gets a pastel icon tile with a matching 1px ring in its own hue (blue, emerald, rose, amber, violet, indigo, teal, sky, orange).

Hierarchy comes from four things:
1. **Weight and size in a single family.** Geist is used everywhere, and headings are tightened with negative tracking (−2.52px at 72px down to −0.6px at 24px).
2. **A five-step gray text ladder.** `#111827`, `#374151`, `#4B5563`, `#6B7280` and `#9CA3AF`.
3. **Hairlines and rings instead of heavy shadows.** `#E5E7EB` borders and Tailwind `ring-1` box-shadows.
4. **Occasional inverse sections.** `#111827` and `#030712` panels with white-alpha hairlines and glass buttons.

### Key Characteristics
- Monochrome: the primary CTA is `#111827` with white text. There is no coloured primary button.
- Brand green `#7ED957` appears only in the logo dot. Don't spread it across the UI.
- One family, Geist (Google Fonts, variable 400–800), plus `ui-monospace` for code and terminal snippets.
- 8px is the default radius, cards go to 12–16px, and pills and badges use `9999px`.
- The spacing rhythm centres on 20px and 12px, which are by far the most frequent values.
- Uppercase micro-labels (eyebrows) carry wide tracking (0.6px to 1.76px).
- Motion is short and standard: 150ms `cubic-bezier(0.4, 0, 0.2, 1)` on colour and background.

## Colors

The palette is Tailwind's default palette. Token names below are roles, and the Tailwind names are in brackets.

### Brand & Accent
| Token | Hex | Role | Evidence |
|---|---|---|---|
| `brand` | `#7ED957` | Logo dot, the only brand hue | logo SVG, 5/5 pages |
| `brand-ink` | `#121212` | Logo wordmark fill | logo SVG |
| `primary` | `#111827` | Primary CTA fill, headings ink [gray-900] | 557 uses, 5/5 pages |
| `primary-deep` | `#030712` | Deepest CTA and dark panels [gray-950] | "Get started free" |
| `primary-soft` | `#1F2937` | Pricing-card CTA fill and border [gray-800] | "Get Started" |
| `accent-indigo` | `#4F46E5` | Section accents, gradient end [indigo-600] | 3 pages |
| `accent-violet` | `#9333EA` | Section accents, gradient end [purple-600] | 3 pages |
| `info` | `#2563EB` | Inline accent, links [blue-600] | 1 page |

### Status / Category Hues
These colour the product category tiles and status indicators (up, down, degraded). Each hue comes as a **set**: a 50-level fill, a 200-level 1px ring, and a 600–700-level ink.

| Hue | Fill | Ring | Ink / Strong |
|---|---|---|---|
| Emerald (success, up) | `#ECFDF5` | `#A7F3D0` | `#059669`, `#047857`, `#10B981` |
| Rose (danger, incident) | `#FFF1F2` | `#FECDD3` | `#E11D48`, `#F43F5E` |
| Amber (warning, logs) | `#FFFBEB` | `#FED7AA`. This is the orange-200 ring that was observed. No amber-200 ring was captured, so the pairing is inferred. | `#D97706`, `#B45309`, `#F59E0B` |
| Blue (monitoring) | `#EFF6FF` | `#BFDBFE` | `#1D4ED8`, `#2563EB` |
| Indigo (observability) | — | `#C7D2FE` | `#4F46E5` |
| Violet (AI, metrics) | `#FAF5FF` | `#DDD6FE` | `#9333EA`, `#8B5CF6` |
| Teal / Sky | — | `#99F6E4`, `#BAE6FD` | — |
| Red | — | `#FECACA` | — |

`#34D399` (emerald-400, 194 uses) is concentrated on a single one of the 5 pages, as are `#059669`, `#D1FAE5`, `#D97706` and `#2563EB` (dembrandt outliers, coverage 0.2). Treat these as local accents, not as brand.

### Interactive States
All of these were **observed** hover deltas, not computed ones:
| Element | Default → Hover |
|---|---|
| Top-nav trigger ("Products", "Enterprise") | text `#6B7280` → `#111827` |
| Mega-menu item (light) | background `transparent` → `#F9FAFB` |
| Mega-menu item (dark panel) | background `rgba(255,255,255,0.05)` → `rgba(255,255,255,0.1)` |
| Link on dark ("Contact Sales") | text `#FFFFFF` → `#D1D5DB` |
| Generic link | text → `rgb(63 63 70)` [zinc-700]. This was resolved from `rgb(63 63 70 / var(--tw-text-opacity))`. |
| Focus ring | `--tw-ring-color: rgb(59 130 246 / 0.5)`, i.e. `#3B82F6` at 50% |

### Surface
| Token | Hex | Use |
|---|---|---|
| `surface` | `#FFFFFF` | Page canvas, cards, modal |
| `surface-subtle` | `#F9FAFB` | Chips, hover rows, muted bands [gray-50] |
| `surface-muted` | `#F3F4F6` | Kbd keys, dividers, tinted panels [gray-100] |
| `surface-inverse` | `#111827` | Dark feature panels, footer CTA |
| `surface-inverse-deep` | `#030712` | Deepest dark sections |
| Glass (on dark) | `rgba(255,255,255,0.08)` | Ghost button on dark |
| Glass (light) | `rgba(255,255,255,0.7)` | Floating "Open source" pill |

### Text
| Token | Hex | Contrast on white | Use |
|---|---|---|---|
| `ink` | `#111827` | 17.74:1 AAA | Headings, primary labels |
| `ink-secondary` | `#374151` | 10.31:1 AAA | Secondary button text, strong body |
| `body` | `#4B5563` | 7.56:1 AAA | Default paragraph text (632 text paints) |
| `muted` | `#6B7280` | 4.83:1 AA | Nav links, descriptions, metadata |
| `muted-subtle` | `#9CA3AF` | **2.54:1 fail** | Tiny captions and timestamps. Avoid it for anything readable. |
| `on-primary` | `#FFFFFF` | 17.74:1 on `#111827` | Text on dark CTAs |
| `on-dark-muted` | `#D1D5DB` | 12.04:1 on `#111827` | Secondary text on dark |

### Hairlines & Borders
| Token | Value | Use |
|---|---|---|
| `hairline` | `1px solid #E5E7EB` | Default border, table rows (`border-top`, 475 uses) |
| `hairline-soft` | `1px solid #F3F4F6` | Link cards, inner dividers |
| `hairline-strong` | `1px solid #D1D5DB` | Chips, enterprise cards |
| `hairline-faded` | `1px solid rgba(229,231,235,0.6)` | Footer and section separators |
| `hairline-ink` | `1px solid rgba(17,24,39,0.1)` | Pricing tables (`dl`) |
| On dark | `rgba(255,255,255,0.06)`, `rgba(255,255,255,0.1)`, `rgba(51,65,85,0.5)` | Borders inside dark panels |

### Gradients
| Gradient | Use |
|---|---|
| `linear-gradient(to right bottom, #3B82F6, #4F46E5)` | Blue→indigo icon tiles and badges |
| `linear-gradient(to right bottom, #8B5CF6, #9333EA)` | Violet AI tiles |
| `linear-gradient(rgba(249,250,251,0.5), #FFFFFF)` | Soft section fade |
| `linear-gradient(to right, rgba(0,0,0,0), rgba(255,255,255,0.7), rgba(0,0,0,0))` | Shimmer and highlight line |
| Grid pattern: `linear-gradient(to right, rgb(240,240,240) 1px, transparent 1px)` plus the vertical counterpart | Background graph-paper grid. A blue variant uses `rgba(59,130,246,0.3)`. |

### Dark Mode
**There is no dark theme.** This was verified with Playwright using `colorScheme: 'dark'`:
- `matchMedia('(prefers-color-scheme: dark)')` matched, but the page rendered identically (hero H1 stays `rgb(3, 7, 18)` on white; see `screenshots/desktop-1920-dark-scheme.png`).
- A scan of every readable stylesheet found **0** `prefers-color-scheme: dark` rules and **0** `.dark` selectors.
- `<html>` carries only the class `motion-on`.

Darkness only appears as **inverse sections** (`#111827` and `#030712` panels with white-alpha hairlines and glass buttons; see Surface and Hairlines). Any dark theme you build on top of this system is yours to design. The inverse sections are the closest guide.

## Typography

### Font Family
- **Geist** handles everything: display, headings, UI and body. It's loaded from Google Fonts as a variable font (`wght 400..800`, italic axis included) with the fallback stack `Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial`.
- **ui-monospace** is used for code, terminal snippets, IDs and status numerals, with the stack `ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New"`.
- *Playfair Display* and *Cormorant Garamond* are loaded by the page but **never rendered** on the crawled pages. They're not part of the system.

### Hierarchy
| Token | Size | Weight | Line height | Letter spacing | Use | Seen |
|---|---|---|---|---|---|---|
| `hero-display` | 72px | 600 | 1 | −2.52px | Home hero H1 | 1 |
| `display` | 60px | 600 | 1.1 | −1.5px | Large section H2 | 8 |
| `display-alt` | 56px | 500 | 1.15 | −1.4px | Lighter display variant | 3 |
| `heading-xl` | 48px | 600 | 1 | −1.2px | Section H2 / page H1 (700 on one H1) | 10 |
| `heading-lg` | 36px | 600 | 1.11 | −0.9px | H2. Also used at 700 for stat numerals. | 4 (+3) |
| `heading-md` | 30px | 600 | 1.2 | — | H3 | 2 |
| `heading-sm` | 24px | 600 | 1.33 | −0.6px | H3 / card headline | 6 |
| `title-lg` | 20px | 600 | 1.38 | — | Feature titles | 8 |
| `title` | 18px | 600 | 1.56 | — | Card and section titles | 9 |
| `title-sm` | 16px | 600 | 1.5 | — | Small headings, list titles | 7 |
| `body-lg` | 20px | 400 | 1.4 | — | Hero lead paragraph | 4 |
| `body-md` | 18px | 400 | 1.78 | −0.18px | Section lead text | 6 |
| `body` | 16px | 400 | 1.5 | — | Paragraphs, links | 20 |
| `ui` | 16px | 500 | 1.5 | — | Nav, primary button label | 15 |
| `body-sm` | 14px | 400 | 1.63 | — | Card descriptions | 10 |
| `button` | 14px | 500 | 1.43 | — | Button and link labels | 19 |
| `label` | 14px | 600 | 1.43 | — | Strong labels, table headers | 22 |
| `caption` | 12px | 400 | 1.33 | — | Metadata, footnotes | 10 |
| `caption-strong` | 12px | 500 | 1.33 | — | Chips, small buttons | 8 |
| `eyebrow` | 12px | 600 | 1.33 | 0.6px, UPPERCASE | Section kicker ("PRODUCTS") | 11 |
| `eyebrow-sm` | 11px | 600 | 1.5 | 1.76px, UPPERCASE | Group label ("ESSENTIALS") | 12 |
| `micro` | 10px | 600 / 500 | 1.5 | 1px, UPPERCASE | Tiny status labels in product mock-ups | 12 |
| `code` | 14px | 400 / 600 | 1.43 | — | Code (ui-monospace) | 2 |
| `code-sm` | 12px | 500 | 1.33 | — | Inline IDs, log lines (ui-monospace) | 2 |

**One-offs (not tokens):** a 160px/600 `ui-monospace` display with −8px tracking appears once, and sizes from 11.2px down to 8px appear only inside illustrated product mock-ups (fake dashboards).

### Principles
- Tighten tracking as size grows. Display sizes run at roughly −3.5% to −2.5% (−2.52px at 72px), and 24px headings at −0.6px.
- Headings sit at 600. 700 is rare (one H1 and stat numerals), and 500 is used for the lighter `display-alt`.
- Body text stays at 400 with a generous line-height (1.5–1.78), and UI labels step up to 500.
- Uppercase is reserved for small eyebrows (≤12px) and always comes with positive tracking.

### Note on Font Substitutes
Geist is free on Google Fonts (`family=Geist:ital,wght@0,400..800;1,400..800`). If it isn't available, the site's own fallback is **Inter**. Use Inter at the same weights, and reduce negative tracking slightly, because Inter is wider at display sizes. For mono, `ui-monospace` resolves to SF Mono (macOS) or Consolas (Windows). **Geist Mono** is a natural match if you want a consistent web font.

## Layout

### Spacing System
Base unit **4px** (Tailwind scale). Ranked by observed frequency:

| Value | Tailwind | Count | Typical use |
|---|---|---|---|
| 20px | `5` | 2348 | Card padding, default gaps |
| 12px | `3` | 1510 | Inner gaps, chip padding-x |
| 24px | `6` | 524 | Button padding-x, page gutter |
| 2px | `0.5` | 381 | Icon nudges |
| 16px | `4` | 379 | Button padding-x, stack gap |
| 10px | `2.5` | 337 | Button padding-y |
| 8px | `2` | 328 | Button padding-y, small gaps |
| 4px | `1` | 176 | Tight gaps |
| 32px | `8` | 155 | Block spacing |
| 6px | `1.5` | 146 | Chip padding-y |
| 64px | `16` | 65 | Section padding |
| 128px | `32` | 63 | Large section padding |
| 48px | `12` | 31 | Section sub-blocks |
| 40px, 56px, 80px, 96px, 160px | `10`, `14`, `20`, `24`, `40` | ≤ 22 | Hero and section spacing |

### Grid & Container
- **Container (measured)**: `mx-auto max-w-7xl px-6`, i.e. 1280px wide (x = 320px in a 1920px viewport) with `padding: 0 24px`, which leaves a 1232px content column. The logo starts at x = 344px.
- **Breakpoints** (from the CSS): 1536px, 1280px, 1024px, 900px, 768px, 640px, 480px. These are the Tailwind defaults plus custom 900px and 480px steps.
- The mega-menu modal uses a 3-column grid of product tiles (see the screenshot).

### Whitespace Philosophy
The page is airy and editorial. Sections are separated by 64–128px of vertical space, cards breathe at 20–24px of padding, and inside a component the rhythm drops to 8–12px. Faint 1px hairlines separate regions instead of background changes, and grid-paper background patterns add texture without colour.

### Measured Layout
- Header: `<header>` is 92px tall, with a transparent background, `position: static` and no shadow. A faint full-width rule sits below it.
- Logo: 200×40px rendered, at top 25px, left 344px.
- Header CTA "Sign up": `#111827`, 8px 16px, radius 6px.
- Hero (desktop) is a two-column split. Left: the floating "Open source" badge and the H1 "Agentic observability". Right: a 28–30px lead line with an italic gray continuation, a `#4B5563` paragraph, then "Get started free" plus "Request a demo" and a row of ✓ reassurances in `caption` (see `screenshots/desktop-1920-hero.png`).
- Background: graph-paper grid gradient with a soft blue aurora wash.
- Viewport used for measurement: 1920×1080, DPR 1.

### Responsive (measured at 390×844, mobile and touch)
- No horizontal overflow (`scrollWidth` = 390).
- The header collapses to the logo plus a single **"Open menu"** hamburger button, 82px tall.
- The hero becomes one centred column: badge, H1, then the lead.
- H1 scales from 72px to **36px**, with line-height 37.08px (≈1.03), letter-spacing −1.26px and weight 600.
- The cookie banner becomes a full-width card (16px radius, ring and shadow) with "Accept all" (primary) and "Reject all" (text).
- Screenshots: `screenshots/mobile-390.png` and `screenshots/mobile-390-full.png` (full page).

## Elevation & Depth

Depth is mostly **ring-based**. Tailwind's `ring-1` (`0 0 0 1px <color>`) is used far more than drop shadows. Soft drop shadows are reserved for floating elements.

| Level | Shadow | Use | Count |
|---|---|---|---|
| 0, flat | none, with a `#E5E7EB` hairline | Default cards, rows | — |
| Ring | `0 0 0 1px #E5E7EB` (or a category hue such as `#C7D2FE`, `#BFDBFE` or `#99F6E4`) | Icon tiles, pills, outline buttons | 47 (+ hues) |
| Inset ring | `inset 0 0 0 1px #E5E7EB` / `#D1D5DB` / `#F3F4F6` | Secondary buttons, pill tags | 30–33 |
| 1, xs | `0 1px 2px 0 rgba(0,0,0,0.05)` | Buttons | 137 |
| 2, md | ring `#E5E7EB` + `0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -2px rgba(0,0,0,0.1)` | Raised cards | 31 |
| 3, lg | `0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -4px rgba(0,0,0,0.1)` | Hero CTA, hover cards | 5–10 |
| 4, xl | ring `#E5E7EB` + `0 20px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.1)` | Dropdowns, product screenshots | 6 |
| 5, 2xl | ring `rgba(17,24,39,0.05)` + `0 25px 50px -12px rgba(0,0,0,0.25)` | Modals (mega-menu), hero mock-ups | 15 |
| Coloured glow | `0 10px 15px -3px rgba(<hue>,0.2–0.3)` for blue, indigo, violet, emerald and amber | Category feature cards | 2 each |
| Focus | ring `rgb(59 130 246 / 0.5)` | Focus-visible | — |

## Shapes

### Border Radius Scale
| Token | Value | Use | Count |
|---|---|---|---|
| `rounded.xs` | 4px | Kbd keys, tiny badges | 194 |
| `rounded.sm` | 6px | Header buttons, chips | 265 |
| `rounded.md` | 8px | **Default**: buttons, links, icon tiles | 678 |
| `rounded.lg` | 12px | Cards, hero CTA | 494 |
| `rounded.xl` | 16px | Large cards, panels | 205 |
| `rounded.2xl` | 24px | Rare hero containers | 6 |
| `rounded.full` | 9999px | Pills, close and clear buttons, avatars | 522 |

### Geometry character
Soft but not bubbly. Everything interactive is 6–8px, containers step up to 12–16px, and anything tag-like or circular goes fully round. There are no sharp corners except table rows, and there's one asymmetric `0 8px 8px 0` tab.

## Components

> Verification legend:
> **Measured**: computed styles captured by dembrandt on the live page (desktop).
> **Screenshot only**: visible in the captured screenshot, but no computed styles were extracted. Values are not given.
> Hover and focus states are listed only where a hover delta was observed.

### Buttons (16 variants measured; 8 shown)

#### Button, primary (header "Sign up") (Measured, 5 instances)
**Anatomy**
- `button-primary`: root `<a>`/`<button>`, `.c-button-primary`
- `button-primary__label`: "Sign up", Geist 16px/500

**Recipe** (HTML · CSS)
```html
<div class="c-button-primary-scope">
  <a class="c-button-primary" href="#"><span class="c-button-primary__label">Sign up</span></a>
</div>
```
```css
.c-button-primary-scope { background:#FFFFFF; color:#111827; font-family:Geist, Inter, ui-sans-serif, system-ui, sans-serif; font-size:16px; }
.c-button-primary {
  display:inline-flex; align-items:center; justify-content:center;
  padding:8px 16px; border-radius:6px; border:1px solid rgba(0,0,0,0);
  background:#111827; color:#FFFFFF;
  font-size:16px; font-weight:500; line-height:1.5; text-decoration:none;
  box-shadow:0 1px 2px 0 rgba(0,0,0,0.05);
  transition:color .15s, background-color .15s, border-color .15s cubic-bezier(0.4,0,0.2,1);
}
```
**States**
- Hover: no delta captured.
- Focus: Tailwind ring `rgb(59 130 246 / 0.5)` (site default).

#### Button, primary large ("Start monitoring free") (Measured, 4 instances)
**Anatomy**: `button-primary-lg` root `<a>`; label in Geist 14px/500.

**Recipe** (HTML · CSS)
```html
<a class="c-button-primary-lg" href="#">Start monitoring free</a>
```
```css
.c-button-primary-lg {
  display:inline-flex; align-items:center; gap:8px;
  padding:10px 24px; border-radius:8px; border:0;
  background:#111827; color:#FFFFFF;
  font:500 14px/1.43 Geist, Inter, sans-serif;
  box-shadow:0 1px 2px 0 rgba(0,0,0,0.05);
}
```
**Variants seen**: `#030712` fill, 15px/500, 0 24px padding with a fixed height ("Get started free"). `#1F2937` fill with a `1px solid #1F2937` border, 14px/600, full width, 8px vertical padding (pricing "Get Started").

#### Button, secondary ("Star on GitHub" / "Request a demo") (Measured, 4 instances)
**Anatomy**: `button-secondary` root `<a>`, plus an optional GitHub icon at 20px (Heroicons/brand) and a label in Geist 14px/500.

**Recipe** (HTML · CSS)
```html
<a class="c-button-secondary" href="#">Star on GitHub</a>
```
```css
.c-button-secondary {
  display:inline-flex; align-items:center; gap:8px;
  padding:10px 24px; border-radius:8px; border:0;
  background:#FFFFFF; color:#374151;
  font:500 14px/1.43 Geist, Inter, sans-serif;
  box-shadow:inset 0 0 0 1px #D1D5DB, 0 1px 2px 0 rgba(0,0,0,0.05);
}
```
**Variant**: an inset ring of `#E5E7EB` instead of `#D1D5DB` ("Request a demo", 15px).

#### Button, hero light ("See it in action") (Measured, 2 instances)
```css
.c-button-hero-light {
  display:inline-flex; align-items:center;
  padding:16px 32px; border-radius:12px; border:0;
  background:#FFFFFF; color:#0F172A;
  font:600 14px/1.43 Geist, Inter, sans-serif;
  box-shadow:0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -4px rgba(0,0,0,0.1);
}
```
Used on dark hero panels.

#### Button, glass on dark ("Star on GitHub", dark section) (Measured, 3 instances)
```css
.c-button-glass {
  display:inline-flex; align-items:center; gap:8px;
  padding:14px 28px; border-radius:9999px;
  background:rgba(255,255,255,0.08); color:#FFFFFF;
  border:1px solid rgba(255,255,255,0.1);
  font:500 14px/1.43 Geist, Inter, sans-serif;
}
```

#### Button, pill dark ("View all contributors on GitHub") (Measured, 1 instance)
```css
.c-button-pill-dark {
  padding:12px 24px; border-radius:9999px; background:#111827; color:#FFFFFF;
  font:500 14px/1.43 Geist, Inter, sans-serif;
  box-shadow:0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -4px rgba(0,0,0,0.1);
}
```

#### Chip / filter ("SOC 2 Type II", "5,000+ more", "Metrics") (Measured, 5 instances)
```css
.c-chip {
  display:inline-flex; align-items:center;
  padding:6px 12px; border-radius:6px;
  background:#F9FAFB; color:#4B5563; border:1px solid #D1D5DB;
  font:500 12px/1.33 Geist, Inter, sans-serif;
}
.c-chip--white { background:#FFFFFF; color:#374151; border-radius:8px; }
.c-chip--soft  { background:#FFFFFF; color:#4B5563; border-color:#E5E7EB; }
```

#### Pill tag, tinted ("Open Source Apache 2.0 License", "Built for DevOps", "Built for SRE") (Measured, 3 instances)
```css
.c-pill-tag {
  display:inline-flex; align-items:center; gap:6px;
  padding:6px 16px; border-radius:9999px;
  font:400 14px/1.43 Geist, Inter, sans-serif;
  background:#F9FAFB; color:#4B5563; box-shadow:inset 0 0 0 1px #E5E7EB;
}
.c-pill-tag--blue    { background:#EFF6FF; color:#1D4ED8; box-shadow:inset 0 0 0 1px #BFDBFE; }
.c-pill-tag--emerald { background:#ECFDF5; color:#047857; box-shadow:inset 0 0 0 1px #A7F3D0; }
```

#### Floating badge ("Open source 7.7k+ stars") (Measured, 1 instance)
```css
.c-badge-float {
  display:inline-flex; align-items:center; height:28px; /* height not measured */
  padding:0 12px; border-radius:9999px;
  background:rgba(255,255,255,0.7); color:#4B5563;
  border:1px solid rgba(229,231,235,0.8);
  font:500 12px/1.33 Geist, Inter, sans-serif;
  box-shadow:0 1px 2px 0 rgba(0,0,0,0.05);
}
```
> `height:28px` is a placeholder; the vertical size was not captured.

#### Toggle segment ("Yearly billing") (Measured, 1 instance)
White background, `#111827` text, 8px 32px padding, 6px radius, xs shadow, 14px/500. This is the active state of the pricing billing switch.

#### Cookie banner action ("Accept all") (Measured, 1 instance)
`#111827` fill, white text, 8px 12px padding, 6px radius, 14px/600, xs shadow.

### Links (Measured, 13 variants)
| Variant | Color | Weight | Hover |
|---|---|---|---|
| Top-nav trigger (button) | `#6B7280` | 500 | → `#111827` (observed) |
| Nav / footer link | `#4B5563` | 500 | → `rgb(63 63 70)` |
| Strong link | `#111827` | 500 | → `rgb(63 63 70)` |
| Muted link | `#9CA3AF` | 500 | → `rgb(63 63 70)` |
| Link on dark | `#FFFFFF` | 500 | → `#D1D5DB` (observed) |
| Accent links | `#2563EB`, `#1D4ED8`, `#059669`, `#047857` | 400–500 | — |

No underlines by default (`text-decoration: none`). Transition: 150ms `cubic-bezier(0.4, 0, 0.2, 1)` on `color`, `background-color`, `border-color` and `text-decoration-color`.

### Headers (Measured via Playwright)
**Anatomy**: `<header>` (92px, transparent, static), then `.mx-auto.max-w-7xl.px-6` (1280px, 0 24px padding). Inside: the logo (200×40), a centred nav (Products ▾, Enterprise ▾, Pricing, Resources ▾ in `ui`, `#6B7280`), and on the right "Sign in" (text link) and "Sign up" (`button-primary`).

**States**: nav triggers go `#6B7280` → `#111827` on hover (observed). Below 900px the nav collapses to an "Open menu" button.

```css
.c-header { height:92px; background:transparent; position:static; }
.c-header__inner { max-width:1280px; margin:0 auto; padding:0 24px; height:100%; display:flex; align-items:center; justify-content:space-between; }
```

### Mega-menu / Products modal (Screenshot only)
The modal is a white panel at roughly 12–16px radius with the level-5 shadow. It contains:
- An eyebrow ("PRODUCTS", indigo, uppercase), a title ("Explore the OneUptime platform", `title`), and a subtitle (`body-sm`, `#4B5563`).
- A full-width search input with a magnifier icon, the placeholder "Search products…" and a `⌘K` kbd hint (4px radius, `#F3F4F6`).
- A highlighted **AI** row: violet tint background, a violet icon tile, and an arrow.
- Group eyebrows ("ESSENTIALS", "OBSERVABILITY", "INFRASTRUCTURE"), each followed by a 3-column grid of **product tiles**. A tile is a pastel icon square (~40px, 8px radius, 1px category ring) plus a title (14px/500 `#111827`) and a description (12–14px `#6B7280`). The hovered tile gets a light blue fill and ring.
- A footer row with the GitHub "Open Source" item and keyboard hints (↑ ↓ ↵ esc) in small kbd boxes.

### Cards (Measured via Playwright, 3 samples)
**Anatomy**: `rounded-2xl bg-white border shadow-sm` with `p-8` (500×407px pricing/plan cards) or `p-6` (373×202px link cards).

**Recipe** (HTML · CSS)
```html
<div class="c-card"><h3 class="c-card__title">Free</h3><p class="c-card__body">…</p></div>
```
```css
.c-card {
  position:relative; overflow:hidden;
  background:#FFFFFF; border:1px solid #E5E7EB; border-radius:16px;
  padding:32px;                       /* 24px on link cards */
  box-shadow:0 1px 2px 0 rgba(0,0,0,0.05);
}
.c-card--featured {                   /* highlighted plan */
  border-color:#A7F3D0;
  box-shadow:0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -2px rgba(0,0,0,0.1);
}
```
**States** (link cards, from the Tailwind classes): on hover the card lifts 2px (`hover:-translate-y-0.5`) and takes a larger soft shadow (`hover:shadow-[0_12px_40px_-12px_…]`; the exact alpha was cut off in the capture). Transition: `transition-all`, 150ms.

Feature cards on solution pages also carry a **coloured glow** shadow in their category hue (see Elevation).

### Inputs (Partially measured)
The only text input is the mega-menu search field. The `<input>` itself is unstyled (`border-0 bg-transparent p-0 text-base text-gray-900 placeholder-gray-400 focus:ring-0`): 16px text in `#111827` with a `#9CA3AF` placeholder. The visible frame (rounded field, blue focus ring, `⌘K` kbd) belongs to its wrapper, which wasn't measured. No select, checkbox or radio was found on the crawled pages.

### Footers (Measured via Playwright)
`<footer class="bg-gradient-to-b from-gray-50 to-white border-t border-gray-200/60">`. The background is a vertical gradient from `#F9FAFB` to `#FFFFFF`, with a `1px solid rgba(229,231,235,0.6)` top border. The footer is 1599px tall on the home page, so it's a large multi-column sitemap. Column styles weren't measured.

## Motion
| Context | Duration | Easing | Properties |
|---|---|---|---|
| Links, cards, buttons | 150ms | `cubic-bezier(0.4, 0, 0.2, 1)` | color, background-color, border-color |
| Generic UI | 200ms / 300ms | same | — |
| Nav dropdown | 500ms | same | opacity, visibility |
| Hero reveal | 700ms | `cubic-bezier(0.16, 1, 0.3, 1)` | transform |

Keyframes: `ping` (1s, live status dots), `pulse` (2s), `fadeInUp` (1.2s), `scroll` (45s linear, logo marquee), `pulse-glow` (8s), and `aurora-a`/`aurora-b` (22s/26s background aurora).

## Accessibility notes (WCAG, measured)
- Passing: `#111827`, `#374151`, `#4B5563` and `#6B7280` on white (4.83:1 and up).
- **Failing**: `#9CA3AF` on white (2.54:1), `#6B7280` on `#111827` (3.67:1), `#059669` on white (3.77:1), and `#E11D48` on `#FFF1F2` (4.28:1). Most failures are on 8–12px mock-up text. If you reuse the palette for real UI, use `#6B7280` or darker for any readable text on light backgrounds, and `#D1D5DB` or lighter on dark ones.

## Files in this folder
| Path | What |
|---|---|
| `DESIGN.md` | This document (curated) |
| `index.html` | Visual page: swatches, type ramp, spacing, radii, elevation, rendered component recipes |
| `tailwind.css` | Tailwind v4 `@theme` built from the curated tokens above |
| `assets/logo-wordmark.svg` | Logo extracted from the page |
| `screenshots/desktop-1920-hero.png` | Home hero, 1920×1080 |
| `screenshots/desktop-1920-products-menu.png` | Capture at 1920×1080 (Products menu open) |
| `screenshots/desktop-1920-dark-scheme.png` | Same page with `prefers-color-scheme: dark`, showing it is unchanged |
| `screenshots/mobile-390.png`, `mobile-390-full.png` | 390×844 mobile, viewport and full page |
| `raw/playwright-probe.json` | Playwright measurements: dark scheme, mobile, header, footer, cards, container |
| `raw/oneuptime.desktop.json` | Full dembrandt extraction (5 pages merged) |
| `raw/oneuptime.tokens.dtcg.json` | W3C DTCG tokens (uncurated) |
| `raw/report.dembrandt.html` | dembrandt's HTML report |
| `raw/brand-guide.dembrandt.pdf` | dembrandt's brand-guide PDF |
| `raw/DESIGN.dembrandt.md`, `raw/*.dembrandt.css` | dembrandt's automatic outputs. Not curated, and they contain wrong role elections (for example `surface: #D1FAE5`). |
