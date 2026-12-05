# User Journey Maps — FindMyProperties.xyz

## Journey 1: Buyer Discovery → Enquiry → CRM Lead
1. Buyer lands on `/` or `/properties` (SEO-rendered Blade) → uses Search Console or Mobile Filter Modal (`ফিল্টার খুলুন`).
2. Filters by Intent (`Buy`), Location (`Gulshan 2`), Category (`Apartment/Flat`), Budget (`৳1.5Cr–3.5Cr`), Verified Only.
3. Opens Property Detail (`/properties/{slug}`) → inspects gallery, floor plan, PostGIS map, specs.
4. Submits "Contact Seller" form (Name, Phone, Email, Message, Preferred Contact, Consent).
5. **System:** Validates input, prevents duplicate lead spam, creates `Lead` in Seller's Organization CRM, fires `lead_created` event, dispatches queued Web/Email notification to Seller & assigned employee.

## Journey 2: Multi-Persona Switching (Buyer → Seller → Agent)
1. User registers as `Buyer` (`signup_persona = 'buyer'`, `active_persona = 'buyer'`).
2. Later clicks Persona Switcher → **Switch to Seller** → completes Seller/Organization onboarding → `available_personas` adds `'seller'`, `persona_history` logs activation; `signup_persona` remains `'buyer'`.
3. Later activates **Agent** mode → completes Agent profile & verification → can switch seamlessly between `Buyer`, `Seller`, and `Agent` without losing any saved homes, listings, or leads.

## Journey 3: Seller Employee Call & Follow-up Workflow
1. Sales Executive logs into Seller CRM → opens **Today's Calls** tab.
2. Calls Lead → logs Call Outcome (`Interested`, duration `4m 20s`, notes) and schedules Property Visit for tomorrow.
3. Lead status transitions `New` → `Property Visit Scheduled` in immutable `lead_activities` timeline; notification/reminder queued in Redis.

## Journey 4: Agent Matching → Deal → Commission Ledger
1. Buyer publishes Requirement (`3 Bed, Uttara, ৳80L–1Cr`).
2. Agent discovers requirement (contact masked until permitted) → Matching Engine scores `94% Match` with Seller's Uttara flat.
3. Seller & Agent have active `CommissionAgreement` (`1%`).
4. Deal closes at `৳10,000,000` → `Deal` marked Completed → `CommissionLedger` creates `Pending` entry for `৳100,000` → Seller/Admin approves → marked `Paid` with immutable audit trail.
