# Academic Core: Subject Offering CSV Import — Design

Date: 2026-11-29
Status: Approved in conversation; pending written-spec review
Module: `AcademicCore`

## Problem

Every semester a module admin re-enters subject offerings one by one through the offering form: pick subject, programme, coordinator, then tick class groups. For SESI 2 2026/2027 that is 31 offerings and 96 offering–class links. The department already publishes the data in a lecturer course-allocation PDF ("Agihan Kursus Pensyarah"). We need a bulk import that turns that data, saved as CSV, into Academic Core records.

## Scope

In scope:

- Upload a CSV for one semester and one programme. Preview the outcome, then confirm.
- Create missing subjects (master data), missing class groups for that semester, and offerings. Link offerings to class groups.
- Optional coordinator per offering.
- Downloadable CSV template.
- Fix migration `2026_05_17_100000_refactor_subjek_go_subject_architecture` so the PHPUnit suite can run, then add feature tests for the import.

Out of scope (YAGNI):

- Parsing the PDF inside the app. Each semester the PDF is converted to CSV outside the app; for this semester it is already converted at `JADUAL/offerings-sesi2-2026-2027.csv` (untracked; contains staff names).
- Storing lecturer-per-class teaching assignments. The PDF has them, but Academic Core has no table for them.
- Deactivating class groups that are not in the file. The two leftovers this semester (`CMDIT5A`, `CMDIT5B`) are toggled inactive with the existing class-group toggle button. An automatic sweep would also catch classes like `DIT6A–E`, which legitimately have no offerings.
- Removing class links or offerings. Import only adds.

## Domain notes (confirmed with user)

- `CMDIT*` classes are for carry/repeat students. They are formed per semester by subject, not promoted cohorts. Their names in the allocation PDF are authoritative, so import creates any that are missing.
- Combined classes are written `DIT3A/B` in the PDF; the system name is `DIT3AB`. The CSV already holds system names, so import does no `/` mapping.
- `KK` (Kegiatan Kelas) and MPU co-curricular groups (`KUMP A/B`) are not offerings. They are excluded from the CSV before import.

## CSV format

- Encoding UTF-8, with or without BOM. The delimiter is comma or semicolon, detected from the header line.
- The header row is required. Header names are matched case-insensitively and trimmed.
- Required columns: `course_code`, `course_name`, `class_name`.
- Optional column: `coordinator`, holding a staff email or `staff_short_code`.
- Any other column (for example `catatan`) is ignored.
- Each data row is one course–class pair. Several rows with the same `course_code` form one offering.
- Blank rows are skipped. Duplicate `(course_code, class_name)` pairs are merged.
- Limits: file ≤ 1 MB, ≤ 2000 data rows.

Normalisation:

- `course_code`: trimmed, uppercased.
- `class_name`: trimmed, uppercased, all whitespace removed (`CM DIT1B` → `CMDIT1B`).
- `course_name`: trimmed.

## User flow

1. The Offerings index (`academic-core.offerings.index`) gets an **Import** button, which opens **Import Subject Offerings**.
2. The form has **Semester** (default: the current active semester; archived semesters are excluded), **Programme** (default DIT), and the **CSV file**. A **Download template** link sits beside the form.
3. **Preview** parses the file and builds a plan without writing anything. The normalised rows plus the semester and programme IDs are stored in the session under `academic_offering_import`.
4. The preview page shows:
   - summary counts
   - tables of new subjects, new class groups, offerings to create, and offerings to extend (with the class groups being added)
   - warnings
   - errors (with CSV line numbers)
5. **Confirm import** is disabled while any error exists. On confirm, the server rebuilds the plan from the session rows against the current DB, so the preview is never stale. If errors exist, it returns to the preview. Otherwise it executes the plan in a single `DB::transaction`, clears the session key, and redirects to the offerings index filtered to that semester, with a flash summary.

UI labels are in English (project rule).

## Matching and creation rules

All lookups are batched (one query per entity type), never per row.

### Subjects

Lookup is by `course_code` and **includes soft-deleted rows**, because `academic_subjects.course_code` is unique across trashed rows.

| Found state | Result |
|---|---|
| Not found | **Create**: `course_code`, `course_name` from the CSV, `credit_hour` = last character of the code if it is a digit (`DFW40292` → 2) else null, `weekly_contact_hour` null, `is_active` true. |
| Soft-deleted | **Error**: "Subject <code> was deleted; restore it first." |
| Archived (`archived_at` set) | **Error**: "Subject <code> is archived." |
| Inactive | **Warning**; the subject is still used. |
| Active, but CSV name differs | **Warning** showing both names; the DB name is kept and not overwritten. |

### Class groups

Lookup is by `(academic_semester_id, programme_id, class_name)` and excludes soft-deleted rows.

| Found state | Result |
|---|---|
| Not found | **Create**: the selected semester and programme, `class_name`, `current_semester` = the first digit run in the name (`CMDIT5` → 5, `DIT2A` → 2, `DITKL` → null), `cohort` null, `is_active` true. |
| Inactive | **Warning**; the group is still linked. |
| Archived (`archived_at` set) | **Error**: "Class group <name> is archived." |

### Offerings

One offering per `(semester, subject, programme)`. Soft-deleted offerings are ignored.

