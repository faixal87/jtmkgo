# Ganti Go Reason Categories and Form Wizard Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replacement reasons become category → reason, and the create/edit form becomes a 5-step wizard inside a modal.

**Architecture:**
- The catalogue lives as constants on `ClassReplacement`. The existing `reason` column stores the reason key, and the category is derived from it.
- The Store and Update requests validate category membership.
- One Alpine wizard partial (modal shell + state) includes five step partials and replaces `partials/form.blade.php`.

**Tech Stack:** Laravel 13, Blade, Alpine.js, Tailwind, PHPUnit (MySQL test DB via `composer test`).

**Spec:** `docs/superpowers/specs/2026-11-30-ganti-go-reason-categories-and-wizard-design.md`

## Global Constraints

- Run `php`, `composer` and `vendor/bin/pint` from PowerShell.
- Run tests with `composer test` / `php artisan test` after `config:clear`.
- No migrations, no schema changes, no data changes.
- Reason and category labels are exactly as in the spec (BM). Every other label is English.
- Lecturer workflow, date rules, method/venue/evidence rules and status flow stay unchanged.
- Tests call `Queue::fake()` so notification mail jobs never reach SMTP.
- Commits end with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`. Ask before deploying.

## File Map

| File | Action |
|---|---|
| `app/Modules/GantiGo/Models/ClassReplacement.php` | Add catalogue constants and helpers; update `reasonLabelFor()` |
| `app/Modules/GantiGo/Requests/StoreClassReplacementRequest.php` | `reason_category` + membership check |
| `app/Modules/GantiGo/Requests/UpdateClassReplacementRequest.php` | Same |
| `app/Modules/GantiGo/Controllers/ClassReplacementController.php` | Pass `reasonCategories` + `initialStep` to `create`/`edit` views |
| `resources/views/ganti-go/replacements/partials/wizard.blade.php` | New: modal + Alpine wizard |
| `resources/views/ganti-go/replacements/partials/wizard/step-*.blade.php` | New: 5 step partials |
| `resources/views/ganti-go/replacements/partials/form.blade.php` | Delete |
| `resources/views/ganti-go/replacements/create.blade.php`, `edit.blade.php` | Use the wizard |
| `tests/Feature/GantiGo/ReplacementReasonTest.php` | New |

---

### Task 1: Reason catalogue and validation

**Interfaces produced (on `ClassReplacement`):**
- `REASON_CATEGORIES`: `array<string, array{label: string, description: string, reasons: array<string, string>}>`
- `LEGACY_REASON_CATEGORIES`: `array<string, string>` (legacy key → category key)
- `reasonCategoryOptions(): array` (= `REASON_CATEGORIES`)
- `selectableReasonKeys(): list<string>`
- `reasonCategoryFor(?string $reason): ?string`
- `reasonBelongsToCategory(?string $reason, ?string $category): bool`
- `reasonLabelFor(?string $reason): string` (new display rules)

Steps:

- [ ] **Step 1: Write the failing tests.** Create `tests/Feature/GantiGo/ReplacementReasonTest.php`:
  - **Label unit cases:**
    - `rasmi_mesyuarat` → `URUSAN RASMI — Mesyuarat Rasmi`
    - `cuti_rehat` → `CUTI — Cuti Rehat`
    - `kursus` → `URUSAN RASMI — KURSUS`
    - `urusan_rasmi` → `URUSAN RASMI`
    - `cuti` → `CUTI` (unknown value; uppercase fallback, no category)
    - `null` → `No reason provided.`
  - **HTTP cases:** a lecturer (approved, verified, active `ModuleUserAccess` to module `ganti-go`) posts to `ganti-go.replacements.store`, with `Queue::fake()`.
    - Valid category + reason → redirect, and the record's `reason` = `rasmi_mesyuarat`.
    - Category `cuti` + reason `rasmi_mesyuarat` → error on `reason`.
    - Reason `kursus` → error on `reason`.
    - Missing `reason_category` → error on `reason_category`.
  - **Page case:** `ganti-go.replacements.create` shows `Subject & Classes`, `Review`, `URUSAN RASMI`, `Mesyuarat Rasmi`.
  - **Fixtures:**
    - an active current `AcademicSemester`
    - a `Programme`
    - an `AcademicSubject`
    - an `AcademicClassGroup` in that semester
    - an active `AcademicSubjectOffering` linked to the class group
  - **Valid payload:**
    - original date: today
    - original time: 08:00–10:00
    - replacement date: tomorrow, 14:00–16:00
    - method: `Online`
    - `already_implemented`: 0
    - remarks: `Test`
- [ ] **Step 2: Run** `php artisan test --filter=ReplacementReasonTest`. Expect failures: unknown method / validation mismatch.
- [ ] **Step 3: Implement the model constants and helpers** exactly as listed in the spec catalogue. Keep `REPLACEMENT_REASONS` and `replacementReasonOptions()` unchanged.
- [ ] **Step 4: Update both requests:**
  - Rules: `'reason_category' => ['required', 'string', Rule::in(array_keys(ClassReplacement::reasonCategoryOptions()))]` and `'reason' => ['required', 'string', Rule::in(ClassReplacement::selectableReasonKeys())]`.
  - At the top of `after()`, when both are present and `reason` is selectable but `! reasonBelongsToCategory`, add the error on `reason`: "The selected reason does not belong to the selected category."
- [ ] **Step 5: Run the tests.** Label and HTTP cases pass. The page case may still fail until Task 2.
- [ ] **Step 6: Commit.**

### Task 2: Wizard modal

- [ ] **Step 1: Controller.** Pass `'reasonCategories' => ClassReplacement::reasonCategoryOptions()` and `'initialStep' => $this->initialWizardStep($request)` to the `create` and `edit` views.
  - The private helper maps error keys to steps:
    - `academic_semester_id`, `academic_subject_offering_id`, `academic_class_group_ids*` → 1
    - `original_*` → 2
    - `already_implemented`, `replacement_*`, `evidence_file` → 3
    - `reason_category`, `reason`, `remarks` → 4
  - It returns the lowest matched step, or 1.
- [ ] **Step 2: `partials/wizard.blade.php`.**
  - A `<form novalidate>` wrapper, owned by the caller, contains one root `x-data`. Its state is the old form state plus:
    - `step`, `steps` (5 titles), `open`, `reasonCategory`, `reason`, `categories` (from PHP)
    - `originalDate`, `originalVenue`, `replacementDate`, `replacementVenue`, `remarks`, `evidenceName`
    - `goTo(n)`, `next()`, `back()`, `validateStep(n)`, `submitWizard($event)`, `reasonsFor()`, `selectCategory(key)`
  - The modal is `fixed inset-0 z-50`, with a backdrop that does not close it. The panel is full-screen on mobile and `sm:max-w-3xl sm:max-h-[90vh]` above that; it holds the header, a scrollable body and a sticky footer.
  - The progress bar shows numbered dots plus titles; completed steps are clickable.
  - Each step wrapper is `<section data-step="N" x-show="step === N">`.
  - `validateStep` loops over `[data-step=N] input, select, textarea` that are not disabled, calls `checkValidity()`, and on failure calls `reportValidity()` and returns false.
  - `submitWizard` validates steps 1–4 in order. On the first failure it jumps to that step and prevents submit.
  - Body scroll is locked while open (`document.body.classList.toggle('overflow-y-hidden', open)`).
- [ ] **Step 3: Step partials.**
  - Move the existing fields from `form.blade.php` unchanged in markup and behaviour:
    - step 1: semester / offering / class groups
    - step 2: original date, venue, times, duration
    - step 3: workflow info or checkbox, replacement date, method, times, duration and mismatch, venue, evidence
  - Venue gets `:required="venueRequired()"`.
  - Evidence gets `:required="alreadyImplemented && evidenceRequired && !hasExistingEvidence"`.
  - Step 4 has three category buttons (label + description; the selected one is highlighted), the hidden input `reason_category`, a `<select name="reason" required>` with options from `reasonsFor()` (disabled until a category is chosen), "Previous reason: …" when editing a legacy value, and remarks.
  - Step 5 is a read-only `<dl>` summary bound to the state, plus a note on what happens after submit.
- [ ] **Step 4: Pages.**
  - `create.blade.php`: the cards call `selectWorkflow(mode)`, which sets the workflow and `open = true`. The modal header shows the workflow title and a "Change Type" button (closes). On errors, the page opens with `open = true` and `step = initialStep`.
  - `edit.blade.php`: a summary card plus an "Edit Details" button, with the modal open on load.
  - Delete `partials/form.blade.php`.
- [ ] **Step 5: Run** `php artisan test --filter=ReplacementReasonTest`. All pass.
- [ ] **Step 6: Run** `npm run build`. Then click through locally: both workflows, all five steps, a server error reopening the right step, and editing a legacy record.
- [ ] **Step 7:** Pint, the full suite (only the 14 known Breeze failures allowed), then commit.

### Task 3: Ship

- [ ] Push `feature/program-go`. Ask the user before deploying.
- [ ] Deploy with pull, `npm run build`, `optimize:clear` and `view:cache` on `43.217.20.147`. No migration.
