# Backend Application (app/) Directory Guide

This directory holds the backend logic, models, controllers, and services for Trimly.

---

### 1. Controllers (`app/Http/Controllers/`)
- **`Platform/` (Core & Root Admin Controls)**:
  - Handles everything for the platform super admin (`/trimly-root`).
  - Includes controllers for Backups, Clients (Tenants), Domains, Features, Maintenance, Notifications, Security Center, System Health, and Root Accounts.
- **`Admin/` (Business & Workspace Management)**:
  - Handles daily operations for barbershop managers and staff (`/workspace`).
  - Includes controllers for Appointments, Staff & Availability, Customers, Services, Payments, Business Hours, Website Builder, and Reports.
- **`CustomerPortalController.php` & `PublicBookingController.php` (Customer Portal)**:
  - Powers the client-facing booking wizard and customer accounts dashboard.
- **`PublicWebsiteController.php` (Domain & Routing)**:
  - Renders custom domain and tenant storefronts and collects public reviews.

---

### 2. Services (`app/Services/`)
- Specialized business logic engines:
  - `TenantDomainService.php` — Matches domain names and subdomains to the right tenant.
  - `BookingAvailabilityService.php` — Calculates open calendar slots, staff shifts, and buffer times.
  - `MaintenanceModeService.php` — Manages platform-wide or tenant-specific maintenance locks.
  - `TenantProvisioningService.php` — Seeds and configures new tenant workspaces.
  - `BackupService.php` — Safe database backup generation and verification.
  - `NotificationService.php` — Delivers platform alerts and operational notices.

---

### 3. Models (`app/Models/`)
- Core database entities:
  - `Tenant.php` — Business accounts / shops.
  - `User.php` — System users (super admins, shop managers, staff, customers).
  - `Appointment.php` — Bookings and schedules.
  - `Service.php`, `Staff.php`, `Customer.php` — Shop offerings, barbers, and clients.
  - `BusinessHour.php`, `WebsiteSetting.php` — Operating schedule and storefront configuration.
