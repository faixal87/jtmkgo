{{--
    Step-by-step replacement form inside a modal.

    Expects: $formAction, $formMethod ('POST'|'PATCH'), $activeSemester, $semesters, $offerings,
    $methods, $reasonCategories, $evidenceRequired, $initialStep, and optionally $replacement (edit).
    Create mode ($workflowLocked = true) renders the two workflow cards that open the modal.
--}}
@use('App\Modules\GantiGo\Models\ClassReplacement')
@php
    $isEditing = isset($replacement);
    $workflowLocked = $workflowLocked ?? false;
    $hasErrors = $errors->any();

    $selectedSemester = old('academic_semester_id', $replacement->academic_semester_id ?? $activeSemester?->id);
    $selectedOffering = (int) old('academic_subject_offering_id', $replacement->academic_subject_offering_id ?? 0);
    $selectedClasses = collect(old('academic_class_group_ids', $isEditing ? $replacement->academicClassGroups->pluck('id')->all() : []))
        ->map(fn ($id) => (int) $id)
        ->all();

    $offeringOptions = $offerings
        ->map(fn ($offering) => [
            'id' => $offering->id,
            'label' => $offering->subject?->course_code.' — '.$offering->subject?->course_name,
            'class_groups' => $offering->classGroups
                ->map(fn ($classGroup) => [
                    'id' => $classGroup->id,
                    'label' => $classGroup->class_name.' - '.($classGroup->programme?->code ?: 'Shared'),
                ])
                ->values()
                ->all(),
        ])
        ->values()
        ->all();

    $selectableReasons = ClassReplacement::selectableReasonKeys();
    $currentReason = ClassReplacement::normalizeReasonValue(old('reason', $replacement->reason ?? ''));
    $initialReason = is_string($currentReason) && in_array($currentReason, $selectableReasons, true) ? $currentReason : '';
    $initialCategory = old('reason_category', $initialReason ? ClassReplacement::reasonCategoryFor($initialReason) : '');
    $initialCategory = array_key_exists((string) $initialCategory, $reasonCategories) ? $initialCategory : '';

    if ($initialReason && ! ClassReplacement::reasonBelongsToCategory($initialReason, $initialCategory)) {
        $initialReason = '';
    }

    $previousReasonLabel = $isEditing && filled($replacement->reason)
        && ! in_array(ClassReplacement::normalizeReasonValue($replacement->reason), $selectableReasons, true)
            ? $replacement->reasonLabel()
            : null;

    $categoryOptions = collect($reasonCategories)
        ->map(fn (array $category, string $key) => [
            'key' => $key,
            'label' => $category['label'],
            'description' => $category['description'],
            'reasons' => collect($category['reasons'])
                ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
        ])
        ->values()
        ->all();

    $alreadyImplemented = (bool) old('already_implemented', $replacement->already_implemented ?? false);
    $initialWorkflow = $workflowLocked && $hasErrors ? ($alreadyImplemented ? 'implemented' : 'planned') : null;

    $time = fn (string $field, ?string $value) => old($field, $value ? substr($value, 0, 5) : '');

    $config = [
        'isEditing' => $isEditing,
        'workflowLocked' => $workflowLocked,
        'selectedWorkflow' => $initialWorkflow,
        'open' => $isEditing,
        'step' => $hasErrors ? $initialStep : 1,
        'maxStep' => $hasErrors || $isEditing ? 5 : 1,
        'today' => now()->toDateString(),
        'alreadyImplemented' => $alreadyImplemented,
        'evidenceRequired' => (bool) $evidenceRequired,
        'hasExistingEvidence' => $isEditing && filled($replacement->evidence_path),
        'offerings' => $offeringOptions,
        'selectedOffering' => $selectedOffering,
        'selectedAcademicClassGroups' => $selectedClasses,
        'originalDate' => old('original_class_date', $isEditing ? $replacement->original_class_date?->format('Y-m-d') : ''),
        'originalVenue' => old('original_venue', $replacement->original_venue ?? ''),
        'originalStart' => $time('original_start_time', $replacement->original_start_time ?? null),
        'originalEnd' => $time('original_end_time', $replacement->original_end_time ?? null),
        'replacementDate' => old('replacement_date', $isEditing ? $replacement->replacement_date?->format('Y-m-d') : ''),
        'replacementStart' => $time('replacement_start_time', $replacement->replacement_start_time ?? null),
        'replacementEnd' => $time('replacement_end_time', $replacement->replacement_end_time ?? null),
        'method' => old('replacement_method', $replacement->replacement_method ?? ''),
        'replacementVenue' => old('replacement_venue', $replacement->replacement_venue ?? ''),
        'categories' => $categoryOptions,
        'reasonCategory' => $initialCategory,
        'reason' => $initialReason,
        'remarks' => old('remarks', $replacement->remarks ?? ''),
    ];

    $steps = ['Subject & Classes', 'Original Class', 'Replacement', 'Reason', 'Review'];

    // Shared theme-aware styles for the step partials (colours come from the user's theme variables).
    $fieldClass = 'mt-1 block w-full rounded-lg border-[var(--color-border)] bg-[var(--color-surface)] text-sm text-[var(--color-text)] shadow-sm focus:border-[var(--color-accent)] focus:ring-[var(--color-accent)]';
    $panelClass = 'rounded-xl border border-[var(--color-border)] bg-[var(--color-page)] p-4';
    $headingClass = 'text-base font-semibold text-[var(--color-text)]';
    $mutedClass = 'text-sm text-[var(--color-muted)]';
