<?php

namespace App\Support\Audit;

use App\Models\AuditEntry;
use App\Support\Actor\ResolveActor;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * The model level safety net. Every change belongs in an action that records its own entry; a model created,
 * updated, deleted or restored outside one still gets a raw `fields_changed` entry here, and the test suite fails on
 * any raw entry. Query builder writes fire no model events, so the net cannot see them.
 */
class AuditNet
{
    public const EVENTS = ['eloquent.created: *', 'eloquent.updated: *', 'eloquent.deleted: *', 'eloquent.restored: *'];

    /** Models whose rows are a record in their own right, not a change anyone made. */
    private const UNWATCHED = [AuditEntry::class];

    /** Columns the framework maintains on its own, such as the remember token it rotates on sign out. */
    private const HOUSEKEEPING = ['updated_at', 'remember_token'];

    private static int $actionDepth = 0;

    private static int $suspended = 0;

    private static int $rawEntries = 0;

    /** @var list<string> */
    private static array $rawSentences = [];

    public function __construct(private Recorder $recorder, private ResolveActor $resolve) {}

    public static function enterAction(): void
    {
        self::$actionDepth++;
    }

    public static function leaveAction(): void
    {
        self::$actionDepth = max(0, self::$actionDepth - 1);
    }

    public static function inAction(): bool
    {
        return self::$actionDepth > 0;
    }

    /**
     * Runs the closure with the net off. For test setup such as factories, never for app changes.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public static function suspend(Closure $work): mixed
    {
        self::$suspended++;

        try {
            return $work();
        } finally {
            self::$suspended--;
        }
    }

    public static function rawEntries(): int
    {
        return self::$rawEntries;
    }

    /**
     * @return list<string>
     */
    public static function rawSentences(): array
    {
        return self::$rawSentences;
    }

    public static function resetRawEntries(): void
    {
        self::$rawEntries = 0;
        self::$rawSentences = [];
    }

    /**
     * Wildcard listener for the model events in EVENTS.
     *
     * @param  array<int, mixed>  $payload
     */
    public function handle(string $event, array $payload): void
    {
        $model = $payload[0] ?? null;

        if (! $model instanceof Model || self::inAction() || self::$suspended > 0
            || array_any(self::UNWATCHED, fn (string $class): bool => $model instanceof $class)) {
            return;
        }

        [$before, $after] = match (true) {
            str_starts_with($event, 'eloquent.created') => [[], $model->getAttributes()],
            str_starts_with($event, 'eloquent.deleted') => [$model->getRawOriginal(), []],
            default => [array_intersect_key($model->getPrevious(), $model->getChanges()), $model->getChanges()],
        };

        $before = array_diff_key($before, array_flip(self::HOUSEKEEPING));
        $after = array_diff_key($after, array_flip(self::HOUSEKEEPING));

        if (str_starts_with($event, 'eloquent.updated') && $after === []) {
            return;
        }

        $sentence = 'Fields changed on '.class_basename($model).' '.$model->getKey().': '.implode(', ', array_keys($after ?: $before));

        $this->recorder->recordRaw($this->resolve->current(), $model, $sentence, $before, $after);

        self::$rawEntries++;

        // Sentences are kept only for the test guard's message, so a long running worker holds none.
        if (app()->runningUnitTests()) {
            self::$rawSentences[] = $sentence;
        }
    }
}
