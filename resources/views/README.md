# Resources & Views Directory Guide

This directory holds the frontend user interface templates for the Trimly platform.
The views correspond directly to the 4 main operational areas of the system:

---

### 1. Root & Platform Admin (`resources/views/platform/`)
- **What it controls:**
  - `platform/layouts/` — Super admin master layout and navigation.
  - `platform/clients/` — Tenant onboarding, active business roster, suspensions.
  - `platform/domains/` — Domain mappings, custom URLs, and SSL settings.
  - `platform/features/` — Global feature flags and tenant module switches.
  - `platform/maintenance/` — Live maintenance mode controls.
  - `platform/notifications/` — System alerts and live notification feeds.
  - `platform/security/` — Security alerts, suspicious attempts, and audit logs.
  - `platform/vault/` — Credential vault and emergency access controls.
  - `platform/backups/` — Database snapshots, downloads, and restore tools.
  - `platform/account/` — Super admin profile, password, and two-factor authentication.

---

### 2. Domain & Storefront (`resources/views/website/`)
- **What it controls:**
  - `website/show.blade.php` — Public storefront landing page showing services, business hours, address, and live client reviews.
  - `welcome.blade.php` — Trimly marketing / platform welcome page.

---

### 3. Customer Portal & Booking Flow (`resources/views/portal/` & `resources/views/booking/`)
- **What it controls:**
  - `booking/` — Step-by-step public booking flow:
    - Service selection (`index.blade.php`)
    - Barber selection (`staff.blade.php`)
    - Date & slot picker (`datetime.blade.php`)
    - Client information (`details.blade.php`)
    - Booking confirmation receipt (`confirmation.blade.php`)
    - Guest lookups & self-service rescheduling (`lookup.blade.php`, `manage.blade.php`, `reschedule.blade.php`)
  - `portal/` — Registered customer account dashboard:
    - Customer login & registration (`login.blade.php`, `register.blade.php`)
    - Client appointment history (`dashboard.blade.php`, `appointment-show.blade.php`)
    - Profile & data privacy management (`profile.blade.php`)

---

### 4. Business & Workspace Settings (`resources/views/settings/` & Daily Operations)
- **What it controls:**
  - `settings/` — Workspace policies, business hours, and shop website builder.
  - `appointments/` — Barber calendar, booking lists, and archive views.
  - `staff/` & `availability/` — Team members, permissions, and shift schedules.
  - `customers/` — Barbershop client directory and visit histories.
  - `services/` — Service menu, pricing, and duration setup.
  - `branches/` — Branch locations and contact information.
  - `payments/` — Invoicing and payment transaction logs.
  - `reports/` — Revenue and appointment performance analytics.
  - `audit/` — Workspace change logs and security activity.
