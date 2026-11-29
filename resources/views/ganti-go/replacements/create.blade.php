<x-app-layout>
    <x-slot name="header">
        <x-ganti.section-header
            title="Create Replacement"
            description="Choose the workflow type to open the step-by-step replacement form."
        />
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-6xl space-y-8 px-4 sm:px-6 lg:px-8">
            @if (! $activeSemester)
                <x-empty-state
                    title="No current academic semester has been configured."
                    message="Ask an Academic Core administrator to activate the current semester before creating replacement records."
                />
            @elseif ($offerings->isEmpty())
                <x-empty-state
                    title="No subject offerings are available for the current semester."
                    message="Add active Academic Core subject offerings before creating replacement records."
                />
            @else
                @include('ganti-go.replacements.partials.wizard', [
                    'formAction' => route('ganti-go.replacements.store'),
                    'formMethod' => 'POST',
                    'workflowLocked' => true,
                ])
            @endif
        </div>
    </div>
</x-app-layout>
