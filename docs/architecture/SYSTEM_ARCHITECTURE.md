# FindMyProperties.xyz — System & Modular Architecture

## 1. Architectural Style: Modular Monolith
Built on **Laravel 13 (PHP 8.3+)** as a clean **Modular Monolith** under `app/Modules/<ModuleName>/`, enforcing domain isolation while sharing transactional PostgreSQL integrity and Redis queues/cache.

```
app/
  Modules/
    Identity/           # Auth, sessions, OTP, verification
    Personas/           # signup_persona, active_persona, switching
    Organizations/      # Multi-tenant seller orgs, members, roles, invites
    Marketplace/        # Properties, listings, categories, attributes, media
    Search/             # Full-text + PostGIS geo search, saved searches
    Verification/       # Seller, agent, and deed verification workflows
    BuyerRequirements/  # Buyer criteria & privacy controls
    SavedAlerts/        # Saved properties & alert jobs
    SellerCrm/          # Seller dashboard & KPI aggregations
    Leads/              # Lead capture, deduplication, pipelines, assignment
    CallsFollowups/     # Today/Pending/Overdue calls, appointments, notes
    Agents/             # Agent profiles, private customers, seller agreements
    Matching/           # Requirement-to-property scoring engine
    DealsCommissions/   # Deal pipeline, commission calculator, ledger
    NativeAds/          # Campaigns, creatives, placements, impressions/clicks
    Notifications/      # In-app, web push, email, SMS, WhatsApp (Redis)
    Analytics/          # First-party events, attribution, GTM bridge
    AiAssistant/        # Configurable provider interface + audit logs
    Billing/            # Subscriptions, packages, payments
    Admin/              # Moderation, taxonomy, platform oversight
    Seo/                # Slugs, sitemaps, JSON-LD, location landing pages
    AuditSecurity/      # Immutable audit logs, security events
```

## 2. Layering Inside Each Module
- `Http/Controllers` (Web Blade + API JSON) & `Http/Requests` (strict validation)
- `Services/` (transactional business logic, `DB::transaction()`)
- `Policies/` (backend authorization & tenant boundary enforcement)
- `Models/` & `Scopes/` (e.g., `OrganizationScoped` global/explicit scopes)
- `Events/`, `Listeners/`, `Jobs/` (Redis-queued async side effects)

## 3. Infrastructure Stack
- **Database:** PostgreSQL 16+ with `postgis` extension & `pg_trgm` / `tsvector` full-text search.
- **Cache & Queues:** Redis 7+ (separate DBs/prefixes for public cache, sessions, Horizon/queues, rate limiting).
- **Frontend:** Server-rendered Laravel Blade + Alpine.js + Tailwind CSS + Vite + Motion (`motion`).
- **Storage:** Private S3-compatible/local disk for verification deeds/NIDs (signed temporary URLs only); public CDN disk for optimized WebP property photos.
