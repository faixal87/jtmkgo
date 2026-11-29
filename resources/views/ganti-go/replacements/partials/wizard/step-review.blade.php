<section data-step="5" x-show="step === 5" x-cloak class="space-y-5">
    <div>
        <h3 class="text-base font-semibold text-slate-950">Review</h3>
        <p class="mt-1 text-sm text-slate-500">Check the details below. Use Back or the progress bar to change anything.</p>
    </div>

    <dl class="divide-y divide-slate-200 rounded-xl border border-slate-200 text-sm">
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-slate-500">Workflow</dt>
            <dd class="break-words text-slate-950 sm:col-span-2" x-text="alreadyImplemented ? 'Already Implemented Replacement' : 'Planned Replacement'"></dd>
        </div>
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-slate-500">Course</dt>
            <dd class="break-words text-slate-950 sm:col-span-2" x-text="selectedOfferingRecord?.label || '-'"></dd>
        </div>
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-slate-500">Class groups</dt>
            <dd class="break-words text-slate-950 sm:col-span-2" x-text="selectedClassLabels() || '-'"></dd>
        </div>
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-slate-500">Original class</dt>
            <dd class="break-words text-slate-950 sm:col-span-2">
                <span x-text="formatDate(originalDate)"></span>,
                <span x-text="`${originalStart || '-'} – ${originalEnd || '-'}`"></span>
                (<span x-text="durationLabel(originalStart, originalEnd)"></span>)
                <span class="block text-slate-500" x-text="originalVenue || 'No venue given'"></span>
            </dd>
        </div>
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-slate-500">Replacement</dt>
            <dd class="break-words text-slate-950 sm:col-span-2">
                <span x-text="formatDate(replacementDate)"></span>,
                <span x-text="`${replacementStart || '-'} – ${replacementEnd || '-'}`"></span>
                (<span x-text="durationLabel(replacementStart, replacementEnd)"></span>)
                <span class="block text-slate-500" x-text="method + (venueRequired() && replacementVenue ? ` · ${replacementVenue}` : '')"></span>
                <span x-show="mismatch()" class="block font-medium text-amber-700">Duration differs from the original class.</span>
            </dd>
        </div>
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-slate-500">Evidence</dt>
            <dd class="break-words text-slate-950 sm:col-span-2" x-text="evidenceName || (hasExistingEvidence ? 'Existing file kept' : 'None')"></dd>
        </div>
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-slate-500">Reason</dt>
            <dd class="break-words font-medium text-slate-950 sm:col-span-2" x-text="reasonSummary()"></dd>
        </div>
        <div class="grid gap-1 px-4 py-3 sm:grid-cols-3">
            <dt class="font-medium text-slate-500">Remarks</dt>
            <dd class="whitespace-pre-line break-words text-slate-950 sm:col-span-2" x-text="remarks || '-'"></dd>
        </div>
    </dl>

    <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-600" x-text="alreadyImplemented ? 'After submitting, this record goes to a Ganti Go module admin for verification.' : 'After saving, this record stays planned until you submit the implementation.'"></p>
</section>
