<?php

namespace App\Livewire;

use App\Actions\Findings\AcceptFinding;
use App\Actions\Findings\BulkAcceptFindings;
use App\Actions\Findings\DismissFinding;
use App\Actions\Findings\DismissScanErrors;
use App\Actions\Findings\LinkFinding;
use App\Actions\Findings\UnlinkFinding;
use App\Exceptions\ActionRefused;
use App\Livewire\Concerns\WorksOnItems;
use App\Models\Finding;
use App\Queries\Findings\FindFinding;
use App\Queries\Findings\ListDismissedValues;
use App\Queries\Findings\ListPendingFindings;
use App\Queries\Inventory\ListItems;
use App\Support\Actor\Actor;
use App\Support\Findings\FindingFields;
use App\Support\Findings\OfferedField;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The review queue: the findings that wait for review, grouped by batch and marked New, Changed or Unreachable, each
 * with its fields beside the item's values now and a tick for each one to accept. A finding whose item changed since
 * it was shown is refused and shown again against the item now. A finding can also be dismissed, a New one linked
 * to an existing item, and a whole batch accepted with the default ticks.
 */
class ReviewQueuePage extends Component
{
    use WorksOnItems;

    /** @var array<int|string, list<string>> the ticked fields of each finding, by finding id */
    public array $ticked = [];

    /** @var array<int|string, int|null> the version of each finding's item when the page showed it, by finding id */
    #[Locked]
    public array $versions = [];

    /** @var array<int|string, string|null> the item picked to link each New finding to, by finding id */
    public array $links = [];

    /** What the last review did, or why it was refused, for the page's status line. */
    public ?string $status = null;

    public bool $refused = false;

    public function mount(): void
    {
        app(ListPendingFindings::class)->handle($this->actor());
    }

    /**
     * Accepts the finding's ticked fields. A refusal shows on the page and the finding's diff is worked out again.
     */
    public function accept(int $id): void
    {
        $actor = $this->actor();
        $this->status = null;
        $this->refused = false;
        $finding = app(FindFinding::class)->handle($actor, $id);
        $label = $this->label($finding);
        $neighbor = $this->neighbor($actor, $id);

        try {
            app(AcceptFinding::class)->handle($actor, $finding, ['fields' => $this->ticked[$id] ?? []], $this->versions[$id] ?? null);
        } catch (ActionRefused $e) {
            $this->status = $e->getMessage();
            $this->refused = true;
            unset($this->ticked[$id], $this->versions[$id]);
            $this->dispatch('focus-element', selector: '#review-queue-status');

            return;
        } catch (ValidationException $e) {
            $this->dispatch('focus-element', selector: "#finding-{$id}-error");

            throw ValidationException::withMessages(["finding.{$id}" => collect($e->errors())->flatten()->all()]);
        }

        unset($this->ticked[$id], $this->versions[$id]);
        $this->status = "Accepted the finding for {$label}.";
        $this->moveTo($neighbor);
    }

    /**
     * Dismisses the finding. A refusal shows on the page.
     */
    public function dismiss(int $id): void
    {
        $actor = $this->actor();
        $finding = app(FindFinding::class)->handle($actor, $id);
        $neighbor = $this->neighbor($actor, $id);

        $this->attempt($id, function () use ($actor, $finding): string {
            app(DismissFinding::class)->handle($actor, $finding);

            return "Dismissed the finding for {$this->label($finding)}. The same values stay out of the queue until a scan reports something else.";
        }, $neighbor);
    }

    /**
     * Links the New finding to the picked item, whose host and port then show in its diff. Focus stays on the
     * finding; a refusal shows under its picker.
     */
    public function link(int $id): void
    {
        $actor = $this->actor();
        $finding = app(FindFinding::class)->handle($actor, $id);
        $this->status = null;
        $this->refused = false;

        try {
            $item = app(LinkFinding::class)->handle($actor, $finding, ['item' => $this->links[$id] ?? null]);
        } catch (ActionRefused|ValidationException $e) {
            $this->dispatch('focus-element', selector: "#finding-{$id}-link-error");

            throw ValidationException::withMessages([
                "link.{$id}" => $e instanceof ActionRefused ? [$e->getMessage()] : collect($e->errors())->flatten()->all(),
            ]);
        }

        unset($this->ticked[$id], $this->versions[$id]);
        $this->status = "Linked the finding for {$this->label($finding)} to {$item->label()}. Accepting it moves {$item->label()} to {$finding->host}:{$finding->port}.";
        $this->dispatch('focus-element', selector: "#finding-{$id}-heading");
    }

    /**
     * Takes the link off the finding, so accepting it creates a new item again.
     */
    public function unlink(int $id): void
    {
        $actor = $this->actor();
        $finding = app(FindFinding::class)->handle($actor, $id);
        $item = $finding->linkedItem;

        $this->attempt($id, function () use ($actor, $finding, $item, $id): string {
            app(UnlinkFinding::class)->handle($actor, $finding);
            $this->links[$id] = null;

            return "Unlinked the finding for {$this->label($finding)} from {$item?->label()}. Accepting it creates a new item.";
        }, "#finding-{$id}-heading");
    }

