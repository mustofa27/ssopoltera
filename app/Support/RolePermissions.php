<?php

namespace App\Support;

final class RolePermissions
{
    public const MANAGE_USERS = 'manage_users';

    public const MANAGE_ROLES = 'manage_roles';

    public const MANAGE_APPLICATIONS = 'manage_applications';

    public const MANAGE_SESSIONS = 'manage_sessions';

    public const VIEW_AUDIT_LOGS = 'view_audit_logs';

    public const MANAGE_SETTINGS = 'manage_settings';

    public const VIEW_PROFILE = 'view_profile';

    public const UPDATE_PROFILE = 'update_profile';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::MANAGE_USERS,
            self::MANAGE_ROLES,
            self::MANAGE_APPLICATIONS,
            self::MANAGE_SESSIONS,
            self::VIEW_AUDIT_LOGS,
            self::MANAGE_SETTINGS,
            self::VIEW_PROFILE,
            self::UPDATE_PROFILE,
        ];
    }

    /**
     * Permissions that must remain present on the super-admin system role.
     *
     * @return list<string>
     */
    public static function superAdminRequired(): array
    {
        return [
            self::MANAGE_USERS,
            self::MANAGE_ROLES,
        ];
    }
}
