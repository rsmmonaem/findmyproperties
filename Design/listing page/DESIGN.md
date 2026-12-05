---
name: Find My Properties
colors:
  surface: '#f8f9fc'
  surface-dim: '#d8dadd'
  surface-bright: '#f8f9fc'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f2f4f6'
  surface-container: '#eceef0'
  surface-container-high: '#e7e8eb'
  surface-container-highest: '#e1e2e5'
  on-surface: '#191c1e'
  on-surface-variant: '#3d4a3f'
  inverse-surface: '#2e3133'
  inverse-on-surface: '#eff1f3'
  outline: '#6d7b6e'
  outline-variant: '#bccabc'
  surface-tint: '#006d38'
  primary: '#006d38'
  on-primary: '#ffffff'
  primary-container: '#00a859'
  on-primary-container: '#003317'
  inverse-primary: '#59df89'
  secondary: '#7f5700'
  on-secondary: '#ffffff'
  secondary-container: '#feb316'
  on-secondary-container: '#6a4800'
  tertiary: '#a93249'
  on-tertiary: '#ffffff'
  tertiary-container: '#ed657a'
  on-tertiary-container: '#5d001b'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#77fca3'
  primary-fixed-dim: '#59df89'
  on-primary-fixed: '#00210d'
  on-primary-fixed-variant: '#005228'
  secondary-fixed: '#ffdead'
  secondary-fixed-dim: '#ffba3b'
  on-secondary-fixed: '#281900'
  on-secondary-fixed-variant: '#604100'
  tertiary-fixed: '#ffdadc'
  tertiary-fixed-dim: '#ffb2b9'
  on-tertiary-fixed: '#400010'
  on-tertiary-fixed-variant: '#891833'
  background: '#f8f9fc'
  on-background: '#191c1e'
  surface-variant: '#e1e2e5'
  highlight-red: '#E01E26'
typography:
  headline-xl:
    fontFamily: Plus Jakarta Sans
    fontSize: 48px
    fontWeight: '700'
    lineHeight: 56px
    letterSpacing: -0.03em
  headline-xl-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 32px
    fontWeight: '700'
    lineHeight: 40px
    letterSpacing: -0.02em
  headline-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 36px
    fontWeight: '700'
    lineHeight: 44px
    letterSpacing: -0.025em
  headline-lg-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 26px
    fontWeight: '700'
    lineHeight: 34px
    letterSpacing: -0.02em
  headline-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 24px
    fontWeight: '600'
    lineHeight: 32px
    letterSpacing: -0.015em
  headline-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 20px
    fontWeight: '600'
    lineHeight: 28px
    letterSpacing: -0.01em
  body-lg:
    fontFamily: Inter
    fontSize: 18px
    fontWeight: '400'
    lineHeight: 28px
    letterSpacing: -0.005em
  body-md:
    fontFamily: Inter
    fontSize: 15px
    fontWeight: '400'
    lineHeight: 24px
    letterSpacing: 0em
  body-sm:
    fontFamily: Inter
    fontSize: 13px
    fontWeight: '400'
    lineHeight: 20px
    letterSpacing: 0.005em
  label-md:
    fontFamily: Inter
    fontSize: 13px
    fontWeight: '600'
    lineHeight: 18px
    letterSpacing: 0.02em
  label-sm:
    fontFamily: Inter
    fontSize: 11px
    fontWeight: '700'
    lineHeight: 14px
    letterSpacing: 0.04em
  numeral-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 28px
    fontWeight: '700'
    lineHeight: 32px
    letterSpacing: -0.02em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1.5rem
  gutter-mobile: 1rem
  margin: 3rem
  margin-mobile: 1.25rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2.5rem
---

## Brand & Style

This design system embodies modern architectural clarity, institutional trust, and energetic property discovery. Built for buyers, sellers, and real estate agents, the interface balances the composure of a clean light-mode editorial catalog with the vibrant, unmistakable brand energy of emerald green, golden amber, and bold red accents.

The aesthetic is a calibrated hybrid of **High-End Modernism** and **Tactile Glass-Infused Cleanliness**. It favors generous white space, rigorous baseline precision, balanced borders, and crisp micro-interactions. Dynamic role switches (Buyer, Seller, Agent) shift operational context seamlessly without altering core design ergonomics, maintaining an environment that feels both approachable and authoritative.

