# FindMyProperties.xyz — User Personas & Journeys

## 1. Multi-Persona Architecture Principle
Every user registers with one account and an immutable `signup_persona` (`buyer`, `seller`, or `agent`). They can activate additional personas (`available_personas`) and switch `active_persona` at any time via the header Persona Switcher without losing history or gaining admin privileges.

## 2. Core Personas

| Persona | Primary Goals | Key Modules |
|---|---|---|
| **Buyer / Renter** | Discover verified properties in Dhaka/BD, compare prices, save favourites, publish requirements, contact sellers safely. | Public Marketplace, Saved Properties & Alerts, Buyer Requirements, Contact Seller. |
| **Individual Seller** | List a flat/plot directly without broker spam, track enquiries, schedule callbacks. | Post Property Wizard, Seller CRM (Personal Org), Call Console. |
| **Developer / Real Estate Co.** | Manage large project inventory, assign leads to sales teams, track employee KPIs, run native featured ads. | Organization & Employee Management, Lead Pipeline (Table/Kanban), Native Ads, Analytics. |
| **Agent / Broker** | Manage private buyer/seller clients, match buyer requirements to inventory, sign seller commission agreements, track payouts. | Agent CRM, Customer Management, Property Matching, Deals & Commission Ledger. |
| **Platform Admin / Moderator** | Verify sellers/agents, approve listings & native ads, oversee commissions, monitor audit/security logs. | Admin Control Panel, Moderation Queue, Audit & Security Logs. |

## 3. Key User Journeys
1. **Buyer Enquiry → Seller CRM Lead:** Buyer searches Uttara 3-bed → opens Property Detail → submits Contact Seller form (consent checked) → backend validates & creates Lead with UTM attribution → Seller CRM receives realtime notification → assigned sales employee sees lead in `Today's Calls` → logs call outcome & schedules site visit.
2. **Persona Expansion:** User signs up as `Buyer` (`signup_persona = buyer`) → later clicks "Switch to Seller" → completes Seller onboarding → publishes property while retaining saved homes & buyer alerts.
3. **Agent Requirement Match → Commission:** Buyer publishes requirement (Uttara, ৳80L–1Cr) → Agent discovers anonymized match → proposes verified Seller property under active `1%` Seller-Agent Agreement → Deal closes (`৳10,000,000`) → `৳100,000` Commission entry created as `Pending` → Seller/Admin approves → marked `Paid` in immutable ledger.
