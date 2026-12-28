<?php

namespace App\Queries\Alerts;

use App\Models\Item;
use App\Models\Questionnaire;
use App\Queries\ChecksPermission;
use App\Queries\Users\ActiveAdminEmails;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Alerts\DueAlert;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Who hears about each alert. An item's alert goes to its active stakeholders, the active stakeholders of its vendor
 * unless the vendor is retired, and every active Admin. A questionnaire round's alert goes to its vendor's active
 * stakeholders and every active Admin. A finding's alert goes to the active Admins only. Addresses are compared
 * without case, so one person is listed once.
 */
class AlertRecipients
{
    use ChecksPermission;

    public function __construct(private Permission $permission, private ActiveAdminEmails $activeAdmins) {}

    /**
     * @param  list<DueAlert>  $alerts
     * @return list<list<string>> lower case email addresses, in the order of the alerts given
     *
     * @throws AuthorizationException without stakeholders.view or users.view
     */
    public function handle(Actor $actor, array $alerts): array
    {
        $this->ensurePermitted($this->permission->allows($actor, 'stakeholders.view') && $this->permission->allows($actor, 'users.view'));

        $admins = $this->activeAdmins->handle($actor);

        return array_map(fn (DueAlert $alert): array => $this->stakeholders($alert)
            ->merge($admins)
            ->map(fn (string $email): string => Str::lower($email))
            ->unique()
            ->values()
            ->all(), $alerts);
    }

    /**
     * The active stakeholders the alert's subject reaches.
     *
     * @return Collection<int, string>
     */
    private function stakeholders(DueAlert $alert): Collection
    {
        $subject = $alert->subject;
        if ($subject instanceof Questionnaire) {
            return $subject->vendor->stakeholders()->whereNull('deactivated_at')->pluck('email');
        }
        if (! $subject instanceof Item) {
            return collect();
        }

        $stakeholders = $subject->stakeholders()->whereNull('deactivated_at')->pluck('email');

        if ($subject->vendor !== null && $subject->vendor->retired_at === null) {
            $stakeholders = $stakeholders->merge($subject->vendor->stakeholders()->whereNull('deactivated_at')->pluck('email'));
        }

        return $stakeholders;
    }
}
