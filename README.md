# FindMyProperties.xyz — Real Estate Marketplace, Multi-Tenant CRM, Agent Network & Native Ad Platform

**Live Production:** [https://findmyproperties.xyz](https://findmyproperties.xyz)  
**Stack:** Laravel 13 (PHP 8.3/8.5) · PostgreSQL 15/16 (+ PostGIS / `pg_trgm`) · Redis · Laravel Blade · Alpine.js · Vite · Tailwind CSS v4 · Chart.js

FindMyProperties.xyz is a complete Bangladesh-first real estate business ecosystem built as a **Modular Monolith** (`app/Modules/*`). Beyond public property discovery, it unifies a multi-persona user system, a tenant-isolated Seller CRM with call/follow-up management, an Agent & Broker matching + commission ledger workspace, an internal native advertising engine (zero third-party ad networks), first-party PII-scrubbed analytics, and a Super Admin Control Tower.

---

## Core Ecosystem Modules

### 1. Public Marketplace & SEO (`Marketplace`, `Search`, `SeoContent`, `SavedAlerts`)
- **Bilingual Discovery (EN/BN):** Categorized Buy, For Sale, For Rent, Commercial, Land/Plot, and Roommates navigation with 3-column hover mega-menus.
- **Responsive Search & Mobile Filter Modal:** Desktop sticky filter sidebar and a mobile-first **"ফিল্টার খুলুন"** full-screen filter modal.
- **5-Level Bangladesh Location Hierarchy:** Division → District → Upazila/Thana → Area → Locality/Mouza, with PostGIS spatial radius (`ST_DWithin`) and Haversine fallback.
- **Property Detail & Lead Capture:** Gallery with Floor Plan & Video Tour tabs, architectural specification matrix, saved/report actions, `RealEstateListing` + `BreadcrumbList` JSON-LD, dynamic `/sitemap.xml`, and `/robots.txt`. Every property enquiry automatically creates a CRM `Lead`.

### 2. Multi-Persona User System (`IdentityAuth`, `Personas`)
- **Single Account, Multiple Identities:** Users register with an immutable `signup_persona` (`buyer`, `seller`, or `agent`) and can seamlessly activate/switch `active_persona` without losing saved properties, listings, or CRM history.
- **Strict Privilege Separation:** Business personas never grant platform admin (`is_platform_admin`) or bypass organization RBAC.
- **Email Delivery & Audit Tracking:** Registration/verification and login alerts send via SMTP (`info@findmyproperties.xyz`) and record `email.sent` / `email.failed` / `email.skipped` in `audit_logs`.

### 3. Multi-Tenant Seller CRM (`Organizations`, `SellerCrm`, `Leads`, `CallsFollowups`, `Employees`)
- **Strict Tenant Isolation:** Enforced at query and Laravel Policy level (`organization_id`) so Organization A can never access Organization B's leads, calls, employees, or documents.
- **Lead Pipeline:** Table & Kanban views, priority levels, reassignment with immutable `lead_activities` timeline.
- **7-Tab Call Console:** `Today's`, `Pending`, `Tomorrow's`, `Scheduled`, `Overdue`, `Completed`, and `Missed` calls, plus appointments and follow-up tasks.
- **Server-Side WebP Image Pipeline (`ImageOptimizationService`):** Accepts uploads up to 20 MB, fixes EXIF orientation, resizes to `1600px` WebP + `640px` WebP thumbnails, and serves with lazy loading (`loading="lazy"`, `decoding="async"`), SVG fallback, and long-lived browser cache headers.

### 4. Agent & Broker Network (`Agents`, `AgentCustomers`, `BuyerRequirements`, `Matching`, `Deals`, `Commissions`)
- **Private Agent CRM:** Isolated client records per agent (`AgentCustomerPolicy`).
- **Smart Requirement Matching:** Explainable scoring engine (`MatchingService`) matching published Buyer Requirements against verified property inventory.
- **Deals & Append-Only Commission Ledger:** Configurable percentage/fixed Seller-Agent agreements and immutable `commission_ledger` accruals and payouts.

### 5. Internal Native Advertising (`NativeAds`)
- **100% Internal Inventory:** `Featured Property`, `Sponsored Property`, `Promoted Seller`, `Sponsored Agent`, and `Buyer Requirement Promo`—clearly labelled, with zero Google AdSense.
- **Fraud-Protected Tracking:** 15-minute session/IP deduplication window on `POST /ads/impression` and `GET /ads/click/{creative}`.

### 6. Super Admin Control Tower (`Admin`, `Billing`, `Analytics`, `AiAssistant`, `AuditSecurity`)
- **Platform Intelligence Dashboard (`/admin/dashboard`):** Global date presets (`Asia/Dhaka`), organization/category/persona filters, dynamic **Chart.js** visualizations, operational progress bars, PostgreSQL/Redis/Queue health telemetry, and CSV export.
- **Transaction Governance & Reversals (`/admin/transactions`):** Atomic `DB::transaction()` + `IdempotencyRecord` + double-entry `financial_ledger_entries` + linked `transaction_reversals` (never deleting committed transactions).
- **User Status & Session Revocation (`/admin/users`):** Edit user profiles, versioned **Terms of Use**, and `active` / `suspended` / `blocked` / `deactivated` controls that immediately revoke active sessions.
- **Dynamic Global Settings & GTM Center (`/admin/settings`, `/admin/gtm`):** Versioned settings (script/PHP tag injection blocked), feature flags, and environment-scoped `GTM-XXXXXXX` validation.

---

## Architecture & Directory Layout

```text
app/
├── Console/Commands/        # fmp:import-wp-agents native WordPress/Houzez importer
├── Http/Middleware/         # SecurityHeadersMiddleware
├── Models/                  # 50+ PostgreSQL Eloquent models & AppendOnly concern
└── Modules/                 # 25 isolated domain modules (Controllers, Services, Policies, Requests)
database/
├── migrations/              # Normalized PostgreSQL 15/16 + PostGIS/pg_trgm schema
└── seeders/                 # Bangladesh locations, taxonomy, demo ecosystem & Control Tower
docs/                        # PRD, ERD, Data Dictionary, Threat Model, Design Audit, Marketing & Deployment
resources/views/
├── home.blade.php           # Public homepage
├── listings/                # Explorer, Property Detail, Saved, Buyer Requirements
├── crm/                     # Multi-tenant Seller CRM & Call Console
├── agent/                   # Agent CRM, Matching, Agreements & Commission Ledger
└── admin/                   # Super Admin Control Tower (shadcn-harmonized)
```

---

## Local Setup

```bash
# 1. Install PHP & JS dependencies
composer install
npm install && npm run build

# 2. Configure environment
cp .env.example .env
php artisan key:generate
# Set DB_CONNECTION=pgsql, PostgreSQL credentials, CACHE_STORE=redis, QUEUE_CONNECTION=redis, REDIS_CLIENT=predis

# 3. Migrate & seed PostgreSQL
php artisan storage:link
php artisan migrate --seed

# 4. (Optional) Import audited WordPress/Houzez agents & listings
php artisan fmp:import-wp-agents

# 5. Run automated tests
php artisan test
```

## Demo Accounts (Seeded Password: `password`)
| Role | Email | Workspace |
|---|---|---|
| **Platform Super Admin** | `admin@findmyproperties.xyz` | `/admin/dashboard` |
| **Seller CRM Owner** | `seller@findmyproperties.xyz` | `/crm/dashboard` |
| **Sales Employee** | `employee@findmyproperties.xyz` | `/crm/leads` |
| **Agent / Broker** | `agent@findmyproperties.xyz` | `/agent/dashboard` |
| **Buyer** | `buyer@findmyproperties.xyz` | `/buyer/dashboard` |

---

## Documentation
- [Product Requirements (PRD)](docs/product/PRD.md)
- [PostgreSQL ERD & Data Dictionary](docs/architecture/DATA_DICTIONARY.md)
- [Security Requirements & Threat Model](docs/security/SECURITY_REQUIREMENTS.md)
- [Production Deployment & Backup Guide](docs/deployment/DEPLOYMENT_GUIDE.md)
