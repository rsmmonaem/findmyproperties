# Modular Architecture — FindMyProperties.xyz

**Pattern:** Modular Monolith on **Laravel 13 (PHP 8.3+)**  
**Namespace Root:** `app/Modules/<ModuleName>/`

Each module owns its **Domain Models**, **Services**, **Policies**, **FormRequests**, **Events/Listeners**, **Jobs**, and **Resources**, communicating across boundaries via well-defined Service contracts and Domain Events.

## 25 Domain Modules

1. **IdentityAuth (`IdentityAuth`)** — Registration, login, session management, OTP/rate-limiting, password reset.
2. **Personas (`Personas`)** — `signup_persona` (immutable), `active_persona`, `available_personas`, `persona_activation_history`, role switcher.
3. **Organizations (`Organizations`)** — Multi-tenant Seller organizations (Individual, Agency, Developer), verification docs, profile.
4. **Marketplace (`Marketplace`)** — Properties, listings lifecycle (`Draft` → `Published` → `Sold/Rented/Archived`), configurable attributes, media.
5. **Search (`Search`)** — PostgreSQL full-text + PostGIS spatial search, multi-facet filtering, shareable URLs, Redis query caching.
6. **Verification (`Verification`)** — Title deed/RAJUK checks, seller/agent KYC, duplicate listing detection.
7. **BuyerRequirements (`BuyerRequirements`)** — Buyer requirement publishing, privacy controls, discovery.
8. **SavedAlerts (`SavedAlerts`)** — Saved properties, saved searches, automated match alerts.
9. **SellerCrm (`SellerCrm`)** — Seller dashboard metrics, pipeline configuration, CRM reporting.
10. **Leads (`Leads`)** — Enquiry → Lead capture, deduplication, attribution, pipeline stages, Kanban/Table, immutable `lead_activities`.
11. **CallsFollowups (`CallsFollowups`)** — `Today's`, `Pending`, `Tomorrow's`, `Scheduled`, `Overdue`, `Completed`, `Missed` calls, appointments, tasks.
12. **Employees (`Employees`)** — Invitations, org roles, granular CRM/listing/customer/report permissions, tenant scoping.
13. **Agents (`Agents`)** — Agent profiles, verification, Seller-Agent relationship agreements.
14. **AgentCustomers (`AgentCustomers`)** — Private agent buyer/seller customer records with explicit sharing boundaries.
15. **Matching (`Matching`)** — Explainable scoring engine matching Buyer Requirements ↔ Published Properties ↔ Agent Inventory.
16. **Deals (`Deals`)** — Deal pipeline, deal participants, closing verification.
17. **Commissions (`Commissions`)** — Configurable fixed/percentage/deal-based calculation, auditable `commission_ledger`, approvals, payouts, adjustments.
18. **NativeAds (`NativeAds`)** — Internal-only advertisers, campaigns, creatives, placements, geo/category targeting, fraud-safe impressions/clicks, billing.
19. **Notifications (`Notifications`)** — Redis-queued, idempotent multi-channel delivery (In-app, Realtime, Email, SMS, WhatsApp) + user preferences.
20. **Analytics (`Analytics`)** — First-party event tracking, UTM attribution, coarse geo analytics, configurable `GTM_CONTAINER_ID`, consent management.
21. **AiAssistant (`AiAssistant`)** — Provider-abstracted AI services (search, matching, lead summaries, call scripts) with cost caps & human-in-the-loop approval.
22. **Billing (`Billing`)** — Seller CRM plans, employee seat plans, Agent Pro, Native Ad billing, subscriptions, payments.
23. **Admin (`Admin`)** — Platform moderation, verification queues, taxonomy & location management, commission oversight.
24. **SeoContent (`SeoContent`)** — Location/category landing pages, canonicals, XML sitemaps, `robots.txt`, JSON-LD structured data, redirects.
25. **AuditSecurity (`AuditSecurity`)** — Immutable audit logs, security event monitoring, tenant boundary enforcement.
