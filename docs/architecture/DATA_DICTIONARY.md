# PostgreSQL Data Dictionary (Core Entities) — FindMyProperties.xyz

**Engine:** PostgreSQL 16+ with `postgis` and `pg_trgm` extensions.

## 1. Identity & Personas
- **`users`**: `id (uuid PK)`, `name`, `email (unique, nullable)`, `phone (unique)`, `password`, `signup_persona (enum: buyer|seller|agent, immutable)`, `active_persona (enum: buyer|seller|agent)`, `is_platform_admin (bool, default false)`, `email_verified_at`, `phone_verified_at`, `timestamps`.
- **`user_personas`**: `id`, `user_id (FK users)`, `persona (buyer|seller|agent)`, `status (active|suspended)`, `completion_pct (smallint)`, `activated_at`. Unique `(user_id, persona)`.
- **`persona_history`**: `id`, `user_id (FK)`, `from_persona`, `to_persona`, `action (activated|switched)`, `ip_address`, `created_at` (immutable).

## 2. Organizations & Employees (Multi-Tenant Boundary)
- **`organizations`**: `id (uuid PK)`, `owner_user_id (FK users)`, `name`, `slug (unique)`, `type (individual|agency|developer)`, `logo_path`, `verification_status (pending|verified|rejected)`, `timestamps`.
- **`organization_members`**: `id`, `organization_id (FK)`, `user_id (FK)`, `role_id (FK organization_roles)`, `status (invited|active|deactivated)`, `invited_by`, `joined_at`. Unique `(organization_id, user_id)`.
- **`organization_roles`** & **`organization_permissions`**: Tenant-scoped RBAC for CRM leads, listings, reports, and customer access.

## 3. Location Hierarchy (Bangladesh + Extensible)
- **`countries`**, **`divisions`**, **`districts`**, **`upazilas`**, **`areas`**, **`localities`**: Hierarchical foreign keys, `slug`, `name_en`, `name_bn`, `centroid (geography(Point, 4326))`.

## 4. Property Marketplace
- **`properties`** & **`property_listings`**: `id (uuid PK)`, `reference_code (unique)`, `organization_id (FK)`, `created_by_user_id (FK)`, `category_id (FK)`, `intent (buy|sell|rent|lease|roommate)`, `title`, `slug (unique)`, `asking_price (bigint)`, `currency (BDT)`, `negotiable (bool)`, `size_value (numeric)`, `size_unit (sqft|katha|decimal)`, `bedrooms`, `bathrooms`, `status (draft|pending_review|published|rejected|paused|sold|rented|expired|archived)`, `verification_status`, `location_id (FK areas)`, `geo_point (geography(Point, 4326))`, `published_at`, `expires_at`.
- **`property_attributes`**: `id`, `property_id (FK)`, `attribute_key`, `attribute_value` (or typed JSONB for category-specific specs).
- **`property_media`** & **`property_documents`**: Media stored publicly/CDN; verification deeds stored in **private** object storage.

## 5. Seller CRM, Leads & Calls
- **`leads`**: `id (uuid PK)`, `organization_id (FK, indexed)`, `property_id (FK, nullable)`, `buyer_user_id (FK, nullable)`, `assigned_employee_id (FK organization_members, nullable)`, `assigned_agent_id (FK, nullable)`, `customer_name`, `customer_phone`, `customer_email`, `message`, `preferred_contact`, `source`, `stage_id (FK crm_pipeline_stages)`, `priority (low|medium|high|urgent)`, `next_follow_up_at`, `last_contacted_at`, `timestamps`. Composite index `(organization_id, stage_id, assigned_employee_id)`.
- **`lead_activities`**: Immutable timeline (`id`, `lead_id`, `actor_user_id`, `type`, `payload (jsonb)`, `created_at`).
- **`call_tasks`**: `id`, `organization_id (FK)`, `lead_id (FK)`, `assigned_employee_id (FK)`, `scheduled_at`, `status (scheduled|completed|missed|cancelled)`, `outcome`, `duration_seconds`, `notes`, `next_action`, `completed_at`.
- **`follow_up_tasks`** & **`appointments`**: Linked to `lead_id` and `organization_id`.

## 6. Agent Network, Deals & Commission Ledger
- **`seller_agent_relationships`** & **`commission_agreements`**: `id`, `agent_user_id (FK)`, `organization_id (FK)`, `agreement_type (percentage|fixed)`, `rate_or_amount (numeric)`, `starts_at`, `ends_at`, `status (pending|active|expired|terminated)`.
- **`deals`**: `id`, `property_id (FK)`, `organization_id (FK)`, `buyer_user_id (FK)`, `transaction_amount (bigint)`, `status (open|negotiation|completed|cancelled)`, `closed_at`.
- **`commission_ledger`**: Immutable financial ledger (`id`, `deal_id`, `agreement_id`, `agent_user_id`, `entry_type (accrual|adjustment|refund|payout)`, `amount (numeric)`, `status (pending|approved|paid|cancelled)`, `approved_by`, `created_at`).

## 7. Internal Native Advertising & Platform
- **`ad_campaigns`**, **`ad_creatives`**, **`ad_placements`**, **`ad_targeting_rules`**: Internal-only inventory (`featured_property`, `sponsored_property`, `promoted_seller`, `sponsored_agent`, `buyer_requirement_promo`).
- **`ad_impressions`** & **`ad_clicks`**: Deduplicated by session/IP fingerprint window to prevent repeat fraud.
- **`analytics_events`**, **`consent_records`**, **`audit_logs`**, **`security_events`**.

## 8. Super Admin Control Tower & Transaction Governance
- **`admin_roles`**, **`admin_permissions`**, **`admin_role_permissions`**, **`admin_user_roles`**: Granular platform governance roles (`Super Admin`, `Platform Admin`, `Finance Admin`, `Moderation Admin`, `Ad Manager`, `Support Admin`, `Analytics Viewer`).
- **`user_status_history`** & **`user_restrictions`**: Immutable account status transitions (`pending_verification`, `active`, `suspended`, `blocked`, `deactivated`, `deletion_requested`), block reasons, expiry, and session revocation tracking.
- **`business_transactions`**, **`financial_ledger_entries`**, **`transaction_reversals`**, **`idempotency_records`**: Atomic double-entry/append-only financial ledger with linked business-level reversals (never deleting committed transactions).
- **`platform_settings`**, **`setting_versions`**, **`feature_flags`**, **`dashboard_widgets`**: Versioned dynamic platform configuration, safe non-secret settings, feature toggles, and Super Admin widget layout registry.
- **`gtm_configurations`** & **`gtm_configuration_versions`**: Dedicated GTM container ID, environment (`local|staging|production`), consent rules, and versioned audit history.

