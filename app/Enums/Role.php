<?php

namespace App\Enums;

use App\Support\Abilities\AbilityRegistry;

/**
 * A user's role, which decides the permissions they hold. Admin holds every registered permission; the others hold
 * the ones listed here, and Editor holds everything Viewer holds.
 */
enum Role: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case Viewer = 'viewer';
    case PublishedViewer = 'published_viewer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Editor => 'Editor',
            self::Viewer => 'Viewer',
            self::PublishedViewer => 'Published viewer',
        };
    }

    /**
     * The permission keys this role holds.
     *
     * @return list<string>
     */
    public function permissions(AbilityRegistry $registry): array
    {
        return match ($this) {
            self::Admin => $registry->all(),
            self::Editor => [...self::Viewer->permissions($registry), 'items.edit', 'vendors.edit', 'inventory.import',
                'review_queue.view', 'findings.review', 'stakeholders.edit', 'questionnaires.edit'],
            self::Viewer => ['dashboard.view', 'published.view', 'audit.view', 'items.view', 'vendors.view', 'inventory.export',
                'stakeholders.view', 'questionnaires.view'],
            self::PublishedViewer => ['published.view'],
        };
    }
}
