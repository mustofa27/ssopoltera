# SSO Portal (`ssopoltera`) Architecture & Conventions Reference

## 1. Tech Stack & Runtime
- **Backend**: PHP `^8.2`, Laravel `^12.0`, `laravel/socialite` + `socialiteproviders/microsoft`
- **Frontend**: Server-rendered Blade templates (`resources/views/layouts/app.blade.php` with embedded CSS/JS); Vite 7 + Tailwind CSS v4 are present in `package.json` for asset builds if needed, but the admin shell does not include `@vite`.
- **Database**: MySQL/PostgreSQL in staging/production; SQLite `:memory:` in PHPUnit (`phpunit.xml`).
- **Quality Tools**: PHPUnit `^11.5`, Laravel Pint `^1.24`, Laravel Pail.

## 2. Middleware Aliases (`bootstrap/app.php`)
| Alias | Class | Purpose |
| :--- | :--- | :--- |
| `role` | `CheckRole` | Restrict by role slug |
| `permission` | `CheckPermission` | Restrict by permission name on assigned roles |
| `active` | `EnsureUserIsActive` | Reject deactivated users |
| `ip.policy` | `EnforceIpPolicy` | Enforce allowlist/denylist from `config/security.php` |
| `idle.timeout` | `EnsureSessionNotIdle` | Enforce idle session expiration |
| `password.expiry` | `EnsurePasswordNotExpired` | Force password rotation when expired |
| `app.key` | `VerifyApplicationKey` | Validate `X-Client-Id` & `X-Client-Secret` headers, attach `Application` to `$request->attributes` |

## 3. Route Surfaces
- **Web (`routes/web.php`)**:
  - Auth: `/login`, `/admin/login`, `/auth/microsoft`, `/auth/microsoft/callback`, `/logout`
  - OAuth & SLO: `GET /oauth/authorize`, `POST /oauth/token`, `GET|POST /oauth/userinfo`, `POST /sso/backchannel/logout`
  - Portal (`/admin`, `/profile`, `/profile/password`)
  - Admin modules gated by permission:
    - `manage_users`: `/users`, `/users/search`, `/departments`, `/program-studies`, `/support-units`, `/direction-board`, `/profile-sync`
    - `manage_roles`: `/roles`
    - `manage_applications`: `/applications`
    - `manage_sessions`: `/sessions`, `/tokens`
    - `view_audit_logs`: `/audit-logs`
- **API (`routes/api.php`)** — all under `app.key`:
  - `GET /api/lecturers` (`LecturerController@index`)
  - `GET /api/departments` (`ReferenceDataController@departments`)
  - `GET /api/program-studies` (`ReferenceDataController@programStudies`)
- **CLI (`routes/console.php`)**:
  - `php artisan profile-sync:microsoft`
  - `php artisan profile-import:microsoft`
  - `php artisan sso:prune-expired` (scheduled daily)

## 4. RBAC Roles & Permissions (`App\Support\RolePermissions`, `database/seeders/RoleSeeder.php`)
- **System roles**: `super-admin`, `admin`, `user`
- **Standard permissions**:
  - `manage_users`
  - `manage_roles`
  - `manage_applications`
  - `manage_sessions`
  - `view_audit_logs`
  - `manage_settings`
  - `view_profile`
  - `update_profile`
- Policies exist in `app/Policies/` (`UserPolicy`, `RolePolicy`, `ApplicationPolicy`, `SsoSessionPolicy`). Keep policy rules aligned with permission checks.

## 5. Domain Models (`app/Models/`)
- **Identity & Access**:
  - `User`: fields include `microsoft_id`, `user_type` (e.g. `employee`, `student`), `employee_type` (e.g. `lecturer`, etc.), `nip`, `nrp`, `is_active`, lockout/password/sync timestamps. Helper methods: `identifier()`, `hasRole()`, `hasAnyRole()`, `hasPermission()`, `applications()`, `hasAccessToApplication()`.
  - `Role`: `slug`, `is_system`, JSON `permissions` array; many-to-many with `User` and `Application`.
  - `Application`: auto-generates `slug`, UUID `client_id`, and 64-char `client_secret` on `creating`; `client_secret` is hidden; supports `redirect_uri`, `logout_uri`, `allowed_scopes`, `allowed_user_types`; enforces access via `allowsUserType()` and `isAccessibleToUser()`.
  - `SsoSession` & `OAuthAuthorizationCode`: track issued auth codes, access/refresh tokens, and expiry.