@endphp

@once
    <script>
        window.replacementWizard = function (config) {
            return {
                ...config,
                steps: @js($steps),
                offeringSearch: '',
                suggestionsOpen: false,
                highlighted: 0,
                evidenceName: '',
                categoryError: false,
                classError: false,

                init() {
                    this.$watch('reasonCategory', () => { this.categoryError = false; });
                    this.$watch('selectedAcademicClassGroups', () => { this.classError = false; });
                    this.offeringSearch = this.selectedOfferingRecord?.label ?? '';
                },

                isOpen() {
                    return this.workflowLocked ? this.selectedWorkflow !== null : this.open;
                },
                selectWorkflow(mode) {
                    this.selectedWorkflow = mode;
                    this.alreadyImplemented = mode === 'implemented';
                    this.step = 1;
                    this.maxStep = 1;
                },
                close() {
                    if (this.workflowLocked) {
                        this.selectedWorkflow = null;
                    } else {
                        this.open = false;
                    }
                },
                title() {
                    if (this.isEditing) return 'Edit Replacement';
                    return this.alreadyImplemented ? 'Submit Implemented Replacement' : 'Create Planned Replacement';
                },
                submitLabel() {
                    if (this.alreadyImplemented) return 'Submit for Verification';
                    return this.isEditing ? 'Save Changes' : 'Create Planned Replacement';
                },

                stepFields(n) {
                    return [...this.$root.querySelectorAll(`[data-step="${n}"] input, [data-step="${n}"] select, [data-step="${n}"] textarea`)]
                        .filter((el) => !el.disabled && el.type !== 'hidden');
                },
                validateStep(n) {
                    if (n === 4 && !this.reasonCategory) {
                        this.step = n;
                        this.categoryError = true;
                        return false;
                    }
                    const invalid = this.stepFields(n).find((el) => !el.checkValidity());
                    if (invalid) {
                        this.step = n;
                        this.$nextTick(() => invalid.reportValidity());
                        return false;
                    }
                    if (n === 1 && this.selectedAcademicClassGroups.length === 0) {
                        this.step = n;
                        this.classError = true;
                        return false;
                    }
                    return true;
                },
                next() {
                    if (!this.validateStep(this.step)) return;
                    this.step = Math.min(this.step + 1, this.steps.length);
                    this.maxStep = Math.max(this.maxStep, this.step);
                    this.$nextTick(() => this.$refs.body && (this.$refs.body.scrollTop = 0));
                },
                back() {
                    this.step = Math.max(this.step - 1, 1);
                    this.$nextTick(() => this.$refs.body && (this.$refs.body.scrollTop = 0));
                },
                goTo(n) {
                    if (n > this.maxStep) return;
                    for (let i = 1; i < n; i++) {
                        if (i >= this.step && !this.validateStep(i)) return;
                    }
                    this.step = n;
                },
                submitWizard(event) {
                    for (let i = 1; i < this.steps.length; i++) {
                        if (!this.validateStep(i)) {
                            event.preventDefault();
                            return;
                        }
                    }
                },

                get subjectSuggestions() {
                    const search = this.offeringSearch.trim().toLowerCase();
                    // Show the full list when the box is empty or still shows the chosen subject.
                    if (!search || search === (this.selectedOfferingRecord?.label ?? '').toLowerCase()) {
                        return this.offerings.slice(0, 50);
                    }
                    const terms = search.split(/\s+/);
                    return this.offerings
                        .filter((offering) => terms.every((term) => offering.label.toLowerCase().includes(term)))
                        .slice(0, 50);
                },
                openSuggestions() {
                    this.suggestionsOpen = true;
                    const index = this.subjectSuggestions.findIndex((offering) => Number(offering.id) === Number(this.selectedOffering));
                    this.highlighted = Math.max(index, 0);
                },
                onSubjectInput() {
                    if (this.selectedOfferingRecord && this.offeringSearch !== this.selectedOfferingRecord.label) {
                        this.selectedOffering = 0;
                        this.syncOfferingClasses();
                    }
                    this.suggestionsOpen = true;
                    this.highlighted = 0;
                },
                onSubjectBlur() {
                    this.suggestionsOpen = false;
                    if (this.selectedOfferingRecord) {
                        this.offeringSearch = this.selectedOfferingRecord.label;
                    }
                },
                moveHighlight(delta) {
                    if (!this.suggestionsOpen) {
                        this.openSuggestions();
                        return;
                    }
                    const count = this.subjectSuggestions.length;
                    if (count === 0) return;
                    this.highlighted = (this.highlighted + delta + count) % count;
                },
                chooseHighlighted() {
                    const offering = this.subjectSuggestions[this.highlighted];
                    if (offering) this.chooseOffering(offering);
                },
                chooseOffering(offering) {
                    this.selectedOffering = Number(offering.id);
                    this.offeringSearch = offering.label;
                    this.suggestionsOpen = false;
                    this.syncOfferingClasses();
                },
                get selectedOfferingRecord() {
                    return this.offerings.find((offering) => Number(offering.id) === Number(this.selectedOffering));
                },
                get availableClassGroups() {
                    return this.selectedOfferingRecord?.class_groups ?? [];
                },
                syncOfferingClasses() {
                    const ids = this.availableClassGroups.map((group) => Number(group.id));
                    this.selectedAcademicClassGroups = this.selectedAcademicClassGroups.filter((id) => ids.includes(Number(id)));
                },
                selectedClassLabels() {
                    return this.availableClassGroups
                        .filter((group) => this.selectedAcademicClassGroups.map(Number).includes(Number(group.id)))
                        .map((group) => group.label)
                        .join(', ');
                },

                minutes(start, end) {
                    if (!start || !end) return null;
                    const [sh, sm] = start.split(':').map(Number);
                    const [eh, em] = end.split(':').map(Number);
                    const total = (eh * 60 + em) - (sh * 60 + sm);
                    return total > 0 ? total : null;
                },
                durationLabel(start, end) {
                    const total = this.minutes(start, end);
                    if (!total) return 'Not calculated';
                    const hours = Math.floor(total / 60);
                    const minutes = total % 60;
                    return `${hours ? `${hours}h ` : ''}${minutes ? `${minutes}m` : ''}`.trim();
                },
                mismatch() {
                    const original = this.minutes(this.originalStart, this.originalEnd);
                    const replacement = this.minutes(this.replacementStart, this.replacementEnd);
                    return original && replacement && original !== replacement;
                },
                venueRequired() {
                    return ['Face-to-face', 'Hybrid', 'Combined Class'].includes(this.method);
                },
                evidenceIsRequired() {
                    return this.alreadyImplemented && this.evidenceRequired && !this.hasExistingEvidence;
                },

                currentCategory() {
                    return this.categories.find((category) => category.key === this.reasonCategory) ?? null;
                },
                reasonsFor() {
                    return this.currentCategory()?.reasons ?? [];
                },
                selectCategory(key) {
                    if (this.reasonCategory !== key) {
                        this.reasonCategory = key;
                        this.reason = '';
                    }
                },
                reasonSummary() {
                    const category = this.currentCategory();
                    const reason = category?.reasons.find((item) => item.value === this.reason);
                    return category && reason ? `${category.label} — ${reason.label}` : '-';
                },
                formatDate(value) {
                    if (!value) return '-';
                    const [y, m, d] = value.split('-');
                    return `${d}/${m}/${y}`;
                },
            };
        };
    </script>
