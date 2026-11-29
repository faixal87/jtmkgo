<section data-step="2" x-show="step === 2" x-cloak class="space-y-5">
    <div>
        <h3 class="text-base font-semibold text-slate-950">Original Class</h3>
        <p class="mt-1 text-sm text-slate-500">Record the original class session that requires replacement.</p>
    </div>

    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <x-input-label for="original_class_date" value="Original Class Date" />
            <x-text-input id="original_class_date" name="original_class_date" type="date" x-model="originalDate" class="mt-1 block w-full" required />
            <x-input-error :messages="$errors->get('original_class_date')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="original_venue" value="Original Venue" />
            <x-text-input id="original_venue" name="original_venue" x-model="originalVenue" class="mt-1 block w-full" placeholder="e.g. BK 3 / Lab 2 / Online" />
            <x-form-helper>Use the venue or delivery platform from the original timetable.</x-form-helper>
            <x-input-error :messages="$errors->get('original_venue')" class="mt-2" />
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <x-input-label for="original_start_time" value="Start Time" />
                <x-text-input id="original_start_time" name="original_start_time" type="time" x-model="originalStart" class="mt-1 block w-full" required />
                <x-input-error :messages="$errors->get('original_start_time')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="original_end_time" value="End Time" />
                <x-text-input id="original_end_time" name="original_end_time" type="time" x-model="originalEnd" class="mt-1 block w-full" required />
                <x-input-error :messages="$errors->get('original_end_time')" class="mt-2" />
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Original Duration</p>
            <p class="mt-2 text-lg font-semibold text-slate-950" x-text="durationLabel(originalStart, originalEnd)">Not calculated</p>
        </div>
    </div>
</section>
