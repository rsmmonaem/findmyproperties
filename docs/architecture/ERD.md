# FindMyProperties.xyz — PostgreSQL Database ERD

## 1. Domain Entity Relationship Overview

```
[users] 1---* [user_personas]
   |---1 [user_profiles]
   |---* [persona_history]
   |---* [organization_members] *---1 [organizations]
                                           |---* [properties]
                                           |---* [leads]
                                           |---* [seller_agent_relationships]
                                           |---* [ad_campaigns]

[divisions] 1--* [districts] 1--* [upazilas] 1--* [areas] 1--* [localities]
                                                                 |
[properties] ---1 [property_locations (PostGIS geography point)]
   |---* [property_media]
   |---* [property_attributes (JSONB / EAV)]
   |---* [listing_status_history]
   |---* [leads]

[leads] *---1 [organizations]
   |---* [lead_activities] (immutable)
   |---* [call_tasks] (status, scheduled_at, completed_at, outcome)
   |---* [appointments]
   |---1 [lead_attributions] (utm_*, first_touch, last_touch)

[agent_profiles] 1---* [agent_customers]
   |---* [seller_agent_relationships] 1---* [commission_agreements]
   |---* [deals] 1---* [commission_ledger] (immutable financial entries)
```

## 2. Key Database Engineering Rules
1. **Strict Foreign Keys & Constraints:** Every tenant-owned table (`leads`, `call_tasks`, `organization_members`, `ad_campaigns`) includes `organization_id` with composite indexes `(organization_id, status, created_at)`.
2. **PostGIS:** `property_locations.coordinates` uses `GEOGRAPHY(Point, 4326)` with a `GIST` index for radius/bounding-box queries.
3. **Full-Text Search:** `properties.search_vector` (`TSVECTOR` with `GIN` index) combines title, area, and category for fast keyword search.
4. **Immutable Ledgers:** `persona_history`, `lead_activities`, `listing_status_history`, `commission_ledger`, and `audit_logs` are append-only (no destructive updates).
5. **Private vs Public Data:** `user_verifications` and `property_documents` store private storage keys, never public URLs.
