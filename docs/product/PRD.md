# FindMyProperties.xyz — Product Requirements Document (PRD)

**Domain:** `https://findmyproperties.xyz`  
**Market:** Bangladesh (Dhaka, Chattogram, Sylhet, Cox's Bazar, nationwide expansion)  
**Stack:** Laravel 13 (PHP 8.3+), PostgreSQL (+ PostGIS), Redis, Laravel Blade, Alpine.js, Vite  
**Architecture:** Modular Monolith

---

## 1. Executive Summary & Vision
FindMyProperties.xyz is an independent, full-stack Bangladesh real estate ecosystem combining:
1. **Verified Public Marketplace** (Buy, Sell, Rent, Lease, Commercial, Land/Plots, Roommates)
2. **Multi-Persona Single-Account System** (Buyer, Seller, Agent/Broker in one account)
3. **Multi-Tenant Seller CRM** (Organization management, employee permissions, lead pipeline, mandatory call & follow-up console)
4. **Agent & Broker Network** (Customer management, buyer requirement matching, seller agreements, auditable commission ledger)
5. **Internal Native Advertising Engine** (Zero third-party/Google AdSense ads; clearly labelled Sponsored/Featured internal placements)
6. **First-Party Analytics, GTM & AI Readiness** (Attribution, coarse geo analytics, configurable AI assistant with human-in-the-loop)

## 2. Functional Requirements

### FR-1: Multi-Persona Identity System
- Single user account supports `Buyer`, `Seller`, and `Agent` personas.
- Preserves immutable `signup_persona`, tracks `active_persona`, `available_personas`, `persona_activation_history`, `profile_completion_status`, and `verification_status`.
- Switching personas never deletes prior listings, leads, or relationships and **never** grants administrative privileges.

### FR-2: Public Marketplace & Discovery
- Categories: Residential (Apartments/Flats, Houses, Villas, Duplex, Residential Plots, Land) and Commercial (Buildings, Office Spaces, Shops, Showrooms, Warehouses, Commercial Land) + admin-managed taxonomy.
- Location hierarchy: `Division → District → Upazila/Thana → Area → Locality/Mouza` (PostgreSQL + PostGIS radius/map search).
- Full lifecycle: `Draft → Pending Review → Published → Paused / Sold / Rented / Expired / Archived / Rejected` with duplicate detection and renewal.
- Server-rendered Blade pages for SEO, shareable filter URLs, saved properties, and saved search alerts.

### FR-3: Multi-Tenant Seller Organization & CRM
- Seller types: Individual Owner, Real Estate Company, Property Developer, Authorized Organization.
- Strict tenant isolation: Organization A can never read Organization B's leads, employees, notes, call logs, or documents.
- Employee management: invite, deactivate, assign CRM roles, assign specific leads/listings, control reporting/export permissions.
- Real-time aggregated dashboard metrics (no hardcoded numbers).

### FR-4: Lead Management & Mandatory Call Console
- Every property enquiry automatically creates or appends to a CRM Lead with source, UTM attribution, and consent.
- Configurable pipeline (`New`, `Contact Pending`, `Contacted`, `Interested`, `Follow-up Required`, `Meeting Scheduled`, `Property Visit Scheduled`, `Negotiation`, `Converted`, `Lost`, `Not Interested`).
- Mandatory Call Console tabs: `Today's Calls`, `Pending Calls`, `Tomorrow's Calls`, `Scheduled Calls`, `Overdue Calls`, `Completed Calls`, `Missed Calls`. Scheduling a call never auto-completes it.
- Table + Kanban views, bulk actions (permission-checked), authorized export, immutable assignment history.

### FR-5: Agent Network, Buyer Requirements & Commission Ledger
- Agents manage private buyer/seller customers (strictly isolated per agent unless shared).
- Buyers publish requirements (e.g., 3-bed, Uttara, ৳80L–1Cr, 1500–1800 sqft); matching engine scores properties with explainable factors while protecting buyer PII until authorized.
- Seller-Agent commission agreements (fixed or percentage, e.g., 1% of ৳10,000,000 = ৳100,000) with auditable `commission_ledger` (`Pending`, `Approved`, `Paid`, `Cancelled`, `Adjustment`).

### FR-6: Internal Native Advertising Engine
- Internal-only advertisers (Sellers, Owners, Developers, Verified Agents, moderated Buyer Requirements).
- Clearly labelled `Sponsored`, `Featured`, or `Promoted` across Hero, Search Feed, Detail Sidebar, Category/Location pages.
- Campaign scheduling, targeting (location, category, intent, price range — no sensitive PII), frequency caps, fraud-resistant impression/click tracking, admin approval.

### FR-7: Notifications, Analytics, AI & Admin
- Redis-queued retryable notifications (In-app, Realtime web, Email, configurable SMS/WhatsApp).
- Environment-configured `GTM_CONTAINER_ID` + first-party event tracking (`page_view`, `property_view`, `lead_created`, etc.) without leaking PII.
- Configurable AI provider interface for search, matching, lead summaries, and call scripts — human approval required for external messages or financial changes.
- Comprehensive Admin & Moderation panel with immutable audit logs.

## 3. Non-Functional Requirements
- **Security:** OWASP ASVS alignment, strict backend policies, tenant scoping, private document storage, rate limiting, CSRF/XSS/SQLi protection.
- **Performance:** < 200ms p95 cached public pages, eager-loaded queries (zero N+1), Redis caching (never cross-tenant), queued media processing.
- **SEO:** SSR Blade HTML, canonical URLs, XML sitemaps, JSON-LD `RealEstateListing` schema, clean slugs.
- **Accessibility & UX:** WCAG 2.2 AA, responsive 12/8/4-column grid, mobile full-screen Filter Console modal, `prefers-reduced-motion` support.

## 4. MVP Scope (Phases 1–4 + Core 5–6)
1. Foundation (Laravel 13, PostgreSQL/PostGIS, Redis, Security baseline, CI)
2. Multi-Persona Auth & Organization Onboarding
3. Public Marketplace, Search, Filters, Property Detail & SEO
4. Multi-Tenant Seller CRM (Leads, Call Console, Follow-ups, Employee Permissions)
5. Agent Network, Buyer Requirements Matching & Commission Ledger (followed by Native Ads, Analytics/AI, Admin & Launch in Phases 7–11).
