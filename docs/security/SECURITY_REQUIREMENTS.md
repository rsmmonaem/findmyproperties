# Security Requirements — FindMyProperties.xyz

Derived from `.agents/skills/master-software-engineering-rules/SKILL.md` and Master Project Prompt Section 16.

1. **Multi-Tenant CRM Isolation (Zero Cross-Tenant IDOR):**
   - Every Seller CRM query (`leads`, `call_tasks`, `follow_up_tasks`, `appointments`, `organization_members`, `property_documents`) MUST be scoped by `organization_id` and verified via Laravel Policies.
   - Organization A must never retrieve or mutate Organization B's records. Hiding UI links is never sufficient.
2. **Persona vs. Authorization Separation:**
   - `buyer`, `seller`, and `agent` are business personas (`active_persona`). Switching personas MUST NEVER grant `is_platform_admin` or bypass organization RBAC.
3. **Authentication & Abuse Protection:**
   - Argon2id/Bcrypt password hashing, secure HTTP-only/SameSite=Lax session cookies, CSRF tokens on all state-changing routes, strict rate limiting on login, OTP, password reset, and public enquiry forms.
4. **Input Validation & Injection Prevention:**
   - FormRequests on all endpoints, parameterized Eloquent/SQL queries (zero raw unescaped SQL), Blade `{{ }}` output encoding against XSS, strict `$fillable` mass-assignment protection.
5. **Secure File Uploads & Private Storage:**
   - Validate real MIME type (`finfo`), extension allowlist, and max file size. Store KYC/title deed documents in private disk/S3 served only via signed/authorized controller endpoints.
6. **Analytics & AI Privacy:**
   - Never send PII (phone, email, messages) to GTM or analytics.
   - AI must never autonomously modify `commission_ledger`, `commission_agreements`, or send external customer messages without human approval.
7. **Secrets & Headers:**
   - Zero secrets in source code; `GTM_CONTAINER_ID` and API keys via `.env` only. Enforce CSP, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, and HSTS in production.
