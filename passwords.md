# Trimly Credentials

> Verified from actual project code and current database state.
> Passwords marked "VERIFIED" were confirmed by live authentication against the running application.

---

## Trimly Root

- Email: root@trimly.com
- Password: root
- Role: root
- Area: /trimly-root
- Tenant: N/A (tenant_id = null)
- Status: VERIFIED — seeded in `database/seeders/DatabaseSeeder.php`; confirmed working via live login.

---

## Demo Workspace

- Email: demo@trimly.test
- Password: TrimlyDemo!2026
- Role: manager
- Area: /dashboard
- Tenant: Trimly Demo Tenant (tenant_id = 1)
- Status: VERIFIED — seeded in `database/seeders/DatabaseSeeder.php`; confirmed working via live login.

---

## Notes

- No other static/seed accounts exist in the project code.
- `TenantProvisioningService` and `Admin\StaffController` create tenant manager/staff users dynamically at runtime with passwords supplied via requests; these do not produce fixed credentials.
- All migrations create tables only; no migration inserts user records.
