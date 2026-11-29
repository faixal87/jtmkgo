<section data-step="1" x-show="step === 1" x-cloak class="space-y-5">
    <div>
        <h3 class="text-base font-semibold text-slate-950">Subject &amp; Classes</h3>
        <p class="mt-1 text-sm text-slate-500">Choose the course and the class groups whose class needs replacing.</p>
    </div>

    <div>
        <x-input-label value="Academic Semester" />
        <input type="hidden" name="academic_semester_id" value="{{ $selectedSemester }}">
        <div class="mt-1 rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-700">
            @if ($activeSemester)
                {{ $activeSemester->name }} ({{ $activeSemester->academic_session }})
            @else
                No current academic semester has been configured.
            @endif
        </div>
        <x-input-error :messages="$errors->get('academic_semester_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="academic_subject_offering_id" value="Course Code + Course Name" />
        <x-text-input x-model="offeringSearch" type="search" class="mt-1 block w-full" placeholder="Search current semester offerings" />
        <select
            id="academic_subject_offering_id"
            name="academic_subject_offering_id"
            x-model.number="selectedOffering"
            @change="syncOfferingClasses()"
            required
            @disabled($offerings->isEmpty())
            class="mt-2 block w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900"
        >
            <option value="">Select course</option>
            <template x-for="offering in visibleOfferings" :key="offering.id">
                <option :value="offering.id" x-text="offering.label" :selected="Number(offering.id) === Number(selectedOffering)"></option>
            </template>
        </select>
        <x-form-helper>Courses are loaded from Academic Core current semester offerings.</x-form-helper>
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
            class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900"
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
