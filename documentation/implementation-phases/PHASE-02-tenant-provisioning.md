# Phase 02: Tenant Provisioning Pipeline

## Objective
Build tenant onboarding flow that creates a new tenant database, runs tenant migrations, and records provisioning result.

## In Scope
- Create-tenant action/service pipeline
- Database creation per tenant
- Tenant migration and seed execution
- Provisioning rollback strategy

## Out of Scope
- Full self-service billing checkout
- Deep tenant CRM module logic

## Deliverables
- Atomic tenant provisioning pipeline
- Retry-safe provisioning jobs
- Audit logs for each provisioning stage

## Detailed Task Breakdown
- [ ] Create onboarding action with state machine (`pending`, `provisioning`, `ready`, `failed`)
- [ ] Create database for tenant during onboarding
- [ ] Run tenant migrations against new DB
- [ ] Seed minimal tenant bootstrap data
- [ ] Capture errors and rollback partial resources
- [ ] Add idempotency guard to avoid duplicate DB creation
- [ ] Add provisioning status endpoint for central app

## Central App Workstream
- Trigger provisioning and manage status
- Expose admin retry/recover operations

## Tenant App Workstream
- Block access until provisioning status is `ready`
- Show friendly onboarding progress states

## API/Route Impact Notes
- Add central onboarding API for tenant creation and status polling
- Add health route to verify tenant DB readiness

## Data Model Impact Notes
- Persist provisioning timestamps and error payloads in central DB
- Persist tenant DB connection metadata securely

## Security and Tenancy Risk Checklist
- [ ] Tenant creation cannot execute SQL with unsanitized db name
- [ ] Failed provisioning does not leak partial credentials
- [ ] Retry flow is idempotent

## Testing Strategy
- Feature tests for successful tenant provisioning
- Failure-path tests (db create fail, migration fail)
- Idempotency tests for duplicate create requests

## Risk Table

| Failure Point | Likelihood | Impact | Mitigation |
|---|---|---|---|
| DB create failure | Medium | High | retry queue + alert |
| Migration failure | Medium | High | rollback + failed state |
| Duplicate request | High | Medium | idempotency key |

## Phase Diagram

```mermaid
sequenceDiagram
  participant Admin as Central Admin
  participant API as Onboarding API
  participant DB as DB Provisioner
  participant Mig as Tenant Migrator
  Admin->>API: Create tenant
  API->>DB: Create tenant database
  DB-->>API: Database ready
  API->>Mig: Run tenant migrations and seed
  Mig-->>API: Completed
  API-->>Admin: Tenant ready
```

## Exit Criteria
- Tenant onboarding creates a new database and migrates it automatically.
- Failure cases are recoverable with clear status and retry paths.
