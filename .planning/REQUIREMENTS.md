# Requirements Summary

See `docs/product/PRD.md` for full specifications.
- **R1 (Identity & Personas):** Single account, `signup_persona` immutable, `active_persona` switcher, separate RBAC for orgs & platform admin.
- **R2 (Marketplace & SEO):** SSR Blade pages, Bangladesh location hierarchy (`Division → District → Upazila → Area → Locality`), PostGIS geo search, full-text search, shareable URLs.
- **R3 (Seller CRM):** Strict `organization_id` tenant isolation, employee invitations & permissions, automatic enquiry-to-lead capture, Table + Kanban pipeline, mandatory Call Console (`Today`, `Pending`, `Tomorrow`, `Scheduled`, `Overdue`, `Completed`, `Missed`).
- **R4 (Agent & Commissions):** Private agent customers, buyer requirement matching with explainable scores, seller-agent agreements, append-only `commission_ledger`.
- **R5 (Native Ads & Analytics):** Internal-only Sponsored/Featured placements, fraud-checked impressions/clicks, GTM + first-party events (zero PII).
- **R6 (Security & Quality):** OWASP ASVS, unit/feature/security/browser/performance tests, zero N+1 queries.
