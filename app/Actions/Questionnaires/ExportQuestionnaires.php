<?php

namespace App\Actions\Questionnaires;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\Questionnaire;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\CsvWriter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

/**
 * Exports every questionnaire round, retired vendors' included, as CSV by vendor name and then in the order the rounds
 * were added. Each export is recorded.
 */
class ExportQuestionnaires extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @return string the CSV
     *
     * @throws AuthorizationException without inventory.export or questionnaires.view
     */
    public function handle(Actor $actor): string
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'inventory.export') && $this->permission->allows($actor, 'questionnaires.view'));

        $rounds = Questionnaire::query()
            ->join('vendors', 'vendors.id', '=', 'questionnaires.vendor_id')
            ->orderByRaw('lower(vendors.name)')
            ->orderBy('questionnaires.id')
            ->select('questionnaires.*')
            ->with('vendor')
            ->get();
        $count = $rounds->count();

        $this->transaction(fn () => $this->record($actor, null, 'questionnaires.exported', "Exported {$count} questionnaire ".Str::plural('round', $count).' as CSV', [],
            ['kind' => 'questionnaires', 'filter' => [], 'rows' => $count]));

        return CsvWriter::write(
            ['Vendor', ...array_values(Questionnaire::FIELDS)],
            $rounds->map(fn (Questionnaire $round): array => [
                $round->vendor->name,
                ...array_map(fn (string $field): mixed => match ($field) {
                    'status' => $round->status->label(),
                    'hybrid_ml_kem' => $round->hybridLabel(),
                    default => $round->getAttribute($field),
                }, array_keys(Questionnaire::FIELDS)),
            ]),
        );
    }
}
