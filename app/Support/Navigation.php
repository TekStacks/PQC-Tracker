<?php

namespace App\Support;

use App\Models\User;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use Closure;

/**
 * The app's sections, in the order the sidebar lists them, each with the permission it needs. The ones marked for the
 * tray are the phone's tab bar, which shows the short label where one is given. Admin sections sit under their own
 * heading in the sidebar.
 */
class Navigation
{
    /**
     * @return list<array{key: string, label: string, short?: string, route: string, permission: string, tray: bool, admin: bool}>
     */
    public static function items(): array
    {
        return [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'route' => 'dashboard', 'permission' => 'dashboard.view', 'tray' => true, 'admin' => false],
            ['key' => 'items', 'label' => 'Items', 'route' => 'items', 'permission' => 'items.view', 'tray' => true, 'admin' => false],
            ['key' => 'review-queue', 'label' => 'Review queue', 'short' => 'Review', 'route' => 'review-queue', 'permission' => 'review_queue.view', 'tray' => true, 'admin' => false],
            ['key' => 'vendors', 'label' => 'Vendors', 'route' => 'vendors', 'permission' => 'vendors.view', 'tray' => true, 'admin' => false],
            ['key' => 'stakeholders', 'label' => 'Stakeholders', 'route' => 'stakeholders', 'permission' => 'stakeholders.view', 'tray' => false, 'admin' => false],
            ['key' => 'published', 'label' => 'Published view', 'route' => 'published', 'permission' => 'published.view', 'tray' => false, 'admin' => false],
            ['key' => 'audit-log', 'label' => 'Audit log', 'route' => 'audit-log', 'permission' => 'audit.view', 'tray' => false, 'admin' => false],
            ['key' => 'users', 'label' => 'Users', 'route' => 'users', 'permission' => 'users.view', 'tray' => false, 'admin' => true],
            ['key' => 'scan-tokens', 'label' => 'Scan tokens', 'route' => 'scan-tokens', 'permission' => 'scan_tokens.manage', 'tray' => false, 'admin' => true],
            ['key' => 'settings', 'label' => 'Settings', 'route' => 'settings', 'permission' => 'settings.view', 'tray' => false, 'admin' => true],
        ];
    }

    /**
     * The daily sections the user may open, for the sidebar.
     *
     * @return list<array{key: string, label: string, short?: string, route: string, permission: string, tray: bool, admin: bool}>
     */
    public static function sections(User $user): array
    {
        return self::permitted($user, fn (array $item): bool => ! $item['admin']);
    }

    /**
     * The admin sections the user may open, for the sidebar's Admin heading.
     *
     * @return list<array{key: string, label: string, short?: string, route: string, permission: string, tray: bool, admin: bool}>
     */
    public static function admin(User $user): array
    {
        return self::permitted($user, fn (array $item): bool => $item['admin']);
    }

    /**
     * The tray sections the user may open, for the phone's tab bar.
     *
     * @return list<array{key: string, label: string, short?: string, route: string, permission: string, tray: bool, admin: bool}>
     */
    public static function tray(User $user): array
    {
        return self::permitted($user, fn (array $item): bool => $item['tray']);
    }

    /**
     * The first section the user may open, where the home page sends them; none without a permitted section.
     *
     * @return array{key: string, label: string, short?: string, route: string, permission: string, tray: bool, admin: bool}|null
     */
    public static function home(User $user): ?array
    {
        return self::permitted($user, fn (): bool => true)[0] ?? null;
    }

    /**
     * @param  Closure(array<string, mixed>): bool  $filter
     * @return list<array{key: string, label: string, short?: string, route: string, permission: string, tray: bool, admin: bool}>
     */
    private static function permitted(User $user, Closure $filter): array
    {
        $permission = app(Permission::class);
        $actor = Actor::user($user, Channel::Web);

        return array_values(array_filter(
            self::items(),
            fn (array $item): bool => $filter($item) && $permission->allows($actor, $item['permission']),
        ));
    }

    /**
     * @param  array{route: string}  $item
     */
    public static function isActive(array $item): bool
    {
        return request()->routeIs($item['route'], $item['route'].'.*');
    }
}
