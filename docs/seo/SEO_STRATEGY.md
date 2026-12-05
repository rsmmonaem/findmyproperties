# FindMyProperties.xyz — SEO & Performance Strategy

## 1. Technical SEO (SSR Laravel Blade)
- **Clean URLs:**
  - Property: `/property/{division}/{area}/{slug}-{ref}`
  - Location + Intent: `/{intent}/{division}/{area}` (e.g., `/buy/dhaka/gulshan`, `/rent/dhaka/uttara`)
  - Category + Location: `/{intent}/{category}/{division}/{area}`
- **Canonical & Indexing Rules:**
  - Canonical URLs on all public pages.
  - Multi-parameter filter combinations (`?min_price=...&beds=...&sort=...`) emit `noindex, follow` and canonicalize to the parent location/category page to prevent index bloat.
- **Structured Data (JSON-LD):** `RealEstateListing`, `Residence` / `Apartment`, `BreadcrumbList`, and `Organization` schemas.
- **Sitemaps & Robots:** Dynamic chunked XML sitemaps (`/sitemap-properties.xml`, `/sitemap-locations.xml`) queued via Redis; `robots.txt` blocks `/crm/`, `/admin/`, `/agent/`.

## 2. Performance Targets
- **Public Marketplace:** Redis page/fragment caching with tag-based invalidation on listing publish/update; WebP responsive `srcset` images; native `loading="lazy"` below the fold.
- **Database:** Zero N+1 queries (strict `Model::preventLazyLoading()` in local/CI); PostgreSQL `GIN` full-text & `GIST` PostGIS indexes.
