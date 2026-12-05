# REQUIREMENTS.md — FindMyProperties.xyz

See detailed specifications in `docs/product/PRD.md`, `docs/product/REQUIREMENTS.md`, `docs/architecture/DATA_DICTIONARY.md`, and `docs/security/SECURITY_REQUIREMENTS.md`.

## Summary Acceptance Pillars
- **Marketplace:** Public Blade SEO pages, 5-level Bangladesh location hierarchy, PostGIS spatial search, configurable property attributes, desktop sidebar + mobile modal (`ফিল্টার খুলুন`), Save/Share/Report.
- **Multi-Persona:** `signup_persona`, `active_persona`, `available_personas`, `persona_history`, role switcher UI.
- **Seller CRM:** Multi-tenant organizations, employee RBAC, Enquiry → Lead capture, Table + Kanban pipeline, 7-tab Call Console (`Today's`, `Pending`, `Tomorrow's`, `Scheduled`, `Overdue`, `Completed`, `Missed`), immutable activity timeline.
- **Agent Network & Commissions:** Private Agent CRM, Buyer Requirement matching with explainable scores, Seller-Agent agreements, Deal pipeline, append-only `commission_ledger`.
- **Native Ads & Tracking:** Internal-only ad campaigns (`Featured`, `Sponsored`, `Promoted`), fraud-safe impressions/clicks, configurable `GTM_CONTAINER_ID`, zero PII in analytics.
- **AI & Admin:** Provider-abstracted AI with human approval gates; full Admin moderation, verification, and audit log console.
