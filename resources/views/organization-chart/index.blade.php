<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-[var(--color-text)]">{{ __('organization-chart.title') }}</h1>
            <p class="mt-1 text-sm text-[var(--color-muted)]">{{ __('organization-chart.staff', ['count' => $chart['total']]) }} · {{ __('organization-chart.tracks') }}</p>
        </div>
    </x-slot>

    <div class="org-canvas py-8">
        <div
            id="organization-chart"
            class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"
            data-chart="{{ json_encode($chart, JSON_THROW_ON_ERROR) }}"
            data-labels="{{ json_encode(__('organization-chart'), JSON_THROW_ON_ERROR) }}"
            data-endpoint="{{ route('organization-chart.index') }}"
        >
            <noscript>{{ __('organization-chart.javascript_required') }}</noscript>
        </div>
    </div>
</x-app-layout>
