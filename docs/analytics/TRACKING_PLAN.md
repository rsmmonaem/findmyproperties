# FindMyProperties.xyz — Analytics, Attribution & GTM Plan

## 1. Environment-Driven GTM Integration
- `GTM_CONTAINER_ID=` configured in `.env` (never hardcoded). Loaded conditionally only when non-empty and user consent permits.

## 2. First-Party Event Dictionary (Zero PII)
| Event Name | Trigger | Non-PII Payload |
|---|---|---|
| `page_view` | Route load | `page_type`, `persona`, `division`, `area` |
| `property_view` | Property detail load | `property_id`, `category`, `intent`, `price_band`, `area` |
| `property_search` | Search submitted | `intent`, `category`, `area`, `result_count` |
| `filter_applied` | Filter console applied | `filter_keys`, `intent` |
| `property_saved` | Heart/Save clicked | `property_id`, `category` |
| `buyer_requirement_created` | Requirement published | `intent`, `category`, `area`, `budget_band` |
| `contact_form_opened` | Contact seller modal opened | `property_id` |
| `contact_form_submitted` / `lead_created` | Enquiry saved | `property_id`, `lead_id`, `source` |
| `ad_impression` / `ad_click` | Native ad viewed/clicked | `campaign_id`, `placement`, `ad_type` |
| `registration_completed` / `login_completed` | Auth success | `signup_persona` |
| `persona_switched` | Header switcher used | `from_persona`, `to_persona` |

## 3. Attribution & Geo Analytics
- Captures `utm_source`, `utm_medium`, `utm_campaign`, `utm_content`, `referrer`, `landing_page`, `first_touch`, `last_touch`, `session_id` on `tracking_sessions` and `lead_attributions`.
- Geographic dashboards use selected property locations + coarse IP-derived Division/District only (no GPS without explicit consent).