## Colors

The palette pairs a vibrant, high-energy brand triad with a pristine light-mode surface hierarchy:

- **Primary (`#00A859` - Vibrant Emerald / Kelly Green):** Conveys growth, verification, and forward momentum. Used for primary call-to-actions, active navigation states, verified owner badges, and key interactive controls.
- **Secondary (`#F2A900` - Warm Golden Yellow / Amber):** Reserved for featured property highlights, sponsored developer tags, VIP indicators, and warm architectural accents.
- **Highlight Red (`#E01E26` - Bold Red):** Used selectively for high-priority badges, urgent status indicators, saved-heart active states, and key discovery highlights.
- **Neutral (`#F7F9FB` base with `#FFFFFF` elevated surfaces and `#191C1E` on-surface text):** Provides an expansive, gallery-like light-mode canvas that allows architectural photography and vibrant brand accents to hold focus.
- **Role Accents:**
  - *Buyer Mode:* Primary Emerald focus with clear, transparent browsing accents.
  - *Seller Mode:* Deep neutral framing with Emerald and Amber yield/valuation indicators.
  - *Agent Mode:* Crisp neutral structure with Emerald commission highlights and Red lead-alert badges.

## Typography

The pairing combines the structural geometry and welcoming curve profile of **Plus Jakarta Sans** for headlines and asset valuations with the objective legibility of **Inter** for dense specification matrices, contract details, and system feedback.

- **Headlines & Values:** Maintain negative tracking (`-0.01em` to `-0.03em`) to deliver a compact, architectural presence.
- **Labels & Micro-Tags:** Rendered in Inter with strict semi-bold or bold optical sizing (`0.02em` to `0.04em` tracking) to optimize recognition on image overlays and badges.
- **Numerals:** Financial pricing, square meter metrics, and bedroom counts always use tabular alignment (`tnum`) in Plus Jakarta Sans to prevent layout shift during filter updates.

## Layout & Spacing

The layout model is anchored by a structured 12-column responsive fluid grid pinned to an expansive `1440px` maximum viewport container.

- **Breakpoints:**
  - **Desktop (1024px+):** 12 columns, `1.5rem` gutters, `3rem` canvas margins.
  - **Tablet (768px - 1023px):** 8 columns, `1.25rem` gutters, `2rem` canvas margins.
  - **Mobile (< 768px):** 4 columns, `1rem` gutters, `1.25rem` canvas margins. Horizontal scroll carousels peek 16% offscreen right to indicate content discovery.
- **Internal Component Spacing:**
  - Standard card interiors enforce a `1.25rem` boundary for compact metadata, while hero listing containers expand to `2.5rem` (`space-xl`).
  - Vertical cadence adheres to a 4px sub-grid, moving across multiples of `0.5rem` (`8px`) and `1rem` (`16px`).

## Elevation & Depth

Visual hierarchy uses a refined ambient layering technique, avoiding stark drop-shadows:

1. **Base Surface (Level 0):** Background foundation set to `#F7F9FB`. Completely non-elevated.
2. **Elevated Cards (Level 1):** Solid `#FFFFFF` surfaces bounded by an ultra-crisp border (`1px solid rgba(226, 232, 240, 0.8)`). Casts a faint ambient diffuse shadow: `0 4px 20px -2px rgba(25, 28, 30, 0.04)`.
3. **Interactive & Hover Surfaces (Level 2):** On hover or selection, cards translate by `-2px` on the Y-axis. The shadow deepens to `0 12px 32px -4px rgba(25, 28, 30, 0.08)`, and border color transitions to `rgba(0, 168, 89, 0.3)` or golden amber for featured tiers.
4. **Floating Overlays & Modals (Level 3):** Modal sheets, drawer navigation, and role-switching menus leverage a refined shadow (`0 24px 48px -12px rgba(25, 28, 30, 0.14)`) combined with a frosted backdrop blur (`backdrop-filter: blur(12px); background: rgba(255, 255, 255, 0.85)`).

## Shapes

The design system implements a **Level 2 (Rounded)** shape language:

