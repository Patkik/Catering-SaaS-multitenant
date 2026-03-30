# Phase 03: Runtime Tenant Resolution and DB Switching

## Objective
Guarantee request-scoped tenant resolution and correct database switching before tenant business logic executes.

## In Scope
- Domain/subdomain tenant identification middleware
- Tenant DB connection switching at runtime
- Queue/job tenant context propagation

## Out of Scope
- Role policy matrix expansion
- Billing features

## Deliverables
- Stable tenant identification middleware chain
- DB connection switch guardrails
- Job context rehydration patterns

## Detailed Task Breakdown
- [ ] Ensure resolver executes before auth and controller middleware
- [ ] Switch DB connection based on resolved tenant
- [ ] Reset connection after request lifecycle
- [ ] Rehydrate tenant context for queued jobs/events
- [ ] Add fallback behavior for unknown tenant host
- [ ] Add observability logs for tenant switch events

## Central App Workstream
- Domain validation and tenant status checks
- Controlled fallback for suspended/unknown tenants

## Tenant App Workstream
- Execute all data operations only on active tenant DB
- Avoid cross-tenant connection reuse

## API/Route Impact Notes
- Tenant routes must include resolver middleware globally
- Central routes must bypass tenant DB switching

## Data Model Impact Notes
- No major schema changes, but central `domains` must stay authoritative

## Security and Tenancy Risk Checklist
- [ ] Unknown host cannot attach to any default tenant
- [ ] Connection context is reset between requests
- [ ] Queue workers do not process jobs under wrong tenant DB

## Testing Strategy
- Request tests for host-based DB switching
- Queue tests for tenant context propagation
- Regression tests for central route isolation

## Stability Table

| Area | Metric | Target |
|---|---|---|
| Tenant resolution success | % requests correctly mapped | >= 99.9% |
| Wrong DB connection incidents | count/week | 0 |
| Queue context mismatch | count/week | 0 |

## Phase Diagram

```mermaid
flowchart TD
  R[Request arrives] --> H[Resolve tenant by host]
  H --> C[Switch DB connection]
  C --> X[Execute tenant route]
  X --> Z[Reset connection context]
```

## Exit Criteria
- Tenant DB switching is deterministic across HTTP and queue flows.
- No cross-tenant leakage observed in automated tests.
