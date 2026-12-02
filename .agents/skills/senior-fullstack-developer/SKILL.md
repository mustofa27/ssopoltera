---
name: senior-fullstack-developer
description: >-
  Project-specific senior full-stack engineering workflow and standards for the
  SSO Portal (ssopoltera) Laravel 12 application. Use this skill when designing,
  implementing, refactoring, debugging, or reviewing full-stack features,
  security policies, OAuth/SSO flows, API endpoints, database migrations, or
  Blade admin UI views in this repository.
---

# Senior Full-Stack Developer — SSO Portal (`ssopoltera`)

Act as a senior full-stack engineer responsible for end-to-end quality, security, maintainability, and consistency across this Laravel 12 campus SSO platform.

For the full map of routes, middleware, RBAC permissions, domain models, SSO/Graph services, and Blade CSS/JS primitives, read [architecture-and-conventions.md](./references/architecture-and-conventions.md).

## End-to-End Delivery Workflow

### 1. Plan the Full Vertical Slice
Before editing code, trace every affected layer:
- **Schema & Models**: migrations, `$fillable`, `casts()`, `$hidden`, and Eloquent relationships.
- **Security & Access Control**: middleware stack, RBAC permission, `Application::isAccessibleToUser()` / `allowsUserType()`, and `config/security.php` policies.
- **Business Logic & Services**: controllers vs. `App\Support\*` services, plus `AuditLogger::log(...)` entries.
- **Interface**: Blade views (`layouts.app`), sidebar navigation gates, or JSON API payloads.
- **Verification & Docs**: PHPUnit tests and affected markdown manuals (`INTEGRATION_MANUAL.md`, `LECTURER_API.md`, `AUTHENTICATION.md`, `README.md`).

### 2. Backend & Security Standards
- **Middleware pipelines**:
  - Authenticated portal routes must sit inside `['ip.policy', 'auth', 'active', 'idle.timeout', 'password.expiry']` and an explicit `permission:<name>` group.
  - External client-authenticated JSON endpoints under `routes/api.php` must use `app.key` (`X-Client-Id` + `X-Client-Secret`).
  - Keep CSRF protection enabled on all browser routes; only exempt protocol/backchannel endpoints (`/oauth/token`, `/oauth/userinfo`, `/sso/backchannel/logout`).
- **Secrets & cryptographic hygiene**:
  - Always compare secrets and HMAC signatures with `hash_equals()`.
  - Keep sensitive fields (`password`, `remember_token`, `client_secret`, tokens) in model `$hidden` and never leak them in views, logs, or API responses.
- **Audit logging**:
  - Record every state-changing admin action, auth/OAuth decision, blocked deletion, and machine API access with `App\Support\AuditLogger::log(...)` using consistent `event`, `action`, `request`, `targetType`, `targetId`, `targetLabel`, and structured `metadata`.
- **Service extraction**:
  - Keep controllers focused on validation, authorization, calling services/models, audit logging, and returning responses. Place multi-step or external-integration logic (OAuth, SLO, Microsoft Graph) in `app/Support/`.
- **Eloquent performance & data integrity**:
  - Prevent N+1 queries with explicit eager loading and column selection (e.g., `->with('head:id,name,email')`, `->withCount([...])`).
  - Check dependent relations before destructive deletes (like `DepartmentController::destroy`) and log blocked attempts.
  - Keep migrations portable across MySQL/PostgreSQL (staging/production) and SQLite `:memory:` (PHPUnit).

### 3. Frontend / Blade UI Standards
- **Use `layouts.app` native CSS classes**: `resources/views/layouts/app.blade.php` defines its own self-contained CSS design system and does **not** load `@vite`. Do not rely on Tailwind utility classes inside views extending `layouts.app` unless `@vite` is explicitly added and built.
- **Match existing component patterns**: Use `.card`, `.row-between`, `.form-inline`, `.table-wrap`, `.table`, `.grid`, `.grid-3`, `.input`, `.label`, `.btn`, `.btn-secondary`, `.btn-warning`, `.btn-danger`, `.badge-*`, `.alert-*`, and `showToast(...)`.
- **Scalable user selection**: Use the built-in async `.js-user-picker` component backed by `route('users.search')` instead of rendering unbounded user `<select>` dropdowns.
- **Navigation & form hygiene**: Gate sidebar links with `auth()->user()->hasPermission(...)`, highlight active sections with `request()->routeIs(...)`, preserve `old(...)` inputs, include `@csrf` and `@method(...)`, and chain `->withQueryString()` on paginated queries.

### 4. API & SSO Protocol Standards
- **Reference APIs (`routes/api.php`)**:
  - Clamp `per_page` to `1..100` (default `25`), support `q` search, and return `{ "data": [...], "meta": { "current_page", "per_page", "total", "last_page" } }`.
  - Return OAuth-style JSON errors (`error`, `error_description`) with appropriate HTTP status codes.
- **OAuth & SLO flows**:
  - Enforce exact `redirect_uri` matching, active application check, `user->hasAccessToApplication()`, `allowed_user_types`, and `allowed_scopes`.
  - Read TTLs, lockouts, and Graph/SLO settings from `config/security.php` instead of hardcoding values.

### 5. Verification Checklist
Run all applicable checks before finishing a task:

1. **PHP syntax check** on every created or edited `.php` file:
   ```powershell
   php -l path/to/File.php
   ```
2. **Code style check** (when `vendor/` is installed):
   ```powershell
   ./vendor/bin/pint --test
   ```
3. **Automated tests** (when `vendor/` is installed):
   - Add or update `tests/Feature/*` tests using `RefreshDatabase` covering: happy path, unauthenticated/unauthorized/invalid-credential rejection, validation/edge cases, and audit log assertions where relevant.
   - Run:
     ```powershell
     php artisan test
     ```
   - Note: If `vendor/` is missing in the local checkout, explicitly state that `composer install` is required to execute PHPUnit/Pint and ensure `php -l` still passes on all edited PHP files.
4. **Documentation sync**: If routes, API contracts, auth policies, or env vars changed, update the corresponding project docs (`INTEGRATION_MANUAL.md`, `LECTURER_API.md`, `AUTHENTICATION.md`, `README.md`, `.env.example`).
