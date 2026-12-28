<?php

namespace App\Actions\Digest;

use App\Actions\Action;
use App\Mail\MonthlyDigest;
use App\Models\Stakeholder;
use App\Queries\Digest\BuildDigest;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Mail;

/**
 * Queues a stakeholder's digest for the current month so far to the person asking, and to nobody else, marked as a
 * test. It goes even when the digest has nothing to say, so the layout and the relay can be checked.
 */
class SendTestDigest extends Action
{
    public function __construct(private Permission $permission, private BuildDigest $build) {}

    /**
     * @return string the address it went to
     *
     * @throws AuthorizationException without digests.test_send, or for anyone but a signed in person
     */
    public function handle(Actor $actor, Stakeholder $stakeholder): string
    {
        $this->guard($actor, fn (): bool => $actor->kind === ActorKind::User && $this->permission->allows($actor, 'digests.test_send'));

        return $this->transaction(function () use ($actor, $stakeholder): string {
            $address = $actor->person->email;
            Mail::to($address)->queue(new MonthlyDigest($this->build->currentMonth($actor, $stakeholder), test: true));

            $this->record($actor, $stakeholder, 'digest.test_sent', "Sent a test digest for {$stakeholder->name} to themselves");

            return $address;
        });
    }
}
