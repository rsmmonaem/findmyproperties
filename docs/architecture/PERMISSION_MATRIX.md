# FindMyProperties.xyz — Permission Matrix

## 1. Critical Separation: Business Persona vs Authorization Role
- **Business Personas (`Buyer`, `Seller`, `Agent`):** Control workspace context and marketplace capabilities. Switching to `Seller` or `Agent` **never** grants Admin or another Organization's permissions.
- **Organization Roles (`Org Owner`, `Org Manager`, `Sales Executive`, `Viewer`):** Scoped strictly to `organization_id` via backend Laravel Policies.
- **Platform Roles (`Super Admin`, `Moderator`, `Finance Admin`):** Separate admin guard/role check with mandatory 2FA and audit logging.

## 2. Access Matrix

| Resource / Action | Buyer | Org Owner | Org Sales Exec | Agent | Platform Admin |
|---|---|---|---|---|---|
| Browse / Search Public Listings | Allow | Allow | Allow | Allow | Allow |
| Save Property / Post Requirement | Allow | Allow (if Buyer active) | Allow (if Buyer active) | Allow (if Buyer active) | Read-only |
| Publish Property | Deny | Allow (Own Org) | If permitted | If Seller-authorized | Moderate |
| View Org Leads | Deny | Allow (Own Org) | Assigned / Permitted Only | Referred Only | Audited View |
| Reassign Org Leads | Deny | Allow (Own Org) | Deny | Deny | Audited Override |
| Log Calls / Follow-ups | Deny | Allow (Own Org) | Assigned Leads | Own Clients | Deny |
| Manage Org Employees | Deny | Allow (Own Org) | Deny | Deny | Suspend Only |
| View Agent Private Customers | Deny | Deny | Deny | Own Only | Audited View |
| Create Commission Agreement | Deny | Allow (Own Org) | Deny | Propose Only | Oversight |
| Approve / Pay Commission | Deny | Approve (Own Org) | Deny | View Only | Approve / Audit |
| Approve Native Ads / Listings | Deny | Deny | Deny | Deny | Allow |