@endonce

<div
    x-data="replacementWizard(@js($config))"
    x-effect="document.body.classList.toggle('overflow-y-hidden', isOpen())"
    class="space-y-6"
>
    @if ($workflowLocked)
        <section class="grid gap-5 md:grid-cols-2">
            <x-ganti.workflow-card
                mode="planned"
                title="Planned Replacement"
                description="Plan a replacement before it is conducted. The replacement may be before or after the original class date."
                accent="blue"
            />

            <x-ganti.workflow-card
                mode="implemented"
                title="Already Implemented Replacement"
                description="Submit a replacement record for a class that has already been replaced."
                accent="amber"
            />
        </section>
    @else
        <section class="enterprise-card min-w-0 rounded-xl border p-6 shadow-sm">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-[var(--color-muted)]">Replacement record</p>
                    <h2 class="mt-2 break-words text-lg font-semibold text-[var(--color-text)]">{{ $replacement->displayCourseLabel() }}</h2>
                    <p class="mt-1 break-words text-sm text-[var(--color-muted)]">{{ $replacement->formattedClassGroups() }} &middot; {{ $replacement->reasonLabel() }}</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <button type="button" @click="open = true" class="theme-button-primary inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm font-semibold">Edit Details</button>
                    <a href="{{ route('ganti-go.replacements.show', $replacement) }}" class="theme-button-secondary inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm font-medium">Back to Record</a>
                </div>
            </div>
        </section>
    @endif

    <form
        method="POST"
        action="{{ $formAction }}"
        enctype="multipart/form-data"
        novalidate
        @submit="submitWizard($event)"
        @keydown.enter="if (['INPUT', 'SELECT'].includes($event.target.tagName) && $event.target.type !== 'file' && step < steps.length) { $event.preventDefault(); next(); }"
    >
        @csrf
        @if ($formMethod !== 'POST')
            @method($formMethod)
        @endif

        <div
            x-show="isOpen()"
            x-cloak
            class="fixed inset-0 z-50 flex items-stretch justify-center sm:items-center sm:p-6"
            role="dialog"
            aria-modal="true"
            aria-labelledby="replacement-wizard-title"
        >
            <div class="absolute inset-0 bg-slate-950/60" aria-hidden="true"></div>

            <div
                x-show="isOpen()"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                class="relative flex h-full w-full flex-col overflow-hidden border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] shadow-2xl sm:h-auto sm:max-h-[90vh] sm:max-w-3xl sm:rounded-2xl"
            >
                <div class="border-b border-[var(--color-border)] px-5 pb-4 pt-5 sm:px-6">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-[var(--color-muted)]">
                                Step <span x-text="step"></span> of <span x-text="steps.length"></span>
                            </p>
                            <h2 id="replacement-wizard-title" class="mt-1 break-words text-lg font-semibold tracking-tight text-[var(--color-text)]" x-text="title()"></h2>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            @if ($workflowLocked)
                                <button type="button" @click="close()" class="theme-button-secondary rounded-lg px-3 py-1.5 text-sm font-medium">
                                    Change Type
                                </button>
                            @endif
                            <button
                                type="button"
                                @click="close()"
                                aria-label="Close"
                                title="Close"
                                class="theme-button-secondary inline-flex h-9 w-9 items-center justify-center rounded-lg"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                    <path d="M6 6l12 12M18 6 6 18" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <ol class="mt-4 grid grid-cols-5 gap-2" aria-label="Form progress">
                        @foreach ($steps as $index => $stepTitle)
                            @php $number = $index + 1; @endphp
                            <li class="min-w-0">
                                <button
                                    type="button"
                                    @click="goTo({{ $number }})"
                                    :disabled="{{ $number }} > maxStep"
                                    :aria-current="step === {{ $number }} ? 'step' : null"
                                    class="group flex w-full flex-col items-start gap-1.5 text-left disabled:cursor-not-allowed"
                                >
                                    <span
                                        class="h-1.5 w-full rounded-full transition-colors duration-200"
                                        :class="step >= {{ $number }} ? 'bg-[var(--color-accent)]' : ({{ $number }} <= maxStep ? 'bg-[var(--color-accent-soft)] ring-1 ring-inset ring-[var(--color-accent)]' : 'bg-[var(--color-border)]')"
                                    ></span>
                                    <span
                                        class="hidden truncate text-xs sm:block"
                                        :class="step === {{ $number }} ? 'font-semibold text-[var(--color-text)]' : 'font-medium text-[var(--color-muted)]'"
                                    >{{ $stepTitle }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ol>
                    <p class="mt-2 text-sm font-medium text-[var(--color-text)] sm:hidden" x-text="steps[step - 1]"></p>
                </div>

                <div x-ref="body" class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6">
                    @include('ganti-go.replacements.partials.wizard.step-subject')
                    @include('ganti-go.replacements.partials.wizard.step-original')
                    @include('ganti-go.replacements.partials.wizard.step-replacement')
                    @include('ganti-go.replacements.partials.wizard.step-reason')
                    @include('ganti-go.replacements.partials.wizard.step-review')
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-[var(--color-border)] bg-[var(--color-page)] px-5 py-4 sm:px-6">
                    <button type="button" x-show="step > 1" @click="back()" class="theme-button-secondary inline-flex items-center rounded-lg px-4 py-2 text-sm font-medium">
                        Back
                    </button>
                    <span x-show="step === 1"></span>

                    <button type="button" x-show="step < steps.length" @click="next()" class="theme-button-primary inline-flex items-center rounded-lg px-5 py-2 text-sm font-semibold">
                        Next
                    </button>
                    <button type="submit" x-show="step === steps.length" class="theme-button-primary inline-flex items-center rounded-lg px-5 py-2 text-sm font-semibold" x-text="submitLabel()">
                        {{ $isEditing ? 'Save Changes' : 'Create Planned Replacement' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
