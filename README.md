# Trimly

Trimly is a SaaS management platform for barbershops and grooming businesses. It provides multi-tenant workspace management for branches, staff, customers, services, appointments, payments, reports, and settings.

## Stack

- Laravel 13
- PHP 8.3
- SQLite (development) / PostgreSQL (production)
- Blade + Vite
- PHPUnit

## Requirements

- PHP 8.3+
- Composer
- Node.js + npm
- SQLite or PostgreSQL

## Installation

```bash
composer install
npm install
```

## Database

1. Copy `.env.example` to `.env` and update `DB_*` variables.
2. Run migrations:

```bash
php artisan migrate
```

3. Seed demo data:

```bash
php artisan db:seed
```

## Development

Start the local server:

```bash
php artisan serve
```

Build frontend assets:

```bash
npm run build
```

Run tests:

```bash
php artisan test
```

## Accounts

### Demo Workspace Account

- Email: `demo@trimly.test`
- Password: `Demo2026`
- Role: Manager
- Area: `/dashboard`
- Tenant: Trimly Demo Tenant
- Status: Seeded in `database/seeders/DatabaseSeeder.php`

### Trimly Root Account

- Email: `root@trimly.com`
- Password: `root`
- Role: Root
- Area: `/trimly-root`
- Tenant: N/A (tenant_id = null)
- Status: Seeded in `database/seeders/DatabaseSeeder.php`

## Architecture

### Multi-Tenancy

Every core resource belongs to a tenant. Queries are always scoped to `auth()->user()->tenant_id`. Cross-tenant access is denied at the policy layer.

### Role Architecture

The platform has two separate authorization levels:

**PLATFORM (Trimly Root):**
- **ROOT** — full platform control, tenant management, feature management, and audit access

**TENANT WORKSPACE:**
- **MANAGER** — full workspace operational control
- **STAFF** — limited operational access

Root users have `tenant_id = null` and access the `/trimly-root` area.
Tenant users have a real `tenant_id` and access the `/dashboard` workspace.

### Modules

- **Dashboard** — real KPI cards and today's schedule
- **Branches** — CRUD, activate/deactivate, soft delete
- **Staff** — team management, roles, branch assignment, availability
- **Customers** — customer database with search and filters
- **Services** — service catalog with pricing and duration
- **Appointments** — scheduling with status workflow
- **Payments** — payment recording with amount tracking
- **Reports** — revenue and performance by branch/staff
- **Settings** — workspace configuration
- **Audit Log** — activity tracking for managers and root

### Security & Database Safety

- CSRF protection on all forms
- Password hashing
- Soft deletes for destructive operations
- Tenant isolation enforced via policies
- No sensitive data exposure in views or logs
- Root and tenant workspaces are fully separated
- **Database Safety Shield ("Never Again")**:
  - Test suite hard-isolated to SQLite `:memory:` with automatic fail-closed circuit breakers.
  - Test suite automatically fakes filesystem storage to prevent touching real backup archives.
  - Native prohibition of destructive commands (`migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe`) outside safe in-memory testing.
  - Fail-closed database restore protection requiring target identity, driver, database name, and live connection verification.
  - See [AGENTS.md](AGENTS.md) for full safety rules and architectural specifications.

