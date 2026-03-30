# Tenant Access Patterns - Complete Guide

## Overview

Your multi-tenant application now supports **two access patterns**:

### ✅ Path-Based Access (Fully Implemented & Tested)
```
http://127.0.0.1:8000/tenant/acmecorp/dashboard
http://127.0.0.1:8000/tenant/foodies-catering/dashboard
http://127.0.0.1:8000/tenant/elite-events/dashboard
http://127.0.0.1:8000/tenant/gourmet-kitchen/dashboard
```

**Status**: ✅ Production-ready, fully tested, recommended for development and production

### 🔧 Domain-Based Access (Requires Additional Setup)
```
http://acmecorp.localhost:8000/dashboard
http://foodies.localhost:8000/dashboard
http://elite-events.localhost:8000/dashboard
http://gourmet.localhost:8000/dashboard
```

**Status**: ⚠️ Setup required (optional, nice-to-have for UX)

---

## Path-Based Access (Recommended)

**This is already working!** No setup required.

### Available Routes

| Route | URL | Auth Required |
|-------|-----|-------|
| Health Check | `/tenant/{tenant}/health` | No |
| Root | `/tenant/{tenant}/` | No |
| Dashboard | `/tenant/{tenant}/dashboard` | Yes |
| Profile | `/tenant/{tenant}/profile` | Yes |
| CRM Clients | `/tenant/{tenant}/crm/clients` | Yes |
| CRM Packages | `/tenant/{tenant}/crm/packages` | Yes |
| CRM Events | `/tenant/{tenant}/crm/events` | Yes |
| CRM Dashboard | `/tenant/{tenant}/crm/dashboard` | Yes |

### Quick Start

**Central Admin Dashboard:**
```
http://127.0.0.1:8000/dashboard
```

**Tenant Dashboards:**
```
http://127.0.0.1:8000/tenant/acmecorp/dashboard
http://127.0.0.1:8000/tenant/foodies-catering/dashboard
```

### How It Works

- **Middleware**: `ResolveTenantFromRequest`
- **Tenant Resolution**: From route parameter `{tenant}`
- **Database Switching**: Automatic per-request based on tenant ID
- **Central Domains**: `127.0.0.1`, `localhost` (configured in `config/tenancy.php`)

---

## Domain-Based Access (Production Enhancement)

This section explains how to enable domain-based routing for a More polished UX in production environments.

### Why Domain-Based Access?

- **Professional URLs**: `acmecorp.localhost` instead of `/tenant/acmecorp/`
- **Subdomain Branding**: Each tenant has own domain/subdomain
- **API Clarity**: API endpoints don't need to specify tenant path
- **Browser URL Bar**: Clearly shows which tenant you're accessing

### Architecture

When implemented, domain-based access works identically to path-based:
- Domain resolves to tenant via lookup in `domains` table
- Tenancy context is initialized automatically
- Database switches to tenant's database
- All routes behave identically

### Current Setup Status

**Configured in Database:**
```
✅ acmecorp.localhost → acmecorp tenant
✅ foodies.localhost → foodies-catering tenant
✅ elite-events.localhost → elite-events tenant
✅ gourmet.localhost → gourmet-kitchen tenant
```

**Configured in Application:**
- Central domains exclusion: `127.0.0.1`, `localhost`
- Middleware available: `InitializeTenancyByDomainSafely`
- Routes prepared (commented out to avoid test conflicts)

### How to Enable Domain-Based Access

#### Option 1: Local Development (Windows)

1. **Edit Windows Hosts File** (Run as Administrator)
   ```
   notepad C:\Windows\System32\drivers\etc\hosts
   ```

2. **Add tenant domains**
   ```
   127.0.0.1 acmecorp.localhost
   127.0.0.1 foodies.localhost
   127.0.0.1 elite-events.localhost
   127.0.0.1 gourmet.localhost
   ```

3. **Verify DNS resolution**
   ```
   ping acmecorp.localhost
   ```

4. **Test domain access**
   ```
   http://acmecorp.localhost:8000/health
   ```

#### Option 2: Production (Web Server Config)

Use your web server (Apache/Nginx) to configure virtual hosts:

**Apache Example:**
```apache
<VirtualHost *:80>
    ServerName *.localhost
    ServerAlias *.localhost
    DocumentRoot /var/www/catering-app/public
    # Configured as fallback for all *.localhost
</VirtualHost>
```

**Nginx Example:**
```nginx
server {
    server_name ~^(?<tenant>.+)\.localhost$;
    
    location / {
        root /var/www/catering-app/public;
        index index.php;
    }
}
```

