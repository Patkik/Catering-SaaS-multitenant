# CaterPro Multi-Database Tenancy Implementation Master Plan

This plan updates CaterPro from shared-schema tenancy to database-per-tenant tenancy.

## Tenancy Model Decision

- Central app (landlord) uses one central database.
- Every tenant gets a separate database.
- Tenant onboarding must create a tenant database and run tenant migrations.
- Tenant resolution should use domain/subdomain, not path routing by default.

## URL Pattern Clarification

- Recommended local pattern: `http://<tenant>.localhost:8080` or `http://<tenant>.caterpro.test`.
- Your example `localhost:8080/tenant/<customer>` is possible only with custom path resolver middleware and is not the default `stancl/tenancy` approach.

## Timeline

| Phase | Name | Duration | Depends On | Output |
|---|---|---|---|---|
| 01 | Tenancy Foundations | Week 1 | None | multi-database config baseline |
| 02 | Tenant Provisioning Pipeline | Week 2 | 01 | create-db + migrate tenant flow |
| 03 | Runtime Tenant Resolution and DB Switching | Week 3 | 01, 02 | request-scoped DB switching |
| 04 | Auth and RBAC Across Central and Tenant Contexts | Week 4 | 03 | role enforcement with tenant membership |
| 05 | Billing and Plan Enforcement | Week 5 | 02, 04 | central billing + tenant feature gating |
| 06 | Tenant CRM Modules | Weeks 6-7 | 03, 04, 05 | tenant app business modules |
| 07 | Operations, Backup, and Go-Live | Week 8 | 01-06 | reliable production rollout |

## Dependency Graph

```mermaid
flowchart LR
  P1[Phase 01 Foundations] --> P2[Phase 02 Provisioning]
  P1 --> P3[Phase 03 Runtime Switching]
  P2 --> P3
  P3 --> P4[Phase 04 Auth and RBAC]
  P2 --> P5[Phase 05 Billing and Plans]
  P4 --> P5
  P3 --> P6[Phase 06 Tenant CRM]
  P4 --> P6
  P5 --> P6
  P6 --> P7[Phase 07 Operations and Go-Live]
```

## UI Framework Decision

- Tenant app UI: Livewire + Volt + Tailwind
- Central app backoffice: Filament
- Charts: ApexCharts wrappers for Livewire/Filament widgets

## Execution Rules

- Do not merge central and tenant concerns into the same migration path.
- Tenant creation is incomplete unless database creation + migration completes.
- Every phase requires tests and rollback notes before closure.

## Phase Index

- [PHASE-01-tenancy-foundations.md](PHASE-01-tenancy-foundations.md)
- [PHASE-02-tenant-provisioning.md](PHASE-02-tenant-provisioning.md)
- [PHASE-03-runtime-switching.md](PHASE-03-runtime-switching.md)
- [PHASE-04-auth-rbac.md](PHASE-04-auth-rbac.md)
- [PHASE-05-billing-entitlements.md](PHASE-05-billing-entitlements.md)
- [PHASE-06-tenant-crm-modules.md](PHASE-06-tenant-crm-modules.md)
- [PHASE-07-operations-go-live.md](PHASE-07-operations-go-live.md)
