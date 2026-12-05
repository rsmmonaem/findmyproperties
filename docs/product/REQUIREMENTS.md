# Functional & Non-Functional Requirements — FindMyProperties.xyz

## 1. Functional Requirements (Summary)
- **FR-01 Multi-Persona Identity:** Single user account with immutable `signup_persona`, switchable `active_persona` (`buyer`, `seller`, `agent`), `available_personas`, `persona_activation_history`, and separate authorization for `admin` and organization roles.
- **FR-02 Public Marketplace & Discovery:** Configurable property attributes, Residential/Commercial/Land taxonomy, Bangladesh 5-level location hierarchy (`Division → District → Upazila/Thana → Area → Locality/Mouza`), PostGIS radius & map search, shareable URLs, saved properties & search alerts.
- **FR-03 Multi-Tenant Seller CRM:** Organization creation, employee invitations, strict tenant-isolated RBAC, automatic Enquiry → Lead creation, configurable pipeline (Table + Kanban), mandatory Call Management (`Today's`, `Pending`, `Tomorrow's`, `Scheduled`, `Overdue`, `Completed`, `Missed`), follow-ups, appointments, and rule-based/round-robin assignment.
- **FR-04 Agent & Broker Network:** Private Agent CRM, customer management, Buyer Requirement matching with explainable scores, Seller-Agent commission agreements, Deal pipeline, and auditable Commission Ledger.
- **FR-05 Internal Native Advertising:** 100% internal ad inventory (`Featured`, `Sponsored`, `Promoted`), clear ad labelling, geo/category/intent targeting, frequency caps, fraud-protected impression/click tracking, admin approval.
- **FR-06 Tracking, AI & Notifications:** Configurable `GTM_CONTAINER_ID`, first-party event tracking + UTM attribution (no PII in analytics), provider-abstracted AI assistant with human-in-the-loop approval, Redis-queued multi-channel notifications.
- **FR-07 Admin Control Panel:** Full moderation, seller/agent verification, category/location management, native ad approvals, commission oversight, and immutable audit logs.

## 2. Non-Functional Requirements
- **NFR-01 Security:** OWASP compliance, strict multi-tenant query scoping & Laravel Policies (zero cross-tenant IDOR), private object storage for verification docs, rate limiting, MIME/size upload validation, CSRF/XSS/SQLi protection.
- **NFR-02 Performance:** Server-rendered Blade for public SEO pages, zero N+1 queries (eager loading), Redis caching for public queries with safe invalidation (never cache private CRM responses), queued media & notifications.
- **NFR-03 SEO:** Single `<h1>` per page, semantic HTML, canonical URLs, XML sitemaps, `robots.txt`, `RealEstateListing` & `BreadcrumbList` JSON-LD, clean location/category slugs.
- **NFR-04 Accessibility & UX:** WCAG 2.2 AA, responsive 12/8/4-column grid, `prefers-reduced-motion` compliance, mobile filter modal (`ফিল্টার খুলুন`).
