<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-7xl mx-auto">
    <div class="flex min-w-0 items-center gap-1 mb-8">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 min-w-0">Dashboard</h1>
        <x-help-button />
    </div>

    <livewire:welcome />
    <x-help-panel name="dashboard" />

    @php
        $card = 'bg-white dark:bg-gray-800 rounded-xl shadow-sm';
        $focus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500';
        $hover = 'hover:bg-gray-50 dark:hover:bg-gray-700/60';
        $label = 'block text-sm font-medium text-gray-600 dark:text-gray-300';
        $big = 'block text-3xl font-bold tabular-nums mt-1';
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <a href="{{ route('items') }}" class="{{ $card }} {{ $focus }} {{ $hover }} block p-5">
            <span class="{{ $label }}">Active items</span>
            <span class="{{ $big }} text-gray-900 dark:text-gray-50">{{ $counts->active }}</span>
        </a>

        <x-dashboard.count-list title="Priority" :rows="$priorities" />

        <x-dashboard.count-list title="Remediation status" :rows="$statuses" />

        <a href="{{ route('items', ['pq' => 'yes']) }}" class="{{ $card }} {{ $focus }} {{ $hover }} block p-5">
            <span class="{{ $label }}">PQ hybrid</span>
            @if ($counts->pqHybridPercent() === null)
                <span class="block text-base text-gray-600 dark:text-gray-300 mt-2">No active items</span>
            @else
                <span class="{{ $big }} text-gray-900 dark:text-gray-50">{{ $counts->pqHybridPercent() }}%</span>
                <span class="block text-sm text-gray-600 dark:text-gray-300">{{ $counts->pqHybrid }} of {{ $counts->active }} active items</span>
                <span class="block h-2 mt-3 rounded-full bg-gray-200 dark:bg-gray-700 overflow-hidden" aria-hidden="true"><span class="block h-full bg-brand-600" style="width: {{ $counts->pqHybridPercent() }}%"></span></span>
            @endif
        </a>

        <x-dashboard.count-list title="Certificate expiry" :rows="$expiry" />

        <a href="{{ route('items', ['overdue' => 'yes']) }}" class="{{ $card }} {{ $focus }} {{ $hover }} block p-5">
            <span class="{{ $label }}">Overdue</span>
            <span class="{{ $big }} {{ $counts->overdue > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-50' }}">{{ $counts->overdue }}</span>
        </a>

        @if ($canReview)
            <a href="{{ route('review-queue') }}" class="{{ $card }} {{ $focus }} {{ $hover }} block p-5">
                <span class="{{ $label }}">Findings waiting</span>
                <span class="{{ $big }} text-gray-900 dark:text-gray-50">{{ $counts->pendingFindings }}</span>
            </a>
        @else
            <div class="{{ $card }} p-5">
                <span class="{{ $label }}">Findings waiting</span>
                <span class="{{ $big }} text-gray-900 dark:text-gray-50">{{ $counts->pendingFindings }}</span>
            </div>
        @endif
    </div>

    @if ($questionnaires !== null)
        <section aria-labelledby="dashboard-questionnaires" class="{{ $card }} mt-4 p-2">
            <h2 id="dashboard-questionnaires" class="text-sm font-medium text-gray-600 dark:text-gray-300 px-3 pt-2 mb-1">Questionnaires</h2>
            @if ($questionnaires->isEmpty())
                <p class="px-3 py-2 text-sm">No active vendors.</p>
            @else
                <ul class="grid md:grid-cols-2 gap-x-4">
                    @foreach ($questionnaires as $vendor)
                        <li wire:key="dashboard-questionnaire-{{ $vendor->id }}">
                            <a href="{{ route('vendors.show', $vendor->id) }}" class="flex flex-wrap items-center justify-between gap-x-3 min-h-11 rounded-lg px-3 py-1 text-sm text-gray-700 dark:text-gray-200 {{ $hover }} {{ $focus }}">
                                <span class="font-medium text-gray-900 dark:text-gray-50 [overflow-wrap:anywhere]">{{ $vendor->name }}</span>
                                @php($round = $vendor->statusQuestionnaire())
                                @if ($round === null)
                                    <span class="text-gray-600 dark:text-gray-300">No rounds</span>
                                @else
                                    <span class="[overflow-wrap:anywhere]">{{ $round->round_label }}: <span class="font-semibold text-gray-900 dark:text-gray-50">{{ $round->status->label() }}</span></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
</div>
