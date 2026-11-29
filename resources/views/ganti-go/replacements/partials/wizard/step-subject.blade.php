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

    <div>
        <x-input-label for="academic_class_group_ids" value="Class Group" />
        <select
            id="academic_class_group_ids"
            name="academic_class_group_ids[]"
            x-model.number="selectedAcademicClassGroups"
            required
            multiple
            size="5"
            class="{{ $fieldClass }}"
        >
            <template x-for="classGroup in availableClassGroups" :key="classGroup.id">
                <option :value="classGroup.id" x-text="classGroup.label" :selected="selectedAcademicClassGroups.map(Number).includes(Number(classGroup.id))"></option>
            </template>
        </select>
        <x-form-helper>Only class groups attached to the selected offering are listed. Hold Ctrl to select combined classes.</x-form-helper>
        <x-input-error :messages="$errors->get('academic_class_group_ids')" class="mt-2" />
        <x-input-error :messages="$errors->get('academic_class_group_ids.*')" class="mt-2" />
    </div>
</section>
