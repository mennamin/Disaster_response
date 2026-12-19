<?php
declare(strict_types=1);

/**
 * AccessPolicy - one place that says which role may do what.
 *
 * Works with the role names stored in the users table and returned by
 * PageAuth::role(): admin, incident_managment (also accepted as
 * incident_manager / incidentmanagment), department, reporter.
 * Edit the table below if the team's permissions are different.
 */
class AccessPolicy
{
    private const PERMISSIONS = [
        'allocate'            => ['admin', 'incident_manager'],
        'release_allocation'  => ['admin', 'incident_manager'],
        'view_allocations'    => ['admin', 'incident_manager', 'department'],
        'view_supplies'       => ['admin', 'incident_manager', 'department'],
        'create_supply'       => ['admin', 'department'],
        'update_own_supply'   => ['admin', 'department'],
        'update_any_supply'   => ['admin'],
        'delete_supply'       => ['admin'],
        'adjust_stock'        => ['admin', 'department'],
    ];

    public static function normalizeRole(?string $role): ?string
    {
        if ($role === null) {
            return null;
        }

        $role = strtolower(trim($role));
        $role = (string)preg_replace('/[\s\-]+/', '_', $role);

        if ($role === '') {
            return null;
        }

        // The users table spells it "incident_managment"; accept the other spellings too.
        if (in_array(str_replace('_', '', $role), ['incidentmanager', 'incidentmanagment', 'incidentmanagement'], true)) {
            return 'incident_manager';
        }

        return $role;
    }

    public static function can(?string $role, string $permission): bool
    {
        $role = self::normalizeRole($role);

        if ($role === null || !isset(self::PERMISSIONS[$permission])) {
            return false;
        }

        return in_array($role, self::PERMISSIONS[$permission], true);
    }
}
