<?php

namespace App\Http\Controllers;

use App\Actions\Digest\UnsubscribeFromDigest;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use App\Support\Digest\UnsubscribeToken;
use Illuminate\Http\Response;

/**
 * The digest's unsubscribe link, reached signed out with the stakeholder's token. Opening it only asks to confirm;
 * posting to it, from the confirmation page or a mail client's one click unsubscribe, turns the stakeholder's digest
 * off. A token that does not hold a stakeholder id is refused with a 403, naming nobody.
 */
class DigestUnsubscribeController extends Controller
{
    public function show(string $token): Response
    {
        if (UnsubscribeToken::stakeholderId($token) === null) {
            return response()->view('digest.refused', status: 403);
        }

        return response()->view('digest.unsubscribe');
    }

    public function store(string $token, UnsubscribeFromDigest $unsubscribe): Response
    {
        $id = UnsubscribeToken::stakeholderId($token);
        if ($id === null) {
            return response()->view('digest.refused', status: 403);
        }

        $unsubscribe->handle(Actor::system(Channel::Web, 'Unsubscribe link'), $id);

        return response()->view('digest.unsubscribed');
    }
}
