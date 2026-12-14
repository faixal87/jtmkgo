<x-app-layout>
    <div
        id="organization-chart"
        data-chart="{{ json_encode($chart, JSON_THROW_ON_ERROR) }}"
        data-labels="{{ json_encode(__('organization-chart'), JSON_THROW_ON_ERROR) }}"
        data-endpoint="{{ route('organization-chart.index') }}"
    >
        <noscript>{{ __('organization-chart.javascript_required') }}</noscript>
    </div>
</x-app-layout>
