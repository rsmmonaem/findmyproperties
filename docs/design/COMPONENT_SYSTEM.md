# FindMyProperties.xyz — Reusable Component System

Target Implementation: **Laravel Blade Components (`resources/views/components/`) + Alpine.js + Tailwind CSS**

## 1. Layout & Navigation
- `<x-layout.header />` — Fixed glassmorphic header (`h-20`), `logo.jpg`, `findmyproperties.xyz` wordmark, single-line nav, progressive disclosure pills, `#mobileMenuBtn`.
- `<x-layout.mobile-drawer />` — `#mobileMenu` slide-down drawer for `< lg`.
- `<x-layout.footer />` — Multi-column footer with escrow/verification trust banner and `findmyproperties.xyz` branding.
- `<x-layout.persona-switcher />` — `Buyer` / `Seller` / `Agent` mode switcher with `signup_persona` badge.

## 2. Marketplace Components
- `<x-marketplace.search-console />` — 2x2 segmented intent tabs + location/type/budget/area filters.
- `<x-marketplace.filter-sidebar />` — Desktop sticky sidebar (`lg+`) + mobile full-screen modal (`< lg`) triggered by `"ফিল্টার খুলুন"`.
- `<x-marketplace.property-card />` — Standard & Featured/Sponsored variants, tabular price/sqft, save heart (`#E01E26`), verified/sponsored badges.
- `<x-marketplace.property-gallery />` — Multi-image gallery with floor plan & video tabs.
- `<x-marketplace.contact-seller-modal />` — Enquiry form (Name, Phone, Email, Message, Preferred Contact, Consent) that creates a CRM Lead.

## 3. CRM & Business Components
- `<x-crm.stat-card />` — Metric card with tabular numerals and trend indicator.
- `<x-crm.data-table />` — Searchable, filterable, sortable, paginated table with column visibility & authorized export.
- `<x-crm.lead-status-badge />` — Color-coded pipeline stage pill (`New`, `Contacted`, `Visit Scheduled`, `Negotiation`, `Converted`, `Lost`).
- `<x-crm.activity-timeline />` — Immutable audit & follow-up timeline.
- `<x-crm.call-task-item />` — Call schedule row with outcome logging & next-action picker.

## 4. Shared UI Primitives
- `<x-ui.button />`, `<x-ui.badge />`, `<x-ui.modal />`, `<x-ui.drawer />`, `<x-ui.toast />`, `<x-ui.pagination />`, `<x-ui.empty-state />`, `<x-ui.skeleton />`, `<x-ui.notification-center />`.
