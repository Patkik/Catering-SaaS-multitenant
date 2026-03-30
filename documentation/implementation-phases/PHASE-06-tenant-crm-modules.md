# Phase 06: Tenant CRM Modules

## Objective
Deliver tenant app business modules on top of isolated tenant databases with clear UX and dashboarding.

## In Scope
- Clients module
- Cater packages module
- Events/bookings module
- Payment tracking module
- Tenant dashboard charts

## Out of Scope
- Cross-tenant analytics in tenant app
- AI forecasting features

## Deliverables
- Production tenant CRUD modules
- Tenant dashboard with ApexCharts widgets
- Module-level policy and entitlement checks

## Detailed Task Breakdown
- [ ] Implement clients CRUD in tenant DB
- [ ] Implement package CRUD in tenant DB
- [ ] Implement event lifecycle and status tracking
- [ ] Implement payment tracking workflows
- [ ] Add dashboard KPIs and charts
- [ ] Add full feature tests for each module

## Central App Workstream
- Observe tenant health metrics and subscription state
- Provide support-level diagnostics only

## Tenant App Workstream
- Own all operational workflows and data writes in tenant DB
- Provide role-based module actions and dashboards

## API/Route Impact Notes
- Tenant route groups for module CRUD and dashboard endpoints
- Central app route links for support diagnostics only

## Data Model Impact Notes
- Tenant database tables evolve with module requirements
- Keep migration discipline per tenant migration path

## Security and Tenancy Risk Checklist
- [ ] Module routes protected by auth + role + entitlement checks
- [ ] Sensitive payment fields are masked where required
- [ ] Export/report endpoints are tenant-scoped only

## Testing Strategy
- Module feature tests with role and plan matrix
- UI-level tests for chart and summary cards

## KPI Table

| KPI | Source | Chart Type |
|---|---|---|
| Monthly bookings | `cater_events` | line |
| Revenue trend | `payments` | area |
| Package popularity | `cater_packages` + events | bar |

## Phase Diagram

```mermaid
flowchart LR
  C[Clients] --> E[Events]
  P[Packages] --> E
  E --> Pay[Payments]
  E --> D[Dashboard KPIs]
  Pay --> D
```

## Exit Criteria
- Tenant CRM modules are fully operational on isolated tenant databases.
- Dashboard charts and module tests pass with role/plan coverage.