- **Campus Organization**:
  - `Department` (has `head_user_id`, `programStudies`, `userAffiliations`)
  - `ProgramStudy` (belongs to `Department`, has `head_user_id`, `academic_degree`, `userAffiliations`)
  - `SupportUnit` (has `head_user_id`, `userAffiliations`)
  - `UserAffiliation` (links `User` to department/program study/support unit, `is_primary`, `toApiArray()`)
  - `DirectionBoard` (institutional leadership configuration)
- **Compliance**:
  - `AuditLog`: `user_id`, `event`, `action`, `target_type`, `target_id`, `target_label`, `ip_address`, `user_agent`, JSON `metadata`.

## 6. Core Services (`app/Support/`), Jobs (`app/Jobs/`) & Configuration (`config/security.php`)
- `AuditLogger::log(...)`: static helper automatically capturing `user_id`, `ip_address`, and `user_agent` from `$request`.
- `PasswordPolicyService`: shared password complexity rules, reuse checks against `user_password_histories`, and history pruning.
- `RolePermissions`: canonical permission constants and `super-admin` required permission list.
- `SingleLogoutService::execute(...)`: revokes all `SsoSession` records and database web sessions for a user, and queues `NotifyApplicationLogoutJob` HMAC-SHA256 webhooks (`X-SSO-Event: single_logout`, `X-SSO-Signature`) per connected app's `logout_uri`.
- `MicrosoftProfileSyncService`: caches Microsoft Graph client-credentials tokens, preloads department maps, handles paginated user import and single/bulk sync, and guards program-study/department affiliation consistency. Triggered asynchronously via `ImportMicrosoftUsersJob` and `SyncMicrosoftUsersJob` (`WithoutOverlapping`).
- `OAuthAuthorizationCode` & `SsoSession`: store SHA-256 hashes of authorization codes (`code`), access tokens (`access_token_hash`), and refresh tokens (`refresh_token_hash`), plus PKCE challenges (`code_challenge`, `code_challenge_method`), `token_preview`, and granted `scopes`.
- `config/security.php`: central config for `account_lockout`, `session_idle_timeout_minutes`, `ip_filter`, `two_step_policy`, `sso` (code/token TTLs, backchannel skew), `profile_sync`, and `password_policy`.

## 7. Blade Layout UI Primitives (`resources/views/layouts/app.blade.php`)
- **Containers & layout**: `.card`, `.card-soft`, `.stat-card`, `.app-card`, `.app-avatar`, `.row-between`, `.flex`, `.grid` (2-col), `.grid-3` (3-col), `.table-wrap`, `.table`, `.table-actions`, `.max-h-220`
- **Spacing & typography**: `.mb-8`, `.mb-12`, `.mb-16`, `.mb-20`, `.mb-24`, `.mt-4`, `.mt-8`, `.mt-14`, `.mt-20`, `.mt-28`, `.p-14`, `.p-20`, `.heading-reset`, `.heading-top-reset`, `.muted`, `.mono`, `.code-pill`, `.text-strong`, `.text-xs`, `.text-sm`, `.text-xl`, `.text-green`, `.text-red`, `.text-center`
- **Forms & details**: `.input`, `.label`, `.form-inline`, `.inline-form`, `.checkbox-row`, `.choice-group`, `.choice-item`, `.details-json`
- **Buttons & badges**: `.btn`, `.btn-secondary`, `.btn-warning`, `.btn-danger`, `.btn-sm`, `.badge`, `.badge-green`, `.badge-red`, `.badge-blue`, `.badge-violet`, `.badge-indigo`, `.badge-amber`
- **Alerts & feedback**: `.alert`, `.alert-success`, `.alert-error`, `showToast(message)` JS helper
- **Async User Picker markup pattern**:
  ```blade
  <div class="user-picker js-user-picker" data-search-url="{{ route('users.search') }}">
      <input class="input js-user-search" type="text" name="user_query" value="{{ old('user_query') }}" placeholder="Type name or email to search">
      <input class="js-user-id" type="hidden" name="user_id" value="{{ old('user_id') }}">
      <div class="user-picker-results js-user-results"></div>
  </div>
  ```

## 8. Project Documentation Map
- `README.md` — Project overview, feature status, quick start, staging checklist
- `INSTALLATION.md` — Setup instructions and roadmap
- `AUTHENTICATION.md` — Auth flows and login policies
- `INTEGRATION_MANUAL.md` — External app OAuth & Single Logout integration guide
- `LECTURER_API.md` — Machine-to-machine lecturer/reference API specification
