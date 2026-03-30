# Phase 04: Auth and RBAC Across Contexts

## Objective
Enforce user membership and role authorization per tenant while keeping identity and membership management in central context.

## In Scope
- Central authentication and session model
- Tenant membership checks from central DB
- Tenant-context role authorization

## Out of Scope
- External SSO federation
- Fine-grained ABAC policy engine

## Deliverables
- Membership resolver middleware
- Policy map for tenant actions
- Central membership management workflows

## Detailed Task Breakdown
- [ ] Validate authenticated user is a member of resolved tenant
- [ ] Resolve effective role for current tenant
- [ ] Apply policy checks to tenant actions and endpoints
- [ ] Add denied-access audit logs
- [ ] Add central admin UI for membership and role edits
- [ ] Add tests for multi-tenant role variance

## Central App Workstream
- Manage identity, memberships, invitations, role assignment

## Tenant App Workstream
- Enforce role checks for actions (events, packages, payments)

## API/Route Impact Notes
- Tenant APIs require auth + membership + policy middleware chain
- Central APIs manage memberships and invitations

## Data Model Impact Notes
- `tenant_user` remains central source of truth for membership and role
- Add optional audit columns for role changes

## Security and Tenancy Risk Checklist
- [ ] User without membership cannot access tenant DB resources
- [ ] Role changes are immediate and audited
- [ ] API denies include safe, non-sensitive error payloads

## Testing Strategy
- Feature tests for allow/deny by role
- Cross-tenant tests for same user with different roles

## Role Matrix Table

| Role | Allowed | Restricted |
|---|---|---|
| Admin | full tenant operations | platform-only settings |
| Manager | events, packages, staff ops | tenant destructive admin ops |
| Staff | day-to-day operations | billing and high-risk admin ops |
| Cashier | payment workflows | event/package admin |

## Phase Diagram

```mermaid
flowchart LR
  U[User Authenticated] --> M[Validate Tenant Membership]
  M --> R[Resolve Tenant Role]
  R --> P[Policy Check]
  P --> A[Allow] 
  P --> D[Deny and Audit]
```

## Exit Criteria
- Tenant access is role-safe and membership-gated.
- Policy tests cover critical CRUD and privileged paths.
