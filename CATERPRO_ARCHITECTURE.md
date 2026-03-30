# 🍽️ CaterPro Architecture Blueprint

## System Overview
**CaterPro** is a multi-tenant Laravel SaaS application providing end-to-end management for catering businesses. It is structured around a **Database-per-Tenant** architecture utilizing `stancl/tenancy` in multi-database mode.

- Central app data lives in a central (landlord) database.
- Each tenant gets its own isolated database.
- Creating a tenant must create a new tenant database and run tenant migrations.

---

## 1. Domain Topology

### The Central Application (Landlord)
The Central Application operates outside of any tenant scope. Its primary responsibilities include:
*   Landing Page & Marketing
*   Tenant Registration (Onboarding catering companies)
*   SaaS Administration (Managing tenant accounts, viewing global metrics)
*   Subscription Billing Pipelines (via Stripe / Laravel Cashier)

### The Tenant Application (Catering CRM)
The Tenant Application is the core software delivered to users. When identified (for example, `acme.caterpro.test` in local/dev or `acme.caterpro.com` in production), the application context switches to that tenant database. Features include:
*   Events & Booking Management
*   Catering Package Configuration
*   Client CRM
*   Payment Tracking

### Local Development URL Clarification
Your example `localhost:8080\tenant\<customer name>` is understandable, but for `stancl/tenancy` the recommended approach is domain/subdomain-based tenant identification:

- Recommended: `http://<customer>.localhost:8080` (or `http://<customer>.caterpro.test`)
- Alternative (custom only): path-based routing like `/tenant/<customer>` with custom resolver/middleware, not the default tenancy approach.

---

## 2. Tenancy Implementation (`stancl/tenancy`)

We are implementing a **Database-per-Tenant** strategy:
1.  **Tenant Identification**: Domain/subdomain maps to a tenant record in central database.
2.  **Database Provisioning**: Tenant onboarding triggers database creation for that tenant.
3.  **Migration/Seeding**: Tenant migrations run against the newly created tenant database.
4.  **Runtime Switching**: Request lifecycle switches the DB connection to tenant database after tenant resolution.
5.  **Bootstrappers Enabled**: Keep `CreateDatabase` and `MigrateDatabase` (or equivalent custom pipeline) active in `config/tenancy.php`.

---

## 3. Database Schema Map

### Central Database (Landlord)
*   `tenants` (Company profile, plan, provisioning metadata, DB connection metadata)
*   `users` (Global identities)
*   `domains` (Maps subdomains/domains to tenant IDs)
*   `tenant_user` (Global membership map for user-to-tenant access + role)
*   Billing/subscription tables (Stripe/Cashier central billing context)

### Tenant Database (Per Tenant)
*   `clients`
*   `cater_packages`
*   `cater_events`
*   `payments` (or equivalent payment tracking table)
*   Tenant-local operational tables as modules evolve

In this model, tenant operational tables do **not** require `tenant_id` columns because each tenant has its own isolated database.

---

## 4. Role-Based Access Control (RBAC)

Because users can potentially collaborate across multiple tenants (e.g., a freelance event manager working for two catering companies), authorization is handled contextually.

*   A user authenticates centrally.
*   Upon accessing a tenant subdomain, middleware resolves tenant and validates membership from central `tenant_user`.
*   The system loads the specific `role` (Admin, Manager, Staff, Cashier) assigned to that user for the current tenant.
*   Standard Laravel Policies evaluate actions against this resolved role.

---

## 5. Pricing & Feature Tier Integration

Tenant object contains a `plan` column mapping to subscription tiers:
*   **Free**: max 5 users, 10 events/mo
*   **Basic**: max 8 users, unlimited events, logo uploads
*   **Premium**: unlimited users, staffing modules, advanced analytics

The UI utilizes **Feature Flags** (mapped directly to the current plan) to hide modules and enforce feature availability:
`@if(app('tenant')->plan === 'premium')` ... `@endif`.

---

## 6. Development Next Steps
1.  Configure `stancl/tenancy` for multi-database mode with tenant DB creation enabled.
2.  Define tenant database naming strategy (`tenant_<slug>`), credentials, and provisioning safeguards.
3.  Build onboarding pipeline: create tenant record -> create tenant database -> run tenant migrations -> seed baseline data.
4.  Ensure tenant resolution middleware runs before tenant routes and switches DB connection per request.
5.  Separate migration sets:
	- Central migrations in central path.
	- Tenant migrations in tenant migration path.
6.  Scaffold tenant UI with Livewire + Volt + Tailwind and central backoffice with Filament.