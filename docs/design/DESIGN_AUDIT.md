# FindMyProperties.xyz — Design Audit

**Date:** 2026-12-01  
**Scope:** `Design/logo.jpg`, `Design/Home Page/{DESIGN.md, code.html, screen.png}`, `Design/listing page/{DESIGN.md, code.html, screen.png}`

---

## 1. Brand Consistency
- **Logo & Identity:** Uses `Design/logo.jpg` ("FIND MY PROPERTIES" emblem in emerald green, golden amber, and red) paired with `findmyproperties.xyz` wordmark (`#191C1E` + `#00A859` `.xyz` accent).
- **Competitor Isolation:** All legacy `BDHousing` / `BDHousing Next` references have been removed from both `code.html` prototypes and `DESIGN.md` specifications.
- **Color Palette Adherence:**
  - Primary Emerald: `#00A859` (`primary-container`) / `#006D38` (`primary`)
  - Secondary Amber: `#FEB316` / `#F2A900` (`secondary-container`)
  - Highlight Red: `#E01E26` (`highlight-red`)
  - Base Canvas: `#F8F9FC` (`surface`) / `#FFFFFF` (`surface-container-lowest`)
  - Primary Text: `#191C1E` (`on-surface`)

## 2. Layout & Responsive Behavior
- **Grid System:** 12-column desktop (`1024px+`, max-width `1440px`), 8-column tablet (`768px–1023px`), 4-column mobile (`< 768px`).
- **Header & Navigation:**
  - Single-line `whitespace-nowrap` navigation on `lg+` with progressive disclosure (`xl:` for Active Persona pill, `2xl:` for Location selector and My Portal CRM) so `1280px` viewports have zero horizontal clipping.
  - Mobile & tablet (`< lg`) use `#mobileMenuBtn` toggling `#mobileMenu` slide-down drawer.
- **Scroll Safety:** `overflow-x: clip` on `html, body` prevents horizontal overflow without locking vertical scrolling or breaking `position: sticky`.
- **Listing Page Mobile Filter Console:** Hidden by default on `< lg` behind a compact **"ফিল্টার খুলুন"** (`#mobileFilterOpenBtn`) bar; opens `#filterSidebar` as a full-screen modal (`fixed inset-0 z-50`) with a close button (`#mobileFilterCloseBtn`). On `lg+`, renders as a sticky left sidebar (`lg:sticky lg:top-24`).

## 3. Typography & Hierarchy
- **Headings & Numerals:** `Plus Jakarta Sans` (`headline-xl` 48px, `headline-lg` 36px, `headline-md` 24px, `headline-sm` 20px, `numeral-lg` 28px) with negative tracking (`-0.01em` to `-0.03em`) and tabular numerals (`tnum`) for prices/specs.
- **Body & Labels:** `Inter` (`body-lg` 18px, `body-md` 15px, `body-sm` 13px, `label-md` 13px, `label-sm` 11px).
- **Bilingual Support:** Seamless English + Bengali (`বাংলা`) copy across hero, search tabs, filter labels, and trust badges.

## 4. Property Card Design
- 16:10 / 4:3 image viewport with `12px` rounded top corners, glass-pill status badges (`Verified Owner`, `Featured`, `Sponsored`, `Hot`), `36px` save/heart button (`#E01E26` active), tabular price/sqft metrics, and direct CTA.

## 5. Navigation & Profile Switching
- **Persona Switcher:** `Active: Buyer` dropdown/pill supports switching between `Buyer`, `Seller / Landlord`, and `Agent / Broker`.
- **Gap:** Currently static UI in HTML prototypes; needs backend state persistence (`active_persona`, `signup_persona`, `available_personas`) without granting admin privileges.

## 6. Search & Filter Experience
- **Home Page:** 2x2 segmented mode tabs (`Buy`, `Rent`, `Commercial`, `Land / Plot`) + vertical command search box (`Location`, `Property Type`, `Budget Range`, `Beds & Area`).
- **Listing Page:** Top mode pill switcher (`Buy`, `Rent`, `Roommates`, `Commercial`), keyword search with popular quick-tags, desktop sticky filter sidebar / mobile full-screen filter modal.
- **Select Controls:** Custom Material Symbols `expand_more` icons with native dropdown arrows suppressed (`appearance: none; background-image: none !important;`).

## 7. Dashboards, CRM Tables, Empty States, Forms & Accessibility
- **Dashboards & CRM Tables:** Not yet implemented in HTML prototypes (see `DESIGN_GAPS.md`).
- **Empty States & Loading States:** Missing skeleton loaders, zero-result search states, and CRM empty states.
- **Forms & Dialogs:** Native Billboard lead form exists on Home Page; Contact Seller modal, Post Property wizard, and Auth modals are needed.
- **Accessibility (WCAG 2.2 AA):**
  - `prefers-reduced-motion` respected in `motion@11.11.13` animations.
  - Needs `aria-expanded` / `aria-controls` on `#mobileMenuBtn` and `#mobileFilterOpenBtn`, focus trap in mobile filter modal, and `sr-only` labels on icon-only buttons.
