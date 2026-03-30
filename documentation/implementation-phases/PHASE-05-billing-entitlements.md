# Phase 05: Billing and Plan Enforcement

## Objective
Run subscriptions in central context while enforcing plan limits and feature flags in tenant runtime.

## In Scope
- Central billing workflow integration
- Plan storage and entitlement mapping
- Tenant feature gate enforcement

## Out of Scope
- Advanced revenue analytics warehouse
- Multi-currency invoicing edge cases

## Deliverables
- Billing service layer in central app
- Plan-to-feature mapping table
- Runtime entitlement guard middleware/components

## Detailed Task Breakdown
- [ ] Integrate central billing actions for subscribe/change/cancel
- [ ] Store active plan per tenant in central DB
- [ ] Implement plan limits (users, events, modules)
- [ ] Add UI gating in tenant app via feature checks
- [ ] Add webhook handling for billing state sync
- [ ] Add tests for upgrade/downgrade behavior

## Central App Workstream
- Own subscription lifecycle and webhook processing
- Expose entitlement state to tenant runtime

## Tenant App Workstream
- Enforce limits before writes and hide unavailable modules
- Provide upgrade prompts where blocked

## API/Route Impact Notes
- Central billing routes for checkout, portal, webhooks
- Tenant-side entitlement checks on mutation endpoints

## Data Model Impact Notes
- Central `tenants.plan` and billing metadata maintained as source of truth
- Optional entitlements snapshot cache for runtime reads

## Security and Tenancy Risk Checklist
- [ ] Webhook signature verification enabled
- [ ] Plan checks run server-side, not UI-only
- [ ] Downgrade paths prevent data corruption

## Testing Strategy
- Feature tests for plan limits and feature access
- Webhook contract tests for billing state updates

## Entitlements Table

| Plan | User Limit | Event Limit | Modules |
|---|---:|---:|---|
| Free | 5 | 10/month | core |
| Basic | 8 | unlimited | core + branding |
| Premium | unlimited | unlimited | all modules + analytics |

## Phase Diagram

```mermaid
flowchart TD
  B[Billing event] --> S[Update tenant plan]
  S --> E[Compute entitlements]
  E --> G[Apply runtime gate checks]
```

## Exit Criteria
- Billing status and tenant runtime entitlements remain consistent.
- Plan enforcement is validated by automated tests.