| Found state | Result |
|---|---|
| Not found | **Create** with `is_active` true, the coordinator if one was resolved, and `offered_semester` derived from its classes (the unique `current_semester` values, sorted and joined with ` & `, e.g. `4 & 5`; null if none). This matches last semester's hand-entered values, and SubjekGo displays it. Link all of its class groups. |
| Exists, not archived | **Extend**: `syncWithoutDetaching` the CSV class groups. Coordinator is set only if currently null. |
| Exists, archived | **Error**. |
| More than one exists | **Error**: "Duplicate offerings exist for <code>; resolve manually." |

### Coordinator

- The value is matched case-insensitively against `users.email`, then `users.staff_short_code`. Only `account_status = approved` users count.
- If there is no match, a **warning** is shown and the coordinator is left null.
- If rows for the same course give different coordinators, the first non-empty value wins and a **warning** is shown.

### Row-level errors

- A required column is missing from the header. This is a file-level error, and no preview table is shown.
- `course_code`, `course_name` or `class_name` is empty.

## Components

| Unit | Responsibility |
|---|---|
| `AcademicCore\Services\AcademicOfferingImportService` | `parse(UploadedFile): array` → normalised rows + file-level errors; `plan(array $rows, AcademicSemester, Programme): AcademicOfferingImportPlan`; `execute(AcademicOfferingImportPlan): array` (counts). No HTTP concerns. |
| `AcademicCore\Services\AcademicOfferingImportPlan` (plain readonly value object) | New subjects, new class groups, offerings to create/extend, warnings, errors; `hasErrors()`, `summary()`. |
| `AcademicCore\Requests\ImportAcademicSubjectOfferingsRequest` | Authorises `manage-academic-core`. Validates `academic_semester_id` (exists, not archived, not soft-deleted), `programme_id` (exists), `file` (required, `mimes:csv,txt`, `max:1024`). |
| `AcademicCore\Controllers\AcademicSubjectOfferingImportController` | `create` (form), `template` (CSV download), `preview` (POST: validate → parse → plan → session → view), `store` (POST: replan from session → execute → redirect). |
| Views `resources/views/academic-core/offerings/import/{create,preview}.blade.php` | Follow the existing `academic-core` page layout and components. |

Routes are added inside the existing `academic-core` group in `routes/web.php`, which already has `auth`, `session.timeout`, `verified`, `approved` and `can:manage-academic-core`. They are declared before `Route::resource('offerings', …)`:

```
GET  academic-core/offerings/import            academic-core.offerings.import.create
GET  academic-core/offerings/import/template   academic-core.offerings.import.template
POST academic-core/offerings/import/preview    academic-core.offerings.import.preview
POST academic-core/offerings/import            academic-core.offerings.import.store
```

`Programme` is `App\Modules\GantiGo\Models\Programme`, the same model Academic Core already uses. "Current active semester" means `AcademicSemester::current()`. `manage-academic-core` is granted to super admins and `academic-core` module admins (`AcademicCorePolicy::manage`).

Persistence follows the existing controllers (`AcademicSubjectOfferingController::store` etc.): records are created directly with Eloquent. SubjekGo and Ganti Go projections stay lazy, as they are today. No schema change and no new migration.

## Migration fix (test enablement)

In `database/migrations/2026_05_17_100000_refactor_subjek_go_subject_architecture.php` (around lines 170–190), the code drops the foreign keys on `class_group_id` and `academic_advisor_user_id` **before** dropping `subjek_go_subject_class_advisor_index`. Today the index drop comes first and fails with MySQL error 1553 on a fresh database.

This migration has already run on production and local, so the change only affects fresh databases and the test run. If `composer test` then hits another migration failure, stop and report rather than fixing more migrations under this task.

## Testing

Feature tests go in `tests/Feature/AcademicCore/AcademicOfferingImportTest.php` (MySQL `:memory:` test DB via `composer test`):

- Creates missing subjects (credit hour derived), class groups (`current_semester` derived) and offerings with the correct links.
- Re-importing the same file creates nothing new.
- An existing offering gains only the missing class links. Its existing links and coordinator are untouched.
- A soft-deleted or archived subject is an error, and confirm is refused.
- The coordinator is resolved by email and by `staff_short_code`; an unknown value is a warning.
- A missing required header column is a file-level error.
- A user without `manage-academic-core` gets 403 on all four routes.

Manual verification on local (DB is a copy of production as of 2026-11-29):

1. Back up the local DB.
2. Import `JADUAL/offerings-sesi2-2026-2027.csv` into SESI 2 2026/2027 (id 3) / DIT through the UI.
3. Expect 5 new subjects, 9 new class groups, 31 offerings and 96 links. Verify these with SQL and in the offerings list.
4. Toggle `CMDIT5A` and `CMDIT5B` inactive.

## Deployment

1. Commit and push `feature/program-go`.
2. Ask for permission before deploying.
3. Deploy with the runbook's pull-only flow (`git pull --ff-only`, `php artisan optimize:clear`, `php artisan view:cache`) on the current production host (`43.217.20.147`; the runbook IP is stale). No migration is needed.
4. Production data is then imported by uploading the same CSV through the browser, which is a production data change and needs the user's go-ahead. Then toggle `CMDIT5A`/`CMDIT5B` inactive there too.
