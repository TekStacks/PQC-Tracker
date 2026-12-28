<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\PublishedViewSettings;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\PublishedFields;
use App\Support\PublishedFieldsRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Chooses the item fields the published view shows. Saving the fields it already shows writes nothing.
 */
class SetPublishedFields extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<int, mixed>  $fields  the fields to show, from the published field choices
     * @return bool whether it changed
     *
     * @throws AuthorizationException without published_fields.update
     * @throws ValidationException under `fields` when none is given or one is not a choice
     */
    public function handle(Actor $actor, array $fields): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'published_fields.update'));

        $chosen = PublishedFieldsRules::validate($fields);
        $before = PublishedFields::visible();
        if ($chosen === $before) {
            return false;
        }

        $this->transaction(function () use ($actor, $before, $chosen): void {
            $settings = PublishedViewSettings::current() ?? new PublishedViewSettings;
            $settings->fill(['visible_fields' => $chosen])->save();

            $this->record($actor, $settings, 'published_fields.updated', 'Changed the published view fields',
                ['fields' => $before], ['fields' => $chosen]);
        });

        return true;
    }
}
