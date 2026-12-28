<?php

namespace App\Support\Audit;

use App\Models\AuditEntry;
use App\Support\Actor\Actor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use LogicException;

/**
 * Writes audit entries. An entry names the Actor it is given and is only written inside an action, where it commits
 * with the change it describes.
 */
class Recorder
{
    /** Keys whose values never reach the log, at any depth; a SecretChanged value is recorded as "(changed)". */
    private const SECRET_KEYS = ['password', 'remember_token', 'secret', 'client_secret', 'token', 'api_token'];

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     *
     * @throws LogicException when called outside an action
     */
    public function record(Actor $actor, ?Model $subject, string $event, string $sentence, array $before = [], array $after = []): AuditEntry
    {
        if (! AuditNet::inAction()) {
            throw new LogicException('Audit entries are recorded inside an action.');
        }

        return $this->write($actor, $subject, $event, $sentence, $before, $after, raw: false);
    }

    /**
     * Records a change the safety net caught outside an action.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function recordRaw(Actor $actor, Model $subject, string $sentence, array $before, array $after): AuditEntry
    {
        return $this->write($actor, $subject, 'fields_changed', $sentence, $before, $after, raw: true);
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function write(Actor $actor, ?Model $subject, string $event, string $sentence, array $before, array $after, bool $raw): AuditEntry
    {
        $entry = new AuditEntry([
            'event' => $event,
            'sentence' => $sentence,
            'actor_kind' => $actor->kind->value,
            'causer_id' => $actor->person?->getKey(),
            'causer_name' => $actor->person?->name,
            'channel' => $actor->channel->value,
            'process_name' => $actor->process,
            'api_token_id' => $actor->token?->id,
            'api_token_name' => $actor->token?->name,
            'old' => $before === [] ? null : $this->mask($before),
            'attributes' => $after === [] ? null : $this->mask($after),
            'raw' => $raw,
            ...$this->requestDetails(),
        ]);

        if ($subject !== null) {
            $entry->subject()->associate($subject);
        }

        $entry->save();

        return $entry;
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private function mask(array $values): array
    {
        foreach ($values as $key => $value) {
            $values[$key] = match (true) {
                is_string($key) && in_array(strtolower($key), self::SECRET_KEYS, true) => $value instanceof SecretChanged ? '(changed)' : '********',
                is_array($value) => $this->mask($value),
                default => $value,
            };
        }

        return $values;
    }

    /**
     * The request id, IP address and user agent of a routed HTTP request; none outside one. The request id is the
     * proxy's X-Request-Id when it sends a usable one, otherwise one made for this request.
     *
     * @return array{request_id?: string, ip_address?: string|null, user_agent?: string|null}
     */
    private function requestDetails(): array
    {
        $request = app()->bound('request') ? app('request') : null;

        if (! $request instanceof Request || $request->route() === null) {
            return [];
        }

        if (! $request->attributes->has('audit_request_id')) {
            $given = (string) $request->header('X-Request-Id');
            $request->attributes->set('audit_request_id', preg_match('/^[A-Za-z0-9._-]{1,64}$/', $given) === 1 ? $given : (string) Str::uuid());
        }

        return [
            'request_id' => $request->attributes->get('audit_request_id'),
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, '') ?: null,
        ];
    }
}
