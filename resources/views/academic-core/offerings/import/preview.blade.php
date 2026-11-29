@php
    $summary = $plan->summary();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-[var(--color-text)]">Import Preview</h2>
            <p class="mt-1 text-sm text-[var(--color-muted)]">{{ $semester->name }} ({{ $semester->academic_session }}) &middot; {{ $programme->code }}. Nothing has been saved yet.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-stat-card label="New subjects" :value="$summary['new_subjects']" tone="blue" />
                <x-stat-card label="New class groups" :value="$summary['new_class_groups']" tone="purple" />
                <x-stat-card label="Offerings to create" :value="$summary['offerings_to_create']" tone="emerald" />
                <x-stat-card label="Offerings to update" :value="$summary['offerings_to_update']" tone="amber" />
            </div>

            <p class="text-sm text-[var(--color-muted)]">
                {{ $summary['class_links'] }} class link(s) will be added. {{ $summary['unchanged_offerings'] }} offering(s) are already up to date.
            </p>

            @if ($plan->errors !== [])
                <div class="rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200">
                    <p class="font-semibold">{{ count($plan->errors) }} error(s) must be fixed before importing:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($plan->errors as $error)
                            <li class="break-words">{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($plan->warnings !== [])
                <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200">
                    <p class="font-semibold">{{ count($plan->warnings) }} warning(s):</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($plan->warnings as $warning)
                            <li class="break-words">{{ $warning }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($plan->newSubjects !== [])
                <section class="enterprise-card rounded-xl border p-4 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-[var(--color-muted)]">New subjects</h3>
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-[var(--color-border)] text-sm">
                            <thead class="text-left text-xs font-semibold uppercase tracking-wide text-[var(--color-muted)]">
                                <tr><th class="px-3 py-2">Code</th><th class="px-3 py-2">Name</th><th class="px-3 py-2">Credit hour</th></tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--color-border)]">
                                @foreach ($plan->newSubjects as $subject)
                                    <tr>
                                        <td class="px-3 py-2 font-medium text-[var(--color-text)]">{{ $subject['course_code'] }}</td>
                                        <td class="px-3 py-2 text-[var(--color-muted)]">{{ $subject['course_name'] }}</td>
                                        <td class="px-3 py-2 text-[var(--color-muted)]">{{ $subject['credit_hour'] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @if ($plan->newClassGroups !== [])
                <section class="enterprise-card rounded-xl border p-4 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-[var(--color-muted)]">New class groups</h3>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($plan->newClassGroups as $group)
                            <span class="rounded-lg border border-[var(--color-border)] px-3 py-1 text-sm text-[var(--color-text)]">
                                {{ $group['class_name'] }}<span class="text-[var(--color-muted)]">{{ $group['current_semester'] ? ' - sem '.$group['current_semester'] : '' }}</span>
                            </span>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($plan->offerings !== [])
                <section class="enterprise-card rounded-xl border p-4 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-[var(--color-muted)]">Offerings</h3>
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-[var(--color-border)] text-sm">
                            <thead class="text-left text-xs font-semibold uppercase tracking-wide text-[var(--color-muted)]">
                                <tr>
                                    <th class="px-3 py-2">Subject</th>
                                    <th class="px-3 py-2">Action</th>
                                    <th class="px-3 py-2">Offered semester</th>
                                    <th class="px-3 py-2">Classes to link</th>
                                    <th class="px-3 py-2">Coordinator</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--color-border)]">
                                @foreach ($plan->offerings as $offering)
                                    <tr>
                                        <td class="px-3 py-2">
                                            <div class="font-medium text-[var(--color-text)]">{{ $offering['course_code'] }}</div>
                                            <div class="text-[var(--color-muted)]">{{ $offering['course_name'] }}</div>
                                        </td>
                                        <td class="px-3 py-2 text-[var(--color-muted)]">{{ $offering['offering_id'] === null ? 'Create' : 'Add classes' }}</td>
                                        <td class="px-3 py-2 text-[var(--color-muted)]">{{ $offering['offered_semester'] ?? '-' }}</td>
                                        <td class="px-3 py-2 break-words text-[var(--color-muted)]">{{ implode(', ', $offering['class_names']) ?: '-' }}</td>
                                        <td class="px-3 py-2 text-[var(--color-muted)]">{{ $offering['coordinator']['name'] ?? 'Not assigned' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            <div class="flex flex-wrap gap-3">
                @if ($plan->hasErrors())
                    <button type="button" disabled class="theme-button-primary cursor-not-allowed rounded-lg px-4 py-2 text-xs font-semibold uppercase tracking-widest opacity-50">Confirm Import</button>
                @else
                    <form method="POST" action="{{ route('academic-core.offerings.import.store') }}">
                        @csrf
                        <x-primary-button>Confirm Import</x-primary-button>
                    </form>
                @endif
                <a href="{{ route('academic-core.offerings.import.create') }}" class="theme-button-secondary rounded-lg px-4 py-2 text-xs font-semibold uppercase tracking-widest">Upload Another File</a>
            </div>
        </div>
    </div>
</x-app-layout>