- **Cards & Primary Modules:** Enforce `0.75rem` (`12px`) to `1rem` (`16px`) corner radii, balancing clean architectural lines with contemporary warmth.
- **Buttons, Role Toggles & Form Fields:** Default to `0.5rem` (`8px`) for solid tactile grounding.
- **Badges, Status Micro-Chips & Avatar Insets:** Use continuous pill radii (`9999px`) to create clear geometric contrast against rectangular image media and listing cards.

## Components

### Buttons
- **Primary:** Solid `#00A859` (Vibrant Emerald) background, `#FFFFFF` crisp text, height `44px` (desktop) / `48px` (mobile), padding `0 1.25rem`. Transitions smoothly on hover to `#008F4C` with a subtle `0 4px 12px rgba(0, 168, 89, 0.25)` glow.
- **Secondary:** Crisp `#FFFFFF` or `#F2F4F6` surface with `1px` border (`#BFC9C3`) and `#191C1E` text.
- **Featured / Highlight Action:** Warm golden amber (`#F2A900`) accent border or fill for promoted actions.

### Chips & Micro-Badges
- **Verified Owner:** Emerald tint (`background: #E6F7EE; color: #007A40; border: 1px solid #99E0BC;`). Accompanied by a verified shield icon.
- **Featured / Sponsored:** Golden amber tint (`background: #FFF8E6; color: #996B00; border: 1px solid #FFE08A;`).
- **Hot / New / Urgent Highlight:** Bold red tint (`background: #FDECEC; color: #B8141B; border: 1px solid #F9B4B7;`).

### Cards
- **Listing Card:** 16:10 or 4:3 photography viewport with `12px` rounded top corners, floating glass-pill status tags, a `36px` frosted glass save/heart button (turns `#E01E26` when active), and tabular numerals for price and property specs.

### Role Switcher (Buyer / Seller / Agent)
- Segmented pill container (`height: 40px; background: #ECEEF0; padding: 2px; border-radius: 9999px;`) with an elevated white active pill and smooth `250ms` transition.

### Input Fields & Controls
- **Inputs:** `44px` height, `#FFFFFF` background, `1px solid #BFC9C3`, `15px Inter`. Focus states display an emerald focus ring (`0 0 0 3px rgba(0, 168, 89, 0.15); border-color: #00A859;`).
- **Checkboxes & Radios:** Vibrant emerald (`#00A859`) active state with smooth transitions.
- **Selects:** Native browser dropdown arrows are suppressed (`appearance: none; background-image: none !important;`) in favor of custom Material Symbols `expand_more` icons.

## Brand Identity & Responsive Implementation (`findmyproperties.xyz`)
- **Brand & Logo:** Uses `findmyproperties.xyz` branding throughout header, breadcrumbs, and footer, paired with `../logo.jpg` (`40x40px` rounded-xl `object-cover` in header, `36x36px` in footer).
- **Responsive Header & Mobile Drawer:**
  - Desktop (`lg+`): Single-line `whitespace-nowrap` navigation with progressive disclosure (`2xl:` for Location & Portal CRM, `xl:` for Active Role) to prevent horizontal clipping at `1280px`.
  - Mobile & Tablet (`< lg`): Compact header with `#mobileMenuBtn` toggling `#mobileMenu` drawer.
- **Mobile Filter Console Modal:**
  - Mobile & Tablet (`< lg`): `#filterSidebar` is hidden by default behind a compact **"ফিল্টার খুলুন"** (`#mobileFilterOpenBtn`) trigger bar so property listings appear immediately without excessive scrolling. Clicking opens `#filterSidebar` as a full-screen modal (`fixed inset-0 z-50`) with a close button (`#mobileFilterCloseBtn`).
  - Desktop (`lg+`): Renders as a sticky left sidebar (`lg:sticky lg:top-24 lg:max-h-[calc(100vh-6rem)]`).
- **Scroll & Motion:** Uses `overflow-x: clip` on `html, body` to prevent horizontal scroll without locking vertical scrolling, and integrates `motion@11.11.13` (`animate`, `inView`) for GPU-accelerated entrance and scroll-reveal animations (respecting `prefers-reduced-motion`).