#### Option 3: Programmatic (Future Enhancement)

To enable domain-based routing in code:

1. Uncomment domain route group in `routes/tenant.php`
2. Apply `InitializeTenancyByDomainSafely` middleware
3. Routes auto-initialize tenancy from domain lookup
4. No other code changes needed

### Testing Domain-Based Routing

**Health Check (No Auth):**
```bash
curl http://acmecorp.localhost:8000/health
```

**Response:**
```json
{
    "success": true,
    "tenant_id": "acmecorp",
    "status": "ready"
}
```

**Dashboard (Requires Auth):**
```
http://acmecorp.localhost:8000/dashboard
# Redirects to login, then shows acmecorp-specific dashboard
```

---

## Troubleshooting

### Path-Based Access Issues

**URL Not Found (404)**
- Ensure Laravel dev server is running: `php artisan serve`
- Check tenant exists: `php artisan tinker` → `Tenant::all()`
- Verify routes: `php artisan route:list | grep tenant`

**Database Connection Error**
- Check tenant database exists: `DB_PREFIX_TENANT_ID`
- Verify database credentials in `.env`
- Check `config/tenancy.php` database settings

### Domain-Based Access Issues

**Domain Not Resolving**
- Verify hosts file was edited (Windows): `C:\Windows\System32\drivers\etc\hosts`
- Clear DNS cache: `ipconfig /flushdns` (Windows)
- Restart browser/clear browser cache
- Check ping: `ping acmecorp.localhost`

**TenantCouldNotBeIdentifiedOnDomainException**
- Domain might not be registered in database
- Check: `php artisan tinker` → `Domain::all()`
- Central domain accessed via wrong pattern
- Solution: Use `InitializeTenancyByDomainSafely` middleware (safe wrapper)

**Permission Denied on Hosts File**
- Run Command Prompt/PowerShell as Administrator
- Or use text editor elevated mode

**Port Issues**
- Ensure Laravel is running on port 8000
- If using different port: `http://acmecorp.localhost:YOUR_PORT/dashboard`
- Update hosts file if needed

---

## Architecture Reference

### Configuration Files

**`config/tenancy.php`:**
- Central domains: `['127.0.0.1', 'localhost']`
- Database prefix: `tenant`
- Database manager: MySQL/PostgreSQL
- Tenant model: `App\Models\Tenant`
- Domain model: `Stancl\Tenancy\Database\Models\Domain`

**`routes/tenant.php`:**
- Path-based routes (ACTIVE): `/tenant/{tenant}/*`
- Domain-based routes (COMMENTED): `/dashboard/*` (with domain middleware)
- Middleware: `ResolveTenantFromRequest`, `InitializeTenancyByDomainSafely`

**`app/Http/Middleware/`:**
- `ResolveTenantFromRequest`: Path-based tenant resolution
- `InitializeTenancyByDomainSafely`: Domain-based with central domain protection

### Database Schema

**Central Database (`catering`):**
```sql
tenants:
  - id (string) - Tenant identifier
  - company_name
  - plan
  - provisioning_status
  - database_name
  - (other fields)

domains:
  - id
  - domain (string) - e.g., "acmecorp.localhost"
  - tenant_id (FK) - links to tenants.id
```

**Tenant Databases (`tenant_*`):**
- Isolated per-tenant data
- Own users, events, packages, clients
- No data mixing between tenants

---

## Migration Path

### Phase 1 (Current - Complete)
✅ **Path-based routing fully functional**
- All tests passing
- Production-ready
- Supports development and staging

### Phase 2 (Optional - Available)
- 🔧 **Domain-based routing available for setup**
- Requires hosts file OR web server config
- Can be enabled anytime without code changes
- Improves user experience in production/demo

### Phase 3 (Future)
- 🎯 Custom domain support per tenant
- Tenant-specific hostname registration
- SSL/TLS per subdomain
- Advanced analytics by domain

---

## Summary

| Feature | Path-Based | Domain-Based |
|---------|-----------|--------------|
| **Status** | ✅ Production Ready | 🔧 Available |
| **Setup Time** | None | 5 minutes |
| **Tests Pass** | ✅ Yes | ⚠️ Requires opt-in |
| **Recommended For** | Dev, Production | Production UX |
| **URL Example** | `/tenant/acme/dashboard` | `acme.localhost/dashboard` |
| **Implementation** | Middleware + Route param | Domain middleware |
| **Configuration** | Built-in | Manual (hosts/server) |

**Recommendation**: Use path-based routing for all environments currently. Implement domain-based routing in production when you want to improve user experience and have web server control.
