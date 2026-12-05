# Pre-Merge Security Checklist — FindMyProperties.xyz

- [ ] **Tenant Scoping:** Every CRM/Organization controller uses Policy authorization + `organization_id` scope.
- [ ] **IDOR Tests:** Automated security tests verify User in Org A receives `403`/`404` when accessing Org B's leads, calls, notes, or documents.
- [ ] **Persona Guard:** Persona switching tests confirm `is_platform_admin` cannot be escalated via persona endpoints.
- [ ] **Validation & Mass Assignment:** All requests use `FormRequest`; no `Model::create($request->all())`.
- [ ] **XSS & CSRF:** No unescaped `{!! !!}` on user-generated content; CSRF active on all web forms.
- [ ] **File Uploads:** MIME + size validated; private docs stored outside `public/`.
- [ ] **Rate Limiting:** Auth, OTP, and Enquiry endpoints protected by `throttle:` middleware.
- [ ] **Financial Integrity:** Commission ledger entries are append-only; no silent updates/deletes; AI cannot mutate financial tables.
- [ ] **Audit Logging:** Admin actions, role changes, lead reassignments, and commission approvals write to `audit_logs`.
- [ ] **No Secrets / No PII Leaks:** `.env` excluded from Git; analytics payloads scrubbed of phone/email/messages.
