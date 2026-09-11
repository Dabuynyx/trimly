# AGENT SAFETY INSTRUCTIONS & PROTOCOLS

## Critical Database Safety Rules ("Never Again" Architecture)

All automated agents (Antigravity, Kiko, CI/CD runners) and human contributors must strictly follow these non-negotiable safety rules:

### 1. Test Suite Database Isolation
- All PHPUnit tests **MUST** execute strictly in an isolated, in-memory SQLite database (`:memory:`).
- `phpunit.xml` enforces `<env name="DB_CONNECTION" value="sqlite" force="true"/>` and `<env name="DB_DATABASE" value=":memory:" force="true"/>`.
- `Tests\TestCase` includes a hard circuit breaker in `setUp()` that terminates immediately if the active database connection or live PDO driver is not SQLite `:memory:`.
- `Tests\TestCase` automatically isolates `local` and `public` filesystem disks with `Storage::fake()` so test runs cannot mutate or delete actual backups or uploads.

### 2. Destructive Command Shield (Fail-Closed)
- Accidental execution of destructive database commands (`migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe`) is **strictly prohibited** in all non-testing environments (local development with PostgreSQL, staging, production).
- This shield is configured in `App\Providers\AppServiceProvider::boot()` using Laravel's native `prohibit(true)` API.
- **There is NO environment-variable bypass (`ALLOW_DESTRUCTIVE_DATABASE_OPERATIONS` is rejected and absent).**
- Normal forward schema migrations (`php artisan migrate`) remain completely enabled for development and deployment.

### 3. Database Restore Verification
- Any restore operation executed through `App\Services\BackupService::restoreBackup()` enforces robust, fail-closed validation:
  1. Strict rejection if invoked in the `testing` environment or against SQLite/in-memory targets.
  2. Driver verification: The backup driver must match the active target connection driver.
  3. Database identity verification: The backup archive metadata must explicitly match the configured target database name.
  4. Live database verification: For PostgreSQL, `SELECT current_database()` is queried to confirm the connected database matches the intended target.
  5. Cryptographic integrity check: SHA-256 verification must pass prior to initiating restore.
  6. Pre-restore safety snapshot: Automatically creates a full backup snapshot before applying changes.

### 4. Golden Rules for Autonomous Agents
1. **NEVER** run `php artisan migrate:fresh`, `php artisan db:wipe`, `php artisan migrate:refresh`, or `php artisan migrate:reset` against the development or production database.
2. **NEVER** reset credentials or overwrite user password hashes.
3. **NEVER** delete existing backup files in `storage/app/private/backups/`.
4. Always verify database row counts and integrity before and after performing any maintenance tasks.
