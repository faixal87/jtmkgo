<section data-step="3" x-show="step === 3" x-cloak class="space-y-5">
    <div>
        <h3 class="text-base font-semibold text-slate-950">Replacement</h3>
        <p class="mt-1 text-sm text-slate-500">When, how and where the replacement class takes place.</p>
    </div>

    @if ($workflowLocked)
        <input type="hidden" name="already_implemented" :value="alreadyImplemented ? 1 : 0">
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Workflow mode</p>
            <p class="mt-2 text-sm font-medium text-slate-950" x-text="alreadyImplemented ? 'Already Implemented Replacement' : 'Planned Replacement'">Planned Replacement</p>
            <p class="mt-1 text-sm text-slate-500" x-text="alreadyImplemented ? 'The record will move directly to pending verification.' : 'The record will remain planned until implementation is submitted. The replacement may be scheduled before or after the original class date.'"></p>
        </div>
    @else
        <label class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4">
            <input type="hidden" name="already_implemented" value="0">
            <input type="checkbox" name="already_implemented" value="1" x-model="alreadyImplemented" class="mt-1 rounded border-blue-300 text-blue-700 focus:ring-blue-700">
            <span>
                <span class="block text-sm font-medium text-blue-950">Replacement already implemented</span>
                <span class="mt-1 block text-sm text-blue-700">Use this when the class has already been replaced and now requires module admin verification.</span>
            </span>
        </label>
    @endif

    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <x-input-label for="replacement_date" value="Replacement Date" />
            <x-text-input
                id="replacement_date"
                name="replacement_date"
                type="date"
                x-model="replacementDate"
                class="mt-1 block w-full"
                x-bind:max="alreadyImplemented ? today : null"
                x-bind:min="alreadyImplemented ? null : today"
                required
            />
            <p class="mt-2 text-xs text-slate-500" x-text="alreadyImplemented ? 'Already implemented replacement must use today or a past date.' : 'Planned replacement can be before or after the original class date, but the replacement date must not have passed.'"></p>
            <x-input-error :messages="$errors->get('replacement_date')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="replacement_method" value="Replacement Method" />
            <select id="replacement_method" name="replacement_method" x-model="method" required class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900">
                <option value="">Select method</option>
                @foreach ($methods as $methodOption)
                    <option value="{{ $methodOption }}">{{ $methodOption }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('replacement_method')" class="mt-2" />
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <x-input-label for="replacement_start_time" value="Start Time" />
                <x-text-input id="replacement_start_time" name="replacement_start_time" type="time" x-model="replacementStart" class="mt-1 block w-full" required />
                <x-input-error :messages="$errors->get('replacement_start_time')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="replacement_end_time" value="End Time" />
                <x-text-input id="replacement_end_time" name="replacement_end_time" type="time" x-model="replacementEnd" class="mt-1 block w-full" required />
                <x-input-error :messages="$errors->get('replacement_end_time')" class="mt-2" />
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Replacement Duration</p>
            <p class="mt-2 text-lg font-semibold text-slate-950" x-text="durationLabel(replacementStart, replacementEnd)">Not calculated</p>
            <p x-show="mismatch()" x-cloak class="mt-2 text-sm font-medium text-amber-700">
                Replacement duration differs from original class duration.
            </p>
        </div>

        <div x-show="venueRequired()" x-cloak>
            <x-input-label for="replacement_venue" value="Replacement Venue" />
            <x-text-input id="replacement_venue" name="replacement_venue" x-model="replacementVenue" x-bind:required="venueRequired()" class="mt-1 block w-full" placeholder="e.g. BK 3 / Lab 2" />
            <x-form-helper>Required for face-to-face, hybrid, or combined class.</x-form-helper>
            <x-input-error :messages="$errors->get('replacement_venue')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="evidence_file" value="Evidence Upload" />
            <input
                id="evidence_file"
                name="evidence_file"
                type="file"
                accept=".jpg,.jpeg,.png,.pdf"
                x-bind:required="evidenceIsRequired()"
                @change="evidenceName = $event.target.files[0]?.name || ''"
                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm file:mr-3 file:rounded-md file:border-0 file:bg-slate-950 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-white"
            >
            <x-form-helper>
                {{ $evidenceRequired ? 'Evidence is required before implementation submission.' : 'Evidence is optional unless enabled by module settings.' }}
            </x-form-helper>
            <x-input-error :messages="$errors->get('evidence_file')" class="mt-2" />
        </div>
    </div>
</section>
