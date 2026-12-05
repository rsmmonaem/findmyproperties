# PROJECT.md — FindMyProperties.xyz

**Project:** FindMyProperties (`https://findmyproperties.xyz`)  
**Type:** Real Estate Marketplace + Multi-Tenant Seller CRM + Agent/Broker Network + Internal Native Advertising + AI & Analytics  
**Market:** Bangladesh (Dhaka, Chattogram, Sylhet, Cox's Bazar, nationwide)  
**Stack:** Laravel 13 (PHP 8.3+), PostgreSQL (+ PostGIS), Redis, Laravel Blade, Alpine.js, Vite, Tailwind CSS  
**Architecture:** Modular Monolith (`app/Modules/*`)

## Core Non-Negotiables
1. **100% Independent Brand:** All UI, metadata, and code use `FindMyProperties` / `findmyproperties.xyz`. Zero `bdHousing` branding or third-party Google AdSense.
2. **Multi-Persona Single Account:** Users switch between `Buyer`, `Seller`, and `Agent` while preserving `signup_persona` immutably and keeping platform `admin` / org RBAC strictly separate.
3. **Strict Multi-Tenant CRM Isolation:** Organization A can never access Organization B's leads, calls, employees, or private documents.
4. **Design Fidelity (Strict Rule):**
   - **Public Marketplace (`Home Page` & `Listing Page`):** MUST match `Design/Home Page/code.html` and `Design/listing page/code.html` **exact same-to-same** (layout, colors, typography, spacing, header, footer, mobile `"ফিল্টার খুলুন"` modal)—converted into dynamic Laravel Blade + Alpine.js views with zero visual deviations.
   - **Admin Panel & CRM Dashboards:** Use a clean, modern **shadcn-inspired** component architecture harmonized with the FindMyProperties design tokens (`#00A859`, `#F2A900`, `#E01E26`, `#F8F9FC`, `#FFFFFF`, `Plus Jakarta Sans` + `Inter`).
