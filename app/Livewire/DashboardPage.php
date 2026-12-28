<?php

namespace App\Livewire;

use App\Enums\Priority;
use App\Enums\RemediationStatus;
use App\Livewire\Concerns\WorksOnItems;
use App\Queries\Inventory\InventoryCounts;
use App\Queries\Questionnaires\ListQuestionnaireStatuses;
use App\Support\Abilities\Permission;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * The dashboard: the active items counted by priority, by remediation status, with PQ hybrid, by certificate expiry
 * and overdue, each count opening the items list with its filter, and the findings waiting for review, which open the
 * review queue for those who may review, and each active vendor's questionnaire status: its latest round sent, else
 * its latest round.
 */
class DashboardPage extends Component
{
    use WorksOnItems;

    public function render(): View
    {
        $counts = app(InventoryCounts::class)->handle($this->actor());
        $canSeeQuestionnaires = app(Permission::class)->allows($this->actor(), 'questionnaires.view');

        return view('livewire.dashboard-page', [
            'counts' => $counts,
            'questionnaires' => $canSeeQuestionnaires ? app(ListQuestionnaireStatuses::class)->handle($this->actor()) : null,
            'canReview' => app(Permission::class)->allows($this->actor(), 'review_queue.view'),
            'priorities' => collect(Priority::cases())->map(fn (Priority $priority): array => [
                'label' => $priority->label(), 'count' => $counts->byPriority[$priority->value], 'filter' => ['priority' => $priority->value],
            ])->all(),
            'statuses' => collect(RemediationStatus::cases())->map(fn (RemediationStatus $status): array => [
                'label' => $status->label(), 'count' => $counts->byStatus[$status->value], 'filter' => ['status' => $status->value],
            ])->all(),
            'expiry' => collect(['expired' => 'Expired', '30' => 'Within 30 days', '60' => 'Within 60 days', '90' => 'Within 90 days'])
                ->map(fn (string $label, string|int $window): array => [
                    'label' => $label, 'count' => $counts->expiry[$window], 'filter' => ['expiry' => (string) $window],
                ])->values()->all(),
        ]);
    }
}
