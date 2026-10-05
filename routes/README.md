# Routes Directory Structure Guide

This directory holds the web routes and URL entry points for the application.
To make manual updates clean and easy to navigate, routes are split into four clear sections:

---

### 1. `routes/sections/core_and_root.php` (Platform Super Admin & Core Systems)
- **What it controls:**
  - High-level platform controls located under `/trimly-root`.
  - Client / tenant provisioning and account activations/suspensions.
  - Domain mapping configuration.
  - Global feature catalog and per-tenant toggles.
  - Database backups and restoration.
  - System maintenance mode controls and platform health diagnostics.
  - Root admin account profiles, sessions, and two-factor authentication (2FA).

---

### 2. `routes/sections/domain_and_routing.php` (Public Storefront & Domain Routing)
- **What it controls:**
  - Root `/` host resolution (detects whether visitors are accessing a custom shop domain or the platform login).
  - Public storefront landing pages (`/shop/{tenant}` and `/{tenant}`).
  - Public reviews and ratings submitted by visitors.

---

### 3. `routes/sections/customer_portal.php` (Customer Bookings & Client Portal)
- **What it controls:**
  - Public appointment booking wizard (`/booking/{tenant}`).
  - Guest self-service (finding an appointment reference, rescheduling, canceling).
  - Customer self-service portal (`/portal/{tenant}`) where clients log in to view their history, reschedule bookings, update profile, and download personal data.

---

### 4. `routes/sections/business_settings.php` (Barbershop Operations & Workspace)
- **What it controls:**
  - Business workspace dashboard (`/workspace` or `/dashboard`).
  - Barbershop day-to-day operations: Appointments, Staff, Customer database, Services catalog, Branches, Payments, Reports.
  - Business configuration: Operating hours, shop website branding & media builder, feature toggles, and workspace audit logs.

---

### Main Entrypoint: `routes/web.php`
`routes/web.php` acts as the master index that imports all 4 sections cleanly.