    /**
     * Accepts every finding in the batch with its default ticks, then says how many landed and which were left.
     */
    public function acceptBatch(int $id): void
    {
        $actor = $this->actor();
        $this->status = null;
        $this->refused = false;
        $batch = app(ListPendingFindings::class)->handle($actor)->firstWhere('id', $id);

        if ($batch === null) {
            $this->status = 'Nothing in this batch waits for review.';
            $this->refused = true;
            $this->dispatch('focus-element', selector: '#review-queue-status');

            return;
        }

        $labels = $batch->findings->mapWithKeys(fn (Finding $finding): array => [$finding->id => "{$finding->host}:{$finding->port}"]);
        $result = app(BulkAcceptFindings::class)->handle($actor, $batch);

        foreach ($batch->findings as $finding) {
            unset($this->ticked[$finding->id], $this->versions[$finding->id], $this->links[$finding->id]);
        }

        $this->status = sprintf('Accepted %d %s from %s.', $result->accepted, $result->accepted === 1 ? 'finding' : 'findings', $batch->scanToken->name);

        if ($result->refused !== []) {
            $this->refused = true;
            $this->status .= ' Left for review: '.implode(', ', array_map(
                fn (array $refusal): string => "{$labels[$refusal['finding']]} ({$refusal['reason']})", $result->refused));
        }

        $this->dispatch('focus-element', selector: '#review-queue-status');
    }

    /**
     * Dismisses the batch's New findings that carry a scan error.
     */
    public function dismissScanErrors(int $id): void
    {
        $actor = $this->actor();
        $batch = app(ListPendingFindings::class)->handle($actor)->firstWhere('id', $id);
        $count = $batch === null ? 0 : app(DismissScanErrors::class)->handle($actor, $batch);

        $this->refused = false;
        $this->status = sprintf('Dismissed %d %s with a scan error.', $count, $count === 1 ? 'finding' : 'findings');
        $this->dispatch('focus-element', selector: '#review-queue-status');
    }

    /**
     * Runs a review of one finding, showing what it did or why it was refused, and works the finding out again. Focus
     * goes to the given element when it lands, else to the status line, as it does on a refusal.
     *
     * @param  Closure(): string  $review  returns what it did
     * @param  string|null  $focus  the element to focus when the review lands
     */
    private function attempt(int $id, Closure $review, ?string $focus = null): void
    {
        $this->status = null;
        $this->refused = false;

        try {
            $this->status = $review();
        } catch (ActionRefused $e) {
            $this->status = $e->getMessage();
            $this->refused = true;
            $focus = null;
        }

        unset($this->ticked[$id], $this->versions[$id]);
        $this->moveTo($focus);
    }

    /**
     * The heading of the finding after this one on the page, else the one before; null when it is the only one.
     */
    private function neighbor(Actor $actor, int $id): ?string
    {
        $ids = app(ListPendingFindings::class)->handle($actor)->flatMap->findings->pluck('id')->values();
        $at = $ids->search($id);
        $next = $at === false ? null : ($ids->get($at + 1) ?? $ids->get($at - 1));

        return $next === null ? null : "#finding-{$next}-heading";
    }

    /**
     * Focuses a finding's heading where the page already is, or the status line, scrolling to it, when there is none.
     */
    private function moveTo(?string $selector): void
    {
        $selector === null
            ? $this->dispatch('focus-element', selector: '#review-queue-status')
            : $this->dispatch('focus-element', selector: $selector, keep: true);
    }

    private function label(Finding $finding): string
    {
        return $finding->item?->label() ?? $finding->values['system_name'] ?? "{$finding->host}:{$finding->port}";
    }

    public function render(): View
    {
        $batches = app(ListPendingFindings::class)->handle($this->actor());
        $dismissed = app(ListDismissedValues::class)->handle($this->actor(), $batches->flatMap->findings);
        $offered = [];

        foreach ($batches as $batch) {
            foreach ($batch->findings as $finding) {
                $item = $finding->reviewedItem();
                $offered[$finding->id] = FindingFields::offered($finding, $item, $dismissed[$finding->id]);

                if (! array_key_exists($finding->id, $this->versions)) {
                    $this->versions[$finding->id] = $item?->version;
                    $this->links[$finding->id] = $finding->linked_item_id === null ? null : (string) $finding->linked_item_id;
                    $this->ticked[$finding->id] = array_values(array_map(
                        fn (OfferedField $field): string => $field->field,
                        array_filter($offered[$finding->id], fn (OfferedField $field): bool => $field->ticked),
                    ));
                }
            }
        }

        return view('livewire.review-queue-page', [
            'batches' => $batches,
            'offered' => $offered,
            'linkable' => app(ListItems::class)->handle($this->actor()),
        ]);
    }
}
