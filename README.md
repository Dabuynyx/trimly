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


### Codebase & File Structure Guide

The project is structured into clear, intuitive areas to make manual maintenance effortless:

- **1. Core & Root Admin (`routes/sections/core_and_root.php`, `resources/views/platform/`, `app/Http/Controllers/Platform/`)**
  - Manages the platform super-admin panel (`/trimly-root`), business onboarding, system health, backups, features catalog, and emergency security controls.
- **2. Domain & Storefront (`routes/sections/domain_and_routing.php`, `resources/views/website/`)**
  - Manages domain routing, subdomains, shop landing storefronts (`/shop/{tenant}` and `/{tenant}`), and customer reviews.
- **3. Customer Portal & Booking (`routes/sections/customer_portal.php`, `resources/views/booking/`, `resources/views/portal/`)**
  - Powers the public customer appointment booking wizard and customer account self-service portal (`/booking` and `/portal`).
- **4. Business Operations & Workspace (`routes/sections/business_settings.php`, `resources/views/settings/`, `app/Http/Controllers/Admin/`)**
  - Powers the daily operations for barbershop managers and staff (`/workspace` and `/dashboard`): appointments, calendar, team members, services, customers, business hours, and shop website builder.


