# Event Dictionary — FindMyProperties.xyz

**Rules:** All events fire via first-party backend/JS tracker + configurable `GTM_CONTAINER_ID`. **Zero PII** (no phone, email, name, or message body) may ever be included in event payloads.

| Event Name | Trigger | Required Properties (Non-PII) |
|---|---|---|
| `page_view` | Any public/app page load | `route_name`, `active_persona`, `utm_*` |
| `property_view` | Property detail page view | `property_id`, `category`, `intent`, `division`, `district`, `area`, `price_bdt`, `is_verified` |
| `property_search` | Search form / API submit | `intent`, `category`, `location_slug`, `min_price`, `max_price`, `results_count` |
| `filter_applied` | Sidebar / Mobile modal filter change | `filter_key`, `filter_value`, `active_filters_count` |
| `property_saved` | Save/heart toggle | `property_id`, `action (save|unsave)` |
| `buyer_requirement_created` | Buyer submits requirement | `requirement_id`, `intent`, `category`, `area_slug`, `budget_max` |
| `contact_form_opened` | Contact Seller modal/form focus | `property_id`, `seller_type` |
| `contact_form_submitted` | Contact Seller form submit | `property_id`, `preferred_contact` |
| `lead_created` | Backend creates CRM Lead | `lead_id`, `property_id`, `organization_id`, `source` |
| `agent_profile_view` | Public agent profile view | `agent_id`, `district` |
| `seller_profile_view` | Public seller/developer profile view | `organization_id`, `org_type` |
| `listing_created` | Seller/Agent saves draft | `property_id`, `category`, `intent` |
| `listing_published` | Admin/Auto approves listing | `property_id`, `category`, `intent`, `area_slug` |
| `ad_impression` | Native ad rendered in viewport | `campaign_id`, `creative_id`, `placement`, `ad_type` |
| `ad_click` | Native ad clicked | `campaign_id`, `creative_id`, `placement`, `ad_type` |
| `registration_completed` | New account verified | `signup_persona` |
| `login_completed` | Successful authentication | `active_persona` |
| `persona_switched` | User switches active persona | `from_persona`, `to_persona` |
