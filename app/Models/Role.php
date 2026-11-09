<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'sidebar_menus', 'action_controls', 'is_active', 'is_system', 'system_role_slug'];

    protected $casts = [
        'sidebar_menus' => 'array',
        'action_controls' => 'array',
    ];

    // Hierarchy levels (lower number = higher authority)
    public const HIERARCHY = [
        'root_admin'   => 1,
        'system_admin' => 2,
        'super_admin'  => 3,
        'admin'        => 4,
    ];

    public const DEFAULT_LEVEL = 5;

    public static function hierarchyLevel(?string $slug): int
    {
        if (!$slug) {
            return self::DEFAULT_LEVEL;
        }
        return self::HIERARCHY[$slug] ?? self::DEFAULT_LEVEL;
    }

    public static function isAbove(?string $roleA, ?string $roleB): bool
    {
        return self::hierarchyLevel($roleA) < self::hierarchyLevel($roleB);
    }

    public static function isBelow(?string $roleA, ?string $roleB): bool
    {
        return self::hierarchyLevel($roleA) > self::hierarchyLevel($roleB);
    }

    public static function isAtOrBelow(?string $roleA, ?string $roleB): bool
    {
        return self::hierarchyLevel($roleA) >= self::hierarchyLevel($roleB);
    }

    /**
     * Slugs of roles that are strictly subordinate to the given user's role.
     * Used for user management listing and assignable roles in user creation.
     */
    public static function subordinateRoleSlugsFor(User $user): array
    {
        if ($user->isRootAdmin()) {
            return static::pluck('slug')->all();
        }

        $userLevel = self::hierarchyLevel($user->role);
        return static::where('slug', '!=', 'root_admin')
            ->get()
            ->filter(fn($r) => self::hierarchyLevel($r->slug) > $userLevel)
            ->pluck('slug')
            ->values()
            ->all();
    }

    /**
     * Slugs of roles visible to the given user in Role Management.
     * Root Administrator sees all roles.
     * Non-root users see roles at or below their level, but NEVER root_admin.
     */
    public static function visibleRoleSlugsFor(User $user): array
    {
        if ($user->isRootAdmin()) {
            return static::pluck('slug')->all();
        }

        $userLevel = self::hierarchyLevel($user->role);
        return static::where('slug', '!=', 'root_admin')
            ->get()
            ->filter(fn($r) => self::hierarchyLevel($r->slug) >= $userLevel)
            ->pluck('slug')
            ->values()
            ->all();
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'role', 'slug');
    }

    public function parentRole()
    {
        return $this->belongsTo(Role::class, 'system_role_slug', 'slug');
    }

    public function customRoles()
    {
        return $this->hasMany(Role::class, 'system_role_slug', 'slug');
    }

    /**
     * Return all role slugs matching a system role template (including the system role itself
     * and any custom roles linked to it via system_role_slug).
     *
     * @param string $systemRoleSlug
     * @return array<string>
     */
    public static function slugsForSystemRole(string $systemRoleSlug): array
    {
        return static::where('slug', $systemRoleSlug)
            ->orWhere('system_role_slug', $systemRoleSlug)
            ->pluck('slug')
            ->all();
    }
}
