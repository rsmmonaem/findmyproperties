# FindMyProperties.xyz — Security Threat Model & Checklist

Aligned with `.agents/skills/master-software-engineering-rules/SKILL.md` and OWASP ASVS.

## 1. Threat Model

| Threat | Vector | Mitigation |
|---|---|---|
| **Cross-Tenant Data Leak (IDOR)** | Org B requests `/crm/leads/{id}` belonging to Org A | Global & policy-level `organization_id` scoping (`LeadPolicy::view`), UUID/non-sequential public IDs, automated cross-tenant feature tests. |
| **Persona Privilege Escalation** | User switches `active_persona` to `admin` or unauthorized org | Strict allowlist (`buyer`, `seller`, `agent`); admin & org roles live in separate tables/guards. |
| **Private Document Exposure** | Direct URL guessing for NID / land deed uploads | Private object storage disk; MIME & magic-byte validation; max upload size; signed time-limited authorized download routes only. |
| **Lead / Contact Spam & Scraping** | Automated bots submitting enquiries or scraping seller phones | Rate limiting (`throttle:enquiry`), honeypot + Turnstile/CAPTCHA on public forms, consent & masked contact until authorized. |
| **Native Ad Click / Impression Fraud** | Repeated automated clicks draining advertiser budget | Redis deduplication window per session/IP hash, bot user-agent filtering, server-side signed ad tokens. |
| **Commission Tampering** | Unauthorized modification of `commission_ledger` | Append-only ledger, `DB::transaction()` with pessimistic locking, dual approval (Seller Org Owner / Finance Admin), immutable audit log. |
| **XSS / SQLi / CSRF / SSRF** | Unescaped Blade output, raw SQL, external image fetchers | Blade `{{ }}` escaping, Eloquent/parameterized bindings, Laravel CSRF tokens, strict URL allowlisting for any webhook/media fetch. |

## 2. Mandatory Pre-Merge Security Checklist
- [ ] All inputs validated via Laravel `FormRequest` (strict types, `max` lengths, enum rules).
- [ ] Every controller action authorized via Policy or Gate (zero reliance on hidden UI).
- [ ] Zero secrets, API keys, or `GTM_CONTAINER_ID` hardcoded in source control.
- [ ] No PII (phone, email, message) sent to GTM or analytics payloads.
- [ ] Private CRM endpoints never cached across users/organizations.
- [ ] Secure HTTP headers (`CSP`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`).
