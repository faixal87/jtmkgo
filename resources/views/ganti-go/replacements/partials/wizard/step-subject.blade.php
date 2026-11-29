<section data-step="1" x-show="step === 1" x-cloak class="space-y-5">
    <div>
        <h3 class="{{ $headingClass }}">Subject &amp; Classes</h3>
        <p class="mt-1 {{ $mutedClass }}">Choose the course and the class groups whose class needs replacing.</p>
    </div>

    <div>
        <x-input-label value="Academic Semester" />
        <input type="hidden" name="academic_semester_id" value="{{ $selectedSemester }}">
        <div class="mt-1 rounded-lg border border-[var(--color-border)] bg-[var(--color-page)] px-3 py-2 text-sm text-[var(--color-text)]">
            @if ($activeSemester)
                {{ $activeSemester->name }} ({{ $activeSemester->academic_session }})
            @else
                No current academic semester has been configured.
            @endif
        </div>
        <x-input-error :messages="$errors->get('academic_semester_id')" class="mt-2" />
    </div>

    <div class="relative">
        <x-input-label for="subject_search" value="Select Subject" />
        <input type="hidden" name="academic_subject_offering_id" :value="selectedOffering || ''">
        <input
            id="subject_search"
            type="text"
            autocomplete="off"
            role="combobox"
            aria-autocomplete="list"
            aria-controls="subject-suggestions"
            :aria-expanded="suggestionsOpen ? 'true' : 'false'"
            x-model="offeringSearch"
            x-effect="$el.setCustomValidity(selectedOffering ? '' : 'Please choose a subject from the suggestions.')"
            @focus="openSuggestions()"
            @input="onSubjectInput()"
            @blur="onSubjectBlur()"
            @keydown.arrow-down.prevent="moveHighlight(1)"
            @keydown.arrow-up.prevent="moveHighlight(-1)"
            @keydown.enter="if (suggestionsOpen) { $event.preventDefault(); $event.stopPropagation(); chooseHighlighted(); }"
            @keydown.escape="if (suggestionsOpen) { $event.stopPropagation(); suggestionsOpen = false; }"
            required
            @disabled($offerings->isEmpty())
            placeholder="Type a subject code or name, e.g. DFC20283 or Database"
            class="{{ $fieldClass }}"
        >

        <ul
            id="subject-suggestions"
            role="listbox"
            x-show="suggestionsOpen"
            x-cloak
            class="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] py-1 text-sm shadow-lg"
        >
            <template x-for="(offering, index) in subjectSuggestions" :key="offering.id">
                <li
                    role="option"
                    :aria-selected="Number(offering.id) === Number(selectedOffering) ? 'true' : 'false'"
                    @mousedown.prevent="chooseOffering(offering)"
                    @mouseenter="highlighted = index"
                    class="cursor-pointer break-words px-3 py-2"
                    :class="highlighted === index ? 'bg-[var(--color-accent-soft)] text-[var(--color-accent-text)]' : 'text-[var(--color-text)]'"
                    x-text="offering.label"
                ></li>
            </template>
            <li x-show="subjectSuggestions.length === 0" class="px-3 py-2 text-[var(--color-muted)]">No matching subject in the current semester.</li>
        </ul>

        <x-form-helper>Subjects come from the current semester's Academic Core offerings.</x-form-helper>
        <x-input-error :messages="$errors->get('academic_subject_offering_id')" class="mt-2" />
    </div>

    <fieldset>
        <legend class="sr-only">Class Group</legend>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="block text-sm font-medium text-zinc-700" aria-hidden="true">Class Group</span>
            <div x-show="availableClassGroups.length > 1" x-cloak class="flex gap-2 text-xs font-semibold">
                <button type="button" @click="selectedAcademicClassGroups = availableClassGroups.map((group) => Number(group.id))" class="rounded-md px-2 py-1 text-[var(--color-accent-text)] hover:bg-[var(--color-accent-soft)]">Select all</button>
                <button type="button" @click="selectedAcademicClassGroups = []" class="rounded-md px-2 py-1 text-[var(--color-muted)] hover:bg-[var(--color-page)]">Clear</button>
            </div>
        </div>

        <p x-show="!selectedOffering" class="mt-1 rounded-lg border border-dashed border-[var(--color-border)] px-3 py-4 text-sm text-[var(--color-muted)]">
            Choose a subject first to see its class groups.
        </p>
        <p x-show="selectedOffering && availableClassGroups.length === 0" x-cloak class="mt-1 rounded-lg border border-dashed border-[var(--color-border)] px-3 py-4 text-sm text-[var(--color-muted)]">
            No class groups are attached to this subject offering.
        </p>

        <div x-show="availableClassGroups.length > 0" x-cloak class="mt-1 grid grid-cols-2 gap-2 sm:grid-cols-3">
            <template x-for="classGroup in availableClassGroups" :key="classGroup.id">
                <label
                    class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg border px-3 py-2 text-sm transition duration-150"
                    :class="selectedAcademicClassGroups.map(Number).includes(Number(classGroup.id))
                        ? 'border-[var(--color-accent)] bg-[var(--color-accent-soft)] font-semibold text-[var(--color-accent-text)]'
                        : 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] hover:border-[var(--color-accent)]'"
                >
                    <input
                        type="checkbox"
                        name="academic_class_group_ids[]"
                        :value="classGroup.id"
                        x-model.number="selectedAcademicClassGroups"
                        class="h-4 w-4 shrink-0 rounded border-[var(--color-border)] text-[var(--color-accent)] focus:ring-[var(--color-accent)]"
                    >
                    <span class="min-w-0 break-words" x-text="classGroup.label"></span>
                </label>
            </template>
        </div>

        <p x-show="classError" x-cloak class="mt-2 text-sm font-medium text-red-600">Tick at least one class group.</p>
        <x-form-helper>Tick every class group taking this replacement. Tick more than one for a combined class.</x-form-helper>
        <x-input-error :messages="$errors->get('academic_class_group_ids')" class="mt-2" />
        <x-input-error :messages="$errors->get('academic_class_group_ids.*')" class="mt-2" />
    </fieldset>
</section>
