# Phase 01: Tenancy Foundations

## Objective
Set up `stancl/tenancy` in database-per-tenant mode and define central vs tenant migration boundaries.

## In Scope
- Multi-database tenancy configuration
- Central metadata schema updates
- Domain/subdomain tenant identification strategy

## Out of Scope
- Full CRM features
- Billing implementation

## Deliverables
- Tenancy config for database creation and migration
- Central schema for `tenants`, `domains`, and provisioning metadata
- Architecture decision notes for tenant database naming

## Detailed Task Breakdown
- [ ] Enable multi-database bootstrappers in tenancy config
- [ ] Define tenant database naming strategy (`tenant_<slug>`)
- [ ] Define DB credential policy for tenant databases
- [ ] Confirm central migrations vs tenant migrations folder split
- [ ] Implement domain-first tenant resolver contract
- [ ] Add tests for config bootstrapping

## Central App Workstream
- Maintain tenant metadata and domain mappings
- Store provisioning status and failure states

## Tenant App Workstream
- Consume tenant context after resolution
- Avoid any central database write paths

## API/Route Impact Notes
- Central routes manage onboarding and tenant provisioning status
- Tenant routes run only after tenant is resolved by host

## Data Model Impact Notes
- Add provisioning fields on `tenants` (db_name, provisioning_status, provisioned_at)
- Keep `domains` as central mapping source

## Security and Tenancy Risk Checklist
- [ ] No tenant route access without resolved tenant context
- [ ] Tenant DB naming is sanitized and collision-safe
- [ ] Central DB credentials are not reused for tenant DB writes

## Testing Strategy
- Feature tests for domain-based tenant resolution
- Config tests for bootstrappers and migration paths

## Effort Table

| Item | Effort | Risk |
|---|---:|---|
| Config and bootstrappers | 3 | Medium |
| Central schema updates | 3 | Low |
| Resolution baseline tests | 2 | Medium |

## Phase Diagram

```mermaid
flowchart TD
  A[Configure tenancy] --> B[Define central metadata]
  B --> C[Set domain resolver]
  C --> D[Validate with tests]
```

## Exit Criteria
- Multi-database mode is active and validated.
- Migration boundaries are documented and test-covered.
