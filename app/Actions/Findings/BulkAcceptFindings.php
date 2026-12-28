<?php

namespace App\Actions\Findings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Enums\FindingStatus;
use App\Exceptions\ActionRefused;
use App\Models\Finding;
use App\Models\FindingBatch;
use App\Models\Item;
use App\Queries\Findings\ListDismissedValues;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Findings\BulkAcceptResult;
use App\Support\Findings\FindingFields;
use App\Support\Findings\OfferedField;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Accepts every pending finding in a batch with the fields ticked by default, against each item as it is now. A
 * finding that cannot be accepted is left pending and the rest still land.
 */
class BulkAcceptFindings extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission, private AcceptFinding $accept, private ListDismissedValues $dismissed) {}

    /**
     * @throws AuthorizationException without findings.review
     */
    public function handle(Actor $actor, FindingBatch $batch): BulkAcceptResult
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'findings.review'));

        return $this->transaction(function () use ($actor, $batch): BulkAcceptResult {
            $accepted = 0;
            $refused = [];
            $findings = Finding::query()->where('finding_batch_id', $batch->id)->where('status', FindingStatus::Pending)
                ->orderBy('row')->orderBy('id')->get();
            $dismissed = $this->dismissed->handle($actor, $findings);

            foreach ($findings as $finding) {
                $itemId = $finding->reviewedItemId();
                $item = $itemId === null ? null : Item::query()->find($itemId);
                $ticked = array_map(fn (OfferedField $field): string => $field->field,
                    array_filter(FindingFields::offered($finding, $item, $dismissed[$finding->id]), fn (OfferedField $field): bool => $field->ticked));

                try {
                    $this->accept->handle($actor, $finding, ['fields' => array_values($ticked)], $item?->version);
                    $accepted++;
                } catch (ActionRefused $e) {
                    $refused[] = ['finding' => $finding->id, 'reason' => $e->getMessage()];
                } catch (ValidationException $e) {
                    $refused[] = ['finding' => $finding->id, 'reason' => collect($e->errors())->flatten()->first()];
                }
            }

            return new BulkAcceptResult($accepted, $refused);
        });
    }
}
