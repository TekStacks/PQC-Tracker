<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use Illuminate\Validation\ValidationException;

/**
 * What the item and vendor screens share: the signed in person as the Actor, an action's field errors placed on the form, and
 * moving focus.
 */
trait WorksOnItems
{
    /**
     * The signed in person as the Actor for this request; a signed out visitor gets a 403.
     */
    private function actor(): Actor
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403, 'Not allowed.');

        return Actor::user($user, Channel::Web);
    }

    /**
     * The action's errors keyed by the form's fields, so each shows under its input, with focus sent to the first.
     */
    private function onForm(ValidationException $e): ValidationException
    {
        $this->focus('[aria-invalid="true"]');

        return ValidationException::withMessages(
            collect($e->errors())->mapWithKeys(fn (array $messages, string $field): array => ["form.{$field}" => $messages])->all(),
        );
    }

    /**
     * Asks the page to move focus to the element the selector names once this response is on the page.
     */
    private function focus(string $selector): void
    {
        $this->dispatch('focus-element', selector: $selector);
    }
}
