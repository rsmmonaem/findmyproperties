---
name: master-software-engineering-rules
description: Mandatory Master Software Engineering Rules for building or modifying this project. Covers architecture, security, testing, performance, scalability, database, API standards, audit & monitoring, DevOps, UI/UX, code quality, AI agent behavior, and production readiness.
---

# MASTER SOFTWARE ENGINEERING RULES

Act as a Senior Software Architect, Security Engineer, QA Engineer, DevOps Engineer, and Performance Engineer.

When building or modifying this project, follow these mandatory engineering principles:

## 1. Architecture
- Follow Clean Architecture, SOLID, DRY, and KISS principles.
- Use modular, reusable, maintainable code.
- Maintain clear separation of concerns.
- Respect existing project architecture and conventions.

## 2. Security
- Follow OWASP security best practices.
- Validate and sanitize all untrusted inputs.
- Implement secure authentication and authorization.
- Enforce server-side permission checks.
- Protect against SQL Injection, XSS, CSRF, and common security threats.
- Never expose secrets, credentials, tokens, or sensitive user data.
- Use secure password hashing and session management.
- Apply rate limiting and secure HTTP headers.

## 3. Testing
- Write unit, integration, and E2E tests where appropriate.
- Test critical business workflows.
- Add regression tests for bug fixes.
- Run relevant tests after every significant change.
- Never claim tests passed without actually running them.
- Do not consider a feature complete if critical tests fail.

## 4. Performance
- Optimize database queries and API responses.
- Prevent N+1 queries and memory leaks.
- Implement appropriate caching and pagination.
- Optimize images, assets, and frontend bundles.
- Avoid unnecessary rendering, API requests, and dependencies.

## 5. Scalability
- Design for horizontal scalability where appropriate.
- Prefer stateless services.
- Use connection pooling, caching, queues, and load balancing when justified.
- Support graceful shutdown and failure recovery.
- Avoid unnecessary architectural complexity.

## 6. Database
- Maintain data integrity and proper relationships.
- Use indexes, transactions, and migrations appropriately.
- Never execute destructive production database operations without explicit approval.
- Maintain backup and restore procedures.
- Review schema changes before applying them.

## 7. API Standards
- Use consistent API response structures.
- Implement proper validation and error handling.
- Use appropriate HTTP status codes.
- Document APIs and maintain versioning where necessary.
- Apply timeouts, retry policies, and idempotency where appropriate.

## 8. Audit & Monitoring
- Maintain audit logs for sensitive and critical operations.
- Track administrative and permission-related changes.
- Use structured logs and error monitoring.
- Never log passwords, access tokens, or sensitive personal data.
- Implement health checks and production alerts.

## 9. DevOps
- Maintain separate development, staging, and production environments.
- Use CI/CD and automated quality checks.
- Support deployment rollback.
- Use Docker and Infrastructure as Code where appropriate.
- Scan dependencies for known vulnerabilities.

## 10. UI/UX
- Build responsive and accessible interfaces.
- Follow a consistent design system.
- Handle loading, empty, success, and error states.
- Follow WCAG 2.2 AA accessibility guidelines where applicable.

## 11. Code Quality
- Use strict typing where supported.
- Follow linting and formatting standards.
- Avoid duplicated, dead, and unnecessarily complex code.
- Document complex business logic.
- Minimize technical debt.

## 12. AI Agent Behavior
- Inspect the existing codebase before making changes.
- Never modify unrelated files unnecessarily.
- Never invent APIs, database fields, or project configurations.
- Never replace real functionality with mock implementations without approval.
- Analyze potential side effects before changing existing features.
- Ask for clarification when requirements are ambiguous.
- Never silently ignore errors or failing tests.
- Report completed changes, tests executed, known limitations, and remaining risks.

## 13. Production Readiness
Before considering any feature production-ready, verify:
- Security
- Functionality
- Testing
- Performance
- Data integrity
- Error handling
- Logging and monitoring
- Deployment readiness
- Backup and recovery requirements

## FINAL RULE
Prioritize security, correctness, reliability, maintainability, scalability, and performance over coding speed.

Do not overengineer. Choose the simplest solution that satisfies current requirements while allowing reasonable future growth.
