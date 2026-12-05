# ROADMAP.md — FindMyProperties.xyz (11-Phase Execution Plan)

## Phase 0 — Discovery, Audit & Planning (CURRENT)
- **Objective:** Complete workspace, security, design, and competitor audits; produce PRD, modular architecture, PostgreSQL ERD/dictionary, threat model, permission matrix, marketing plan, and GSD roadmap.
- **Acceptance Criteria:** All `docs/` and GSD root files exist, pass consistency check, and zero application code was prematurely written.

## Phase 1 — Technical Foundation
- **Dependencies:** Phase 0.
- **Objective:** Initialize Laravel 13 project, PostgreSQL (+ PostGIS), Redis queues/cache, Vite + Tailwind + Alpine.js design tokens, `app/Modules/` structure, CI/linting/static analysis, security headers, and Pest/PHPUnit baseline.
- **Verification:** `php artisan test`, `composer audit`, `npm run build`, PostgreSQL + Redis health check.

## Phase 2 — Identity & Multi-Persona System
- **Dependencies:** Phase 1.
- **Objective:** Registration, login, verification, `signup_persona` (immutable), `active_persona` switcher (`Buyer`/`Seller`/`Agent`), `persona_history`, and Seller Organization creation.
- **Verification:** Unit/Feature tests for persona switching, `signup_persona` immutability, and non-escalation of admin privileges.

## Phase 3 — Public Marketplace & SEO
- **Dependencies:** Phase 2.
- **Objective:** Categories, 5-level Bangladesh locations, configurable property attributes, media uploads, PostGIS search, Homepage & Listing Explorer Blade views (with mobile `"ফিল্টার খুলুন"` modal), Property Detail page, Saved properties, Sitemap/JSON-LD.
- **Verification:** Feature + Browser tests for search, filters, mobile modal, SEO metadata, and single `<h1>` per page.

## Phase 4 — Multi-Tenant Seller CRM & Call Console
- **Dependencies:** Phase 3.
- **Objective:** Organization employee invitations & RBAC, Enquiry → Lead automation, Table + Kanban pipeline, 7-tab Call Management Console, follow-ups/appointments, lead assignment, and Seller Dashboard metrics.
- **Verification:** Cross-tenant IDOR security tests (Org A vs Org B = 403/404), real aggregated KPI tests, E2E enquiry-to-lead flow.

## Phase 5 — Agent & Broker Network + Matching
- **Dependencies:** Phase 4.
- **Objective:** Agent profiles, private Agent CRM & customer management, Buyer Requirements publisher, explainable Property Matching engine, and Seller-Agent agreements.
- **Verification:** Agent isolation tests, matching score unit tests, agreement lifecycle tests.

## Phase 6 — Deals & Auditable Commission Ledger
- **Dependencies:** Phase 5.
- **Objective:** Deal pipeline, participants, configurable fixed/percentage commission calculation, append-only `commission_ledger`, approvals, payouts, and financial audit trail.
- **Verification:** Financial calculation unit tests, ledger immutability tests, unauthorized modification security tests.

## Phase 7 — Notifications & Automation
- **Dependencies:** Phase 4.
- **Objective:** Redis-queued, idempotent notification center (In-app, Realtime, Email, configurable SMS/WhatsApp), follow-up/call reminders, and user notification preferences.
- **Verification:** Queue job tests, idempotency tests, reminder scheduler tests.

## Phase 8 — Internal Native Advertising Engine
- **Dependencies:** Phase 3, Phase 6.
- **Objective:** Self-serve campaigns (`Featured`, `Sponsored`, `Promoted`), geo/category/intent targeting, placement rendering with clear labels, frequency caps, fraud-safe impression/click tracking, admin approval, and billing.
- **Verification:** Impression/click deduplication tests, placement rendering tests, zero AdSense check.

## Phase 9 — First-Party Analytics, GTM & AI Assistant
- **Dependencies:** Phase 5, Phase 8.
- **Objective:** Configurable `GTM_CONTAINER_ID`, first-party event tracking & UTM attribution (zero PII), coarse geo analytics, provider-abstracted AI assistant (search, lead summaries, matching) with cost caps & human approval gates.
- **Verification:** PII scrubbing tests, AI approval-gate tests, attribution persistence tests.

## Phase 10 — Admin Control Panel & Monetization
- **Dependencies:** Phase 4–9.
- **Objective:** Admin moderation, seller/agent KYC verification, category/location/SEO management, commission oversight, subscription/seat plans, and immutable `audit_logs` viewer.
- **Verification:** Admin RBAC tests, moderation workflow tests, audit log integrity tests.

## Phase 11 — Quality, Optimization & Launch
- **Dependencies:** Phase 1–10.
- **Objective:** Super Admin Control Tower (Dynamic Chart Engine, Transaction Governance & Reversals, User Blocking & Session Revocation, Dynamic Settings & GTM Center), Full security & IDOR audit, N+1/performance benchmarking, SEO audit, full browser E2E QA, PostgreSQL backup/restore drill, production deployment & monitoring.
- **Verification:** All unit/feature/security/transaction/browser/performance suites pass; backup restore verified.
