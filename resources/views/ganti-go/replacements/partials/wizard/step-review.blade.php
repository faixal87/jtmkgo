<section data-step="5" x-show="step === 5" x-cloak class="space-y-5">
    <div>
        <h3 class="{{ $headingClass }}">Review</h3>
        <p class="mt-1 {{ $mutedClass }}">Check the details below. Use Back or the progress bar to change anything.</p>
    </div>

    <dl class="divide-y divide-[var(--color-border)] rounded-xl border border-[var(--color-border)] text-sm">
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-[var(--color-muted)]">Workflow</dt>
            <dd class="break-words text-[var(--color-text)] sm:col-span-2" x-text="alreadyImplemented ? 'Already Implemented Replacement' : 'Planned Replacement'"></dd>
        </div>
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-[var(--color-muted)]">Course</dt>
            <dd class="break-words text-[var(--color-text)] sm:col-span-2" x-text="selectedOfferingRecord?.label || '-'"></dd>
        </div>
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-[var(--color-muted)]">Class groups</dt>
            <dd class="break-words text-[var(--color-text)] sm:col-span-2" x-text="selectedClassLabels() || '-'"></dd>
        </div>
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-[var(--color-muted)]">Original class</dt>
            <dd class="break-words text-[var(--color-text)] sm:col-span-2">
                <span x-text="formatDate(originalDate)"></span>,
                <span x-text="`${originalStart || '-'} – ${originalEnd || '-'}`"></span>
                (<span x-text="durationLabel(originalStart, originalEnd)"></span>)
                <span class="block text-[var(--color-muted)]" x-text="originalVenue || 'No venue given'"></span>
            </dd>
        </div>
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-[var(--color-muted)]">Replacement</dt>
            <dd class="break-words text-[var(--color-text)] sm:col-span-2">
                <span x-text="formatDate(replacementDate)"></span>,
                <span x-text="`${replacementStart || '-'} – ${replacementEnd || '-'}`"></span>
                (<span x-text="durationLabel(replacementStart, replacementEnd)"></span>)
                <span class="block text-[var(--color-muted)]" x-text="method + (venueRequired() && replacementVenue ? ` · ${replacementVenue}` : '')"></span>
                <span x-show="mismatch()" class="block font-medium text-[var(--color-accent-text)]">Duration differs from the original class.</span>
            </dd>
        </div>
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-[var(--color-muted)]">Evidence</dt>
            <dd class="break-words text-[var(--color-text)] sm:col-span-2" x-text="evidenceName || (hasExistingEvidence ? 'Existing file kept' : 'None')"></dd>
        </div>
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-[var(--color-muted)]">Reason</dt>
            <dd class="break-words font-semibold text-[var(--color-text)] sm:col-span-2" x-text="reasonSummary()"></dd>
        </div>
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-[var(--color-muted)]">Remarks</dt>
            <dd class="whitespace-pre-line break-words text-[var(--color-text)] sm:col-span-2" x-text="remarks || '-'"></dd>
        </div>
    </dl>

    <p class="rounded-xl bg-[var(--color-accent-soft)] p-4 text-sm text-[var(--color-accent-text)]" x-text="alreadyImplemented ? 'After submitting, this record goes to a Ganti Go module admin for verification.' : 'After saving, this record stays planned until you submit the implementation.'"></p>
</section>
