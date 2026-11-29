<x-app-layout>
    <x-slot name="header">
        <x-ganti.section-header
            title="Edit Replacement"
            :description="$replacement->displayCourseLabel()"
        />
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            @include('ganti-go.replacements.partials.wizard', [
                'formAction' => route('ganti-go.replacements.update', $replacement),
                'formMethod' => 'PATCH',
                'workflowLocked' => false,
            ])
        </div>
    </div>
</x-app-layout>
