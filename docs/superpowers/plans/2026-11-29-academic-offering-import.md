# Academic Core Subject Offering CSV Import Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Module admins upload one CSV and get a semester's subjects, class groups and subject offerings created in Academic Core, after a preview/confirm step.

**Architecture:** One service, `AcademicOfferingImportService`, handles three steps: `parse` (CSV → normalised rows), `plan` (rows + DB → an `AcademicOfferingImportPlan` value object, read-only), and `execute` (plan → DB writes in one transaction). A thin controller handles the form, the preview (which stores parsed rows in the session) and the confirm (which re-plans from the session, then executes). No schema change.

**Tech Stack:** Laravel 13, PHP 8.4, Blade + Tailwind (existing `academic-core` page patterns), PHPUnit feature tests on MySQL.

**Spec:** `docs/superpowers/specs/2026-11-29-academic-offering-import-design.md`

## Global Constraints

- Run `php`, `composer` and `vendor/bin/pint` from **PowerShell**; Git Bash cannot resolve Herd's `php.bat`.
- Run tests only through `composer test` (it clears the config cache first). With a cached config, `RefreshDatabase` would wipe the real `jtmk_go` DB.
- No new composer/npm dependencies. No new migrations and no schema changes.
- Do not run `php artisan migrate` on the dev DB or on production.
- UI labels in English.
- Never delete records; import only adds. Class groups are deactivated, never deleted.
- Lookups are batched (one query per entity type), never per CSV row.
- Do not commit `JADUAL/` (contains staff names), `CLAUDE.md` changes other than the test-suite section in Task 1, or the cancelled files listed in `CLAUDE.md`.
- Commit messages end with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- Branch: `feature/program-go` (current). Do not push until Task 6.

## File Map

| File | Action | Responsibility |
|---|---|---|
| `database/migrations/2026_05_17_100000_refactor_subjek_go_subject_architecture.php` | Modify | Drop FKs before their backing indexes so a fresh MySQL migrate works |
| `app/Modules/AcademicCore/Services/AcademicOfferingImportPlan.php` | Create | Immutable result of planning: what will be created/updated, warnings, errors |
| `app/Modules/AcademicCore/Services/AcademicOfferingImportService.php` | Create | `parse`, `plan`, `execute` |
| `app/Modules/AcademicCore/Requests/ImportAcademicSubjectOfferingsRequest.php` | Create | Authorise + validate the upload form |
| `app/Modules/AcademicCore/Controllers/AcademicSubjectOfferingImportController.php` | Create | `create`, `template`, `preview`, `store` |
| `resources/views/academic-core/offerings/import/create.blade.php` | Create | Upload form |
| `resources/views/academic-core/offerings/import/preview.blade.php` | Create | Preview + confirm |
| `resources/views/academic-core/offerings/index.blade.php` | Modify (header, lines 2-10) | "Import CSV" button |
| `routes/web.php` | Modify (import line ~22, routes ~line 258) | Four import routes |
| `tests/Support/AcademicImportFixtures.php` | Create | Shared test fixtures |
| `tests/Unit/AcademicCore/AcademicOfferingImportParseTest.php` | Create | `parse` tests (no DB) |
| `tests/Feature/AcademicCore/AcademicOfferingImportServiceTest.php` | Create | `plan`/`execute` tests |
| `tests/Feature/AcademicCore/AcademicOfferingImportHttpTest.php` | Create | Routes, authorisation, preview/confirm flow |
| `CLAUDE.md` | Modify (test-suite section only) | Reflect that the suite runs again |

---

### Task 1: Make the test suite runnable (migration fix)

**Files:**
- Modify: `database/migrations/2026_05_17_100000_refactor_subjek_go_subject_architecture.php:170-188`
- Modify: `CLAUDE.md` (the "**Test suite (as of 2026-11-29):**" bullet list)

**Interfaces:**
- Consumes: nothing.
- Produces: a working `composer test` on the MySQL `:memory:` test database, which later tasks rely on.

- [ ] **Step 1: Reproduce the failure**

Run (PowerShell): `composer test`
Expected: 23 errors containing `General error: 1553 Cannot drop index 'subjek_go_subject_class_advisor_index': needed in a foreign key constraint`.

- [ ] **Step 2: Reorder the drops**

In the `Schema::table('subjek_go_subject_class_groups', ...)` closure that currently starts with the `dropUnique('subjek_go_subject_class_unique')` check (around line 170), replace the whole closure body with:

```php
            Schema::table('subjek_go_subject_class_groups', function (Blueprint $table): void {
                // Drop the foreign keys before the indexes MySQL uses to back them (error 1553 otherwise).
                if ($this->hasForeignKey('subjek_go_subject_class_groups', 'subjek_go_subject_class_groups_class_group_id_foreign')) {
                    $table->dropForeign(['class_group_id']);
                }

                if ($this->hasForeignKey('subjek_go_subject_class_groups', 'subjek_go_subject_class_groups_academic_advisor_user_id_foreign')) {
                    $table->dropForeign(['academic_advisor_user_id']);
                }

                if (Schema::hasIndex('subjek_go_subject_class_groups', 'subjek_go_subject_class_unique')) {
                    $table->dropUnique('subjek_go_subject_class_unique');
                }

                if (Schema::hasIndex('subjek_go_subject_class_groups', 'subjek_go_subject_class_advisor_index')) {
                    $table->dropIndex('subjek_go_subject_class_advisor_index');
                }

                $table->dropColumn(['class_group_id', 'academic_advisor_user_id']);
            });
```

This migration has already run on production and local, so only fresh databases (tests) are affected.

- [ ] **Step 3: Run the suite again**

Run: `composer test`
Expected: no `1553` error; migrations complete. Breeze-default tests may still fail for app-behaviour reasons (for example, registration requiring an IC number). Record exactly which tests fail and why. **If a different migration error appears, stop and report it; do not fix further migrations in this plan.**

- [ ] **Step 4: Update CLAUDE.md test section**

Replace the bullets under `**Test suite (as of 2026-11-29):**` with the following, adjusting the last bullet to match Step 3's actual output:

```markdown
**Test suite:**
- `phpunit.xml` targets MySQL, not SQLite: `DB_CONNECTION=mysql` and `DB_DATABASE=:memory:`. `:memory:` is a separate database with that literal name on the local MySQL server, not the `jtmk_go` dev DB.
- Always use `composer test`, or run `php artisan config:clear` first. If the config is cached, the test run ignores `phpunit.xml`, and `RefreshDatabase` would wipe the real dev DB.
- SQLite is not an option: several migrations use raw MySQL DDL (`ALTER TABLE ... MODIFY`).
- Known failing Breeze-default tests (pre-existing, not regressions): <list from Step 3, or "none">.
```

- [ ] **Step 5: Commit**

```bash
git add database/migrations/2026_05_17_100000_refactor_subjek_go_subject_architecture.php CLAUDE.md
git commit -m "Fix SubjekGo refactor migration drop order so the test suite can migrate

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 2: CSV parsing

**Files:**
- Create: `tests/Support/AcademicImportFixtures.php`
- Create: `tests/Unit/AcademicCore/AcademicOfferingImportParseTest.php`
- Create: `app/Modules/AcademicCore/Services/AcademicOfferingImportService.php` (parse only in this task)

**Interfaces:**
- Consumes: nothing.
- Produces:
  - `AcademicOfferingImportService::REQUIRED_COLUMNS = ['course_code', 'course_name', 'class_name']`
  - `AcademicOfferingImportService::MAX_ROWS = 2000`
  - `AcademicOfferingImportService::parse(string $path): array{rows: list<array{line: int, course_code: string, course_name: string, class_name: string, coordinator: string}>, errors: list<string>}`. A non-empty `errors` means a file-level failure, and `rows` is `[]`.
  - Trait `Tests\Support\AcademicImportFixtures` with `csvFile(string $contents): string`, `makeSemester(array $overrides = []): AcademicSemester`, `makeProgramme(string $code = 'DIT'): Programme`, `makeSubject(string $code, string $name, array $overrides = []): AcademicSubject`, `makeClassGroup(AcademicSemester $semester, Programme $programme, string $name, ?string $level = null): AcademicClassGroup`.

- [ ] **Step 1: Create the fixtures trait**

`tests/Support/AcademicImportFixtures.php`:

```php
<?php

namespace Tests\Support;

use App\Modules\AcademicCore\Models\AcademicClassGroup;
use App\Modules\AcademicCore\Models\AcademicSemester;
use App\Modules\AcademicCore\Models\AcademicSubject;
use App\Modules\GantiGo\Models\Programme;

trait AcademicImportFixtures
{
    protected function csvFile(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'acimp');
        file_put_contents($path, $contents);

        return $path;
    }

    protected function makeSemester(array $overrides = []): AcademicSemester
    {
        return AcademicSemester::query()->create(array_merge([
            'name' => 'SESI 2 2026/2027',
            'academic_session' => '2026/2027',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'status' => AcademicSemester::STATUS_ACTIVE,
            'is_current' => true,
            'auto_activate' => false,
        ], $overrides));
    }

    protected function makeProgramme(string $code = 'DIT'): Programme
    {
        return Programme::query()->firstOrCreate(
            ['code' => $code],
            ['name' => "Diploma {$code}", 'is_active' => true]
        );
    }

    protected function makeSubject(string $code, string $name, array $overrides = []): AcademicSubject
    {
        return AcademicSubject::query()->create(array_merge([
            'course_code' => $code,
            'course_name' => $name,
            'is_active' => true,
        ], $overrides));
    }

    protected function makeClassGroup(AcademicSemester $semester, Programme $programme, string $name, ?string $level = null): AcademicClassGroup
    {
        return AcademicClassGroup::query()->create([
            'academic_semester_id' => $semester->id,
            'programme_id' => $programme->id,
            'class_name' => $name,
            'current_semester' => $level,
            'is_active' => true,
        ]);
    }
}
```

- [ ] **Step 2: Write the failing parse tests**

`tests/Unit/AcademicCore/AcademicOfferingImportParseTest.php`:

```php
<?php

namespace Tests\Unit\AcademicCore;

use App\Modules\AcademicCore\Services\AcademicOfferingImportService;
use PHPUnit\Framework\TestCase;
use Tests\Support\AcademicImportFixtures;

class AcademicOfferingImportParseTest extends TestCase
{
    use AcademicImportFixtures;

    public function test_it_normalises_rows_and_ignores_extra_columns(): void
    {
        $path = $this->csvFile("\xEF\xBB\xBFCourse_Code,course_name,class_name,coordinator,catatan\n dfc20283 ,DATABASE   FUNDAMENTALS,cm dit1b,,note\n\n");

        $parsed = (new AcademicOfferingImportService())->parse($path);

        $this->assertSame([], $parsed['errors']);
        $this->assertSame([[
            'line' => 2,
            'course_code' => 'DFC20283',
            'course_name' => 'DATABASE FUNDAMENTALS',
            'class_name' => 'CMDIT1B',
            'coordinator' => '',
        ]], $parsed['rows']);
    }

    public function test_it_detects_a_semicolon_delimiter(): void
    {
        $path = $this->csvFile("course_code;course_name;class_name\nDFC20283;DATABASE FUNDAMENTALS;DIT2A\n");

        $parsed = (new AcademicOfferingImportService())->parse($path);

        $this->assertSame([], $parsed['errors']);
        $this->assertSame('DIT2A', $parsed['rows'][0]['class_name']);
    }

    public function test_a_missing_required_column_is_a_file_error(): void
    {
        $path = $this->csvFile("course_code,class_name\nDFC20283,DIT2A\n");

        $parsed = (new AcademicOfferingImportService())->parse($path);

        $this->assertSame(['Missing required column(s): course_name.'], $parsed['errors']);
        $this->assertSame([], $parsed['rows']);
    }

    public function test_too_many_rows_is_a_file_error(): void
    {
        $path = $this->csvFile("course_code,course_name,class_name\n".str_repeat("DFC20283,DATABASE FUNDAMENTALS,DIT2A\n", AcademicOfferingImportService::MAX_ROWS + 1));

        $parsed = (new AcademicOfferingImportService())->parse($path);

        $this->assertSame(['The file has more than 2000 data rows.'], $parsed['errors']);
        $this->assertSame([], $parsed['rows']);
    }
}
```

- [ ] **Step 3: Run to verify failure**

Run: `composer test -- --filter=AcademicOfferingImportParseTest`
Expected: FAIL / error, `Class "App\Modules\AcademicCore\Services\AcademicOfferingImportService" not found`.

- [ ] **Step 4: Implement parse**

`app/Modules/AcademicCore/Services/AcademicOfferingImportService.php`:

```php
<?php

namespace App\Modules\AcademicCore\Services;

class AcademicOfferingImportService
{
    public const REQUIRED_COLUMNS = ['course_code', 'course_name', 'class_name'];

    public const MAX_ROWS = 2000;

    /**
     * Read a CSV into normalised rows. A non-empty "errors" list is a file-level failure.
     *
     * @return array{rows: list<array{line: int, course_code: string, course_name: string, class_name: string, coordinator: string}>, errors: list<string>}
     */
    public function parse(string $path): array
    {
        $contents = @file_get_contents($path);

        if ($contents === false) {
            return ['rows' => [], 'errors' => ['The file could not be read.']];
        }

        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        $firstLine = strtok($contents, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $contents);
        rewind($stream);

        try {
            $header = fgetcsv($stream, null, $delimiter, '"', '');

            if ($header === false || $header === [null]) {
                return ['rows' => [], 'errors' => ['The file is empty.']];
            }

            $columns = array_map(fn ($name): string => strtolower(trim((string) $name)), $header);
            $missing = array_values(array_diff(self::REQUIRED_COLUMNS, $columns));

            if ($missing !== []) {
                return ['rows' => [], 'errors' => ['Missing required column(s): '.implode(', ', $missing).'.']];
            }

            $index = array_flip($columns);
            $rows = [];
            $line = 1;

            while (($record = fgetcsv($stream, null, $delimiter, '"', '')) !== false) {
                $line++;

                if ($record === [null] || trim(implode('', array_map('strval', $record))) === '') {
                    continue;
                }

                if (count($rows) >= self::MAX_ROWS) {
                    return ['rows' => [], 'errors' => ['The file has more than '.self::MAX_ROWS.' data rows.']];
                }

                $value = fn (string $column): string => isset($index[$column])
                    ? trim((string) ($record[$index[$column]] ?? ''))
                    : '';

                $rows[] = [
                    'line' => $line,
                    'course_code' => strtoupper($value('course_code')),
                    'course_name' => preg_replace('/\s+/', ' ', $value('course_name')) ?? '',
                    'class_name' => strtoupper(preg_replace('/\s+/', '', $value('class_name')) ?? ''),
                    'coordinator' => $value('coordinator'),
                ];
            }

            return ['rows' => $rows, 'errors' => []];
        } finally {
            fclose($stream);
        }
    }
}
```

- [ ] **Step 5: Run to verify pass**

Run: `composer test -- --filter=AcademicOfferingImportParseTest`
Expected: 4 tests PASS.

- [ ] **Step 6: Commit**

```bash
git add tests/Support/AcademicImportFixtures.php tests/Unit/AcademicCore/AcademicOfferingImportParseTest.php app/Modules/AcademicCore/Services/AcademicOfferingImportService.php
git commit -m "Add CSV parsing for Academic Core offering import

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 3: Plan and execute

**Files:**
- Create: `app/Modules/AcademicCore/Services/AcademicOfferingImportPlan.php`
- Modify: `app/Modules/AcademicCore/Services/AcademicOfferingImportService.php` (add `plan`, `execute`, helpers)
- Create: `tests/Feature/AcademicCore/AcademicOfferingImportServiceTest.php`

**Interfaces:**
- Consumes: `parse()` and `AcademicImportFixtures` from Task 2.
- Produces:
  - `AcademicOfferingImportService::plan(array $rows, AcademicSemester $semester, Programme $programme): AcademicOfferingImportPlan`
  - `AcademicOfferingImportService::execute(AcademicOfferingImportPlan $plan): array{subjects: int, class_groups: int, offerings_created: int, offerings_updated: int, class_links: int}`. It throws `LogicException` when the plan has errors.
  - `AcademicOfferingImportPlan` public readonly properties:
    - `int $semesterId`, `int $programmeId`
    - `array<string, array{course_code: string, course_name: string, credit_hour: ?int}> $newSubjects`
    - `array<string, array{class_name: string, current_semester: ?string}> $newClassGroups`
    - `array<string, array{course_code: string, course_name: string, offering_id: ?int, class_names: list<string>, offered_semester: ?string, coordinator: ?array{id: int, name: string}}> $offerings` (`offering_id` null means create; otherwise update; `class_names` lists only links still to add)
    - `int $unchangedOfferings`, `list<string> $warnings`, `list<string> $errors`
  - Plan methods: `hasErrors(): bool`, `offeringsToCreate(): array`, `offeringsToUpdate(): array`, `summary(): array{new_subjects: int, new_class_groups: int, offerings_to_create: int, offerings_to_update: int, unchanged_offerings: int, class_links: int, warnings: int, errors: int}`.

- [ ] **Step 1: Write the failing service tests**

`tests/Feature/AcademicCore/AcademicOfferingImportServiceTest.php`:

```php
<?php

namespace Tests\Feature\AcademicCore;

use App\Models\User;
use App\Modules\AcademicCore\Models\AcademicSubjectOffering;
use App\Modules\AcademicCore\Services\AcademicOfferingImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\Support\AcademicImportFixtures;
use Tests\TestCase;

class AcademicOfferingImportServiceTest extends TestCase
{
    use AcademicImportFixtures;
    use RefreshDatabase;

    private function importer(): AcademicOfferingImportService
    {
        return app(AcademicOfferingImportService::class);
    }

    private function rowsFrom(string $csv): array
    {
        $parsed = $this->importer()->parse($this->csvFile($csv));
        $this->assertSame([], $parsed['errors']);

        return $parsed['rows'];
    }

    public function test_it_creates_missing_subjects_class_groups_and_offerings(): void
    {
        $semester = $this->makeSemester();
        $programme = $this->makeProgramme();
        $this->makeSubject('DFC20283', 'DATABASE FUNDAMENTALS');
        $this->makeClassGroup($semester, $programme, 'DIT2A', '2');

        $rows = $this->rowsFrom(
            "course_code,course_name,class_name\n"
            ."DFC20283,DATABASE FUNDAMENTALS,DIT2A\n"
            ."DFC20283,DATABASE FUNDAMENTALS,DIT2B\n"
            ."DFW40292,SECURITY IN WEB DEVELOPMENT,DIT4B\n"
            ."DFW40292,SECURITY IN WEB DEVELOPMENT,DIT5B\n"
        );

        $plan = $this->importer()->plan($rows, $semester, $programme);

        $this->assertFalse($plan->hasErrors());
        $this->assertSame(['DFW40292'], array_keys($plan->newSubjects));
        $this->assertSame(2, $plan->newSubjects['DFW40292']['credit_hour']);
        $this->assertSame(['DIT2B', 'DIT4B', 'DIT5B'], array_keys($plan->newClassGroups));
        $this->assertSame('4', $plan->newClassGroups['DIT4B']['current_semester']);
        $this->assertSame('4 & 5', $plan->offerings['DFW40292']['offered_semester']);
        $this->assertSame('2', $plan->offerings['DFC20283']['offered_semester']);

        $result = $this->importer()->execute($plan);

        $this->assertSame([
            'subjects' => 1,
            'class_groups' => 3,
            'offerings_created' => 2,
            'offerings_updated' => 0,
            'class_links' => 4,
        ], $result);

        $offering = AcademicSubjectOffering::query()
            ->whereHas('subject', fn ($query) => $query->where('course_code', 'DFW40292'))
            ->with('classGroups')
            ->sole();

        $this->assertSame(['DIT4B', 'DIT5B'], $offering->classGroups->pluck('class_name')->sort()->values()->all());
        $this->assertSame('4 & 5', $offering->offered_semester);
        $this->assertSame($programme->id, $offering->programme_id);
        $this->assertTrue($offering->is_active);
    }

    public function test_reimporting_the_same_file_changes_nothing(): void
    {
        $semester = $this->makeSemester();
        $programme = $this->makeProgramme();
        $csv = "course_code,course_name,class_name\nDFW40292,SECURITY IN WEB DEVELOPMENT,DIT4B\n";

        $this->importer()->execute($this->importer()->plan($this->rowsFrom($csv), $semester, $programme));
        $plan = $this->importer()->plan($this->rowsFrom($csv), $semester, $programme);

        $this->assertSame([], $plan->newSubjects);
        $this->assertSame([], $plan->newClassGroups);
        $this->assertSame([], $plan->offerings);
        $this->assertSame(1, $plan->unchangedOfferings);
        $this->assertSame(1, AcademicSubjectOffering::query()->count());
    }

    public function test_it_extends_an_existing_offering_without_detaching_or_overwriting(): void
    {
        $semester = $this->makeSemester();
        $programme = $this->makeProgramme();
        $coordinator = User::factory()->create(['account_status' => 'approved']);
        User::factory()->create(['account_status' => 'approved', 'email' => 'other@example.test']);
        $subject = $this->makeSubject('DFC20283', 'DATABASE FUNDAMENTALS');
        $dit2a = $this->makeClassGroup($semester, $programme, 'DIT2A', '2');
        $dit2c = $this->makeClassGroup($semester, $programme, 'DIT2C', '2');
        $offering = AcademicSubjectOffering::query()->create([
            'academic_semester_id' => $semester->id,
            'academic_subject_id' => $subject->id,
            'programme_id' => $programme->id,
            'coordinator_user_id' => $coordinator->id,
            'is_active' => true,
        ]);
        $offering->classGroups()->sync([$dit2a->id, $dit2c->id]);

        $plan = $this->importer()->plan($this->rowsFrom(
            "course_code,course_name,class_name,coordinator\n"
            ."DFC20283,DATABASE FUNDAMENTALS,DIT2A,other@example.test\n"
            ."DFC20283,DATABASE FUNDAMENTALS,DIT2B,other@example.test\n"
        ), $semester, $programme);

        $this->assertSame(['DIT2B'], $plan->offerings['DFC20283']['class_names']);
        $this->assertSame($offering->id, $plan->offerings['DFC20283']['offering_id']);
        $this->assertNull($plan->offerings['DFC20283']['coordinator']);

        $this->importer()->execute($plan);
        $offering->refresh()->load('classGroups');

        $this->assertSame(['DIT2A', 'DIT2B', 'DIT2C'], $offering->classGroups->pluck('class_name')->sort()->values()->all());
        $this->assertSame($coordinator->id, $offering->coordinator_user_id);
        $this->assertSame(1, AcademicSubjectOffering::query()->count());
    }

    public function test_deleted_and_archived_subjects_block_the_import(): void
    {
        $semester = $this->makeSemester();
        $programme = $this->makeProgramme();
        $this->makeSubject('DFC10263', 'COMPUTER ARCHITECTURE')->delete();
        $this->makeSubject('DFC10273', 'OPERATING SYSTEM')->forceFill(['archived_at' => now()])->save();

        $plan = $this->importer()->plan($this->rowsFrom(
            "course_code,course_name,class_name\n"
            ."DFC10263,COMPUTER ARCHITECTURE,DIT1A\n"
            ."DFC10273,OPERATING SYSTEM,DIT1A\n"
        ), $semester, $programme);

        $this->assertContains('Subject DFC10263 was deleted; restore it first.', $plan->errors);
        $this->assertContains('Subject DFC10273 is archived.', $plan->errors);

        $this->expectException(LogicException::class);
        $this->importer()->execute($plan);
    }

    public function test_archived_class_groups_are_errors_and_inactive_ones_are_warnings(): void
    {
        $semester = $this->makeSemester();
        $programme = $this->makeProgramme();
        $this->makeClassGroup($semester, $programme, 'DIT2A', '2')->forceFill(['archived_at' => now()])->save();
        $this->makeClassGroup($semester, $programme, 'DIT2B', '2')->forceFill(['is_active' => false])->save();

        $plan = $this->importer()->plan($this->rowsFrom(
            "course_code,course_name,class_name\n"
            ."DFC20283,DATABASE FUNDAMENTALS,DIT2A\n"
            ."DFC20283,DATABASE FUNDAMENTALS,DIT2B\n"
        ), $semester, $programme);

        $this->assertContains('Class group DIT2A is archived.', $plan->errors);
        $this->assertContains('Class group DIT2B is inactive; it will still be linked.', $plan->warnings);
    }

    public function test_it_resolves_coordinators_by_email_or_short_code(): void
    {
        $semester = $this->makeSemester();
        $programme = $this->makeProgramme();
        $byEmail = User::factory()->create(['account_status' => 'approved', 'email' => 'mahani@example.test']);
        $byCode = User::factory()->create(['account_status' => 'approved', 'staff_short_code' => 'AZZ']);
        User::factory()->create(['account_status' => 'pending', 'staff_short_code' => 'PND']);

        $plan = $this->importer()->plan($this->rowsFrom(
            "course_code,course_name,class_name,coordinator\n"
            ."DFC10353,PROGRAMMING FUNDAMENTALS,DIT1A,MAHANI@example.test\n"
            ."DFC10273,OPERATING SYSTEM,DIT1A,azz\n"
            ."DFC10263,COMPUTER ARCHITECTURE,DIT1A,PND\n"
            ."DFC20283,DATABASE FUNDAMENTALS,DIT2A,nobody\n"
        ), $semester, $programme);

        $this->assertSame($byEmail->id, $plan->offerings['DFC10353']['coordinator']['id']);
        $this->assertSame($byCode->id, $plan->offerings['DFC10273']['coordinator']['id']);
        $this->assertNull($plan->offerings['DFC10263']['coordinator']);
        $this->assertContains('DFC10263: coordinator "PND" not found; left empty.', $plan->warnings);
        $this->assertContains('DFC20283: coordinator "nobody" not found; left empty.', $plan->warnings);
    }

    public function test_rows_with_missing_required_values_are_errors(): void
    {
        $semester = $this->makeSemester();
        $programme = $this->makeProgramme();

        $plan = $this->importer()->plan($this->rowsFrom(
            "course_code,course_name,class_name\n"
            ."DFC20283,,DIT2A\n"
            .",DATABASE FUNDAMENTALS,DIT2B\n"
        ), $semester, $programme);

        $this->assertSame([
            'Line 2: course_name is required.',
            'Line 3: course_code is required.',
        ], $plan->errors);
    }
}
```

- [ ] **Step 2: Run to verify failure**

Run: `composer test -- --filter=AcademicOfferingImportServiceTest`
Expected: errors such as `Call to undefined method ...AcademicOfferingImportService::plan()`.

- [ ] **Step 3: Create the plan value object**

`app/Modules/AcademicCore/Services/AcademicOfferingImportPlan.php`:

```php
<?php

namespace App\Modules\AcademicCore\Services;

final class AcademicOfferingImportPlan
{
    /**
     * @param  array<string, array{course_code: string, course_name: string, credit_hour: ?int}>  $newSubjects
     * @param  array<string, array{class_name: string, current_semester: ?string}>  $newClassGroups
     * @param  array<string, array{course_code: string, course_name: string, offering_id: ?int, class_names: list<string>, offered_semester: ?string, coordinator: ?array{id: int, name: string}}>  $offerings
     * @param  list<string>  $warnings
     * @param  list<string>  $errors
     */
    public function __construct(
        public readonly int $semesterId,
        public readonly int $programmeId,
        public readonly array $newSubjects,
        public readonly array $newClassGroups,
        public readonly array $offerings,
        public readonly int $unchangedOfferings,
        public readonly array $warnings,
        public readonly array $errors,
    ) {}

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function offeringsToCreate(): array
    {
        return array_filter($this->offerings, fn (array $offering): bool => $offering['offering_id'] === null);
    }

    public function offeringsToUpdate(): array
    {
        return array_filter($this->offerings, fn (array $offering): bool => $offering['offering_id'] !== null);
    }

    /**
     * @return array{new_subjects: int, new_class_groups: int, offerings_to_create: int, offerings_to_update: int, unchanged_offerings: int, class_links: int, warnings: int, errors: int}
     */
    public function summary(): array
    {
        return [
            'new_subjects' => count($this->newSubjects),
            'new_class_groups' => count($this->newClassGroups),
            'offerings_to_create' => count($this->offeringsToCreate()),
            'offerings_to_update' => count($this->offeringsToUpdate()),
            'unchanged_offerings' => $this->unchangedOfferings,
            'class_links' => array_sum(array_map(fn (array $offering): int => count($offering['class_names']), $this->offerings)),
            'warnings' => count($this->warnings),
            'errors' => count($this->errors),
        ];
    }
}
```

- [ ] **Step 4: Add plan, execute and helpers to the service**

Add these imports at the top of `AcademicOfferingImportService.php` (after `namespace`):

```php
use App\Models\User;
use App\Modules\AcademicCore\Models\AcademicClassGroup;
use App\Modules\AcademicCore\Models\AcademicSemester;
use App\Modules\AcademicCore\Models\AcademicSubject;
use App\Modules\AcademicCore\Models\AcademicSubjectOffering;
use App\Modules\GantiGo\Models\Programme;
use Illuminate\Support\Facades\DB;
use LogicException;
```

Add these methods inside the class, after `parse()`:

```php
    /**
     * Work out what an import would do. Reads the database but never writes.
     *
     * @param  list<array{line: int, course_code: string, course_name: string, class_name: string, coordinator: string}>  $rows
     */
    public function plan(array $rows, AcademicSemester $semester, Programme $programme): AcademicOfferingImportPlan
    {
        $errors = [];
        $warnings = [];
        $courses = [];
        $conflictedCoordinators = [];

        foreach ($rows as $row) {
            $missing = array_values(array_filter(
                self::REQUIRED_COLUMNS,
                fn (string $column): bool => $row[$column] === ''
            ));

            if ($missing !== []) {
                $errors[] = "Line {$row['line']}: ".implode(', ', $missing).' is required.';

                continue;
            }

            $code = $row['course_code'];
            $courses[$code] ??= ['course_name' => $row['course_name'], 'class_names' => [], 'coordinator' => ''];
            $courses[$code]['class_names'][$row['class_name']] = true;

            if ($row['coordinator'] === '') {
                continue;
            }

            if ($courses[$code]['coordinator'] === '') {
                $courses[$code]['coordinator'] = $row['coordinator'];
            } elseif (strcasecmp($courses[$code]['coordinator'], $row['coordinator']) !== 0 && ! isset($conflictedCoordinators[$code])) {
                $conflictedCoordinators[$code] = true;
                $warnings[] = "{$code}: more than one coordinator given; using {$courses[$code]['coordinator']}.";
            }
        }

        ksort($courses);
        $coordinators = $this->resolveCoordinators($courses, $warnings);

        // course_code is unique across soft-deleted rows, so trashed subjects must be found too.
        $subjects = AcademicSubject::withTrashed()
            ->whereIn('course_code', array_map('strval', array_keys($courses)))
            ->get()
            ->keyBy('course_code');

        $newSubjects = [];
        $usableCourses = [];

        foreach ($courses as $code => $course) {
            $code = (string) $code;
            $subject = $subjects->get($code);

            if (! $subject) {
                $newSubjects[$code] = [
                    'course_code' => $code,
                    'course_name' => $course['course_name'],
                    'credit_hour' => $this->creditHourFromCode($code),
                ];
                $usableCourses[$code] = $course;

                continue;
            }

            if ($subject->trashed()) {
                $errors[] = "Subject {$code} was deleted; restore it first.";

                continue;
            }

            if ($subject->isArchived()) {
                $errors[] = "Subject {$code} is archived.";

                continue;
            }

            if (! $subject->is_active) {
                $warnings[] = "Subject {$code} is inactive; it will still be used.";
            }

            if (strcasecmp(trim((string) $subject->course_name), $course['course_name']) !== 0) {
                $warnings[] = "Subject {$code}: file name \"{$course['course_name']}\" differs from system name \"{$subject->course_name}\"; the system name is kept.";
            }

            $course['course_name'] = (string) $subject->course_name;
            $usableCourses[$code] = $course;
        }

        $classNames = [];

        foreach ($usableCourses as $course) {
            foreach (array_keys($course['class_names']) as $name) {
                $classNames[(string) $name] = true;
            }
        }

        $classNames = array_map('strval', array_keys($classNames));
        sort($classNames);

        $existingGroups = AcademicClassGroup::query()
            ->where('academic_semester_id', $semester->id)
            ->where('programme_id', $programme->id)
            ->whereIn('class_name', $classNames)
            ->get()
            ->keyBy('class_name');

        $newClassGroups = [];
        $levelOfClass = [];

        foreach ($classNames as $name) {
            $group = $existingGroups->get($name);

            if (! $group) {
                $level = $this->currentSemesterFromName($name);
                $newClassGroups[$name] = ['class_name' => $name, 'current_semester' => $level];
                $levelOfClass[$name] = $level;

                continue;
            }

            if ($group->isArchived()) {
                $errors[] = "Class group {$name} is archived.";
            } elseif (! $group->is_active) {
                $warnings[] = "Class group {$name} is inactive; it will still be linked.";
            }

            $levelOfClass[$name] = $group->current_semester;
        }

        $existingOfferings = AcademicSubjectOffering::query()
            ->where('academic_semester_id', $semester->id)
            ->where('programme_id', $programme->id)
            ->whereIn('academic_subject_id', $subjects->reject(fn (AcademicSubject $subject): bool => $subject->trashed())->pluck('id'))
            ->with('classGroups')
            ->get()
            ->groupBy('academic_subject_id');

        $offerings = [];
        $unchanged = 0;

        foreach ($usableCourses as $code => $course) {
            $code = (string) $code;
            $courseClasses = array_map('strval', array_keys($course['class_names']));
            sort($courseClasses);
            $coordinator = $coordinators[$code] ?? null;
            $subject = $subjects->get($code);
            $matches = $subject ? ($existingOfferings->get($subject->id) ?? collect()) : collect();

            if ($matches->count() > 1) {
                $errors[] = "Duplicate offerings exist for {$code}; resolve manually.";

                continue;
            }

            $offering = $matches->first();

            if ($offering?->isArchived()) {
                $errors[] = "Offering {$code} is archived.";

                continue;
            }

            if ($offering) {
                $linked = $offering->classGroups->pluck('class_name')->all();
                $toLink = array_values(array_diff($courseClasses, $linked));
                $setCoordinator = $offering->coordinator_user_id === null ? $coordinator : null;

                if ($toLink === [] && $setCoordinator === null) {
                    $unchanged++;

                    continue;
                }

                $offerings[$code] = [
                    'course_code' => $code,
                    'course_name' => $course['course_name'],
                    'offering_id' => $offering->id,
                    'class_names' => $toLink,
                    'offered_semester' => null,
                    'coordinator' => $setCoordinator,
                ];

                continue;
            }

            $offerings[$code] = [
                'course_code' => $code,
                'course_name' => $course['course_name'],
                'offering_id' => null,
                'class_names' => $courseClasses,
                'offered_semester' => $this->offeredSemester($courseClasses, $levelOfClass),
                'coordinator' => $coordinator,
            ];
        }

        return new AcademicOfferingImportPlan(
            semesterId: $semester->id,
            programmeId: $programme->id,
            newSubjects: $newSubjects,
            newClassGroups: $newClassGroups,
            offerings: $offerings,
            unchangedOfferings: $unchanged,
            warnings: $warnings,
            errors: $errors,
        );
    }

    /**
     * @return array{subjects: int, class_groups: int, offerings_created: int, offerings_updated: int, class_links: int}
     */
    public function execute(AcademicOfferingImportPlan $plan): array
    {
        if ($plan->hasErrors()) {
            throw new LogicException('An import plan with errors cannot be executed.');
        }

        return DB::transaction(function () use ($plan): array {
            $result = ['subjects' => 0, 'class_groups' => 0, 'offerings_created' => 0, 'offerings_updated' => 0, 'class_links' => 0];

            foreach ($plan->newSubjects as $subject) {
                AcademicSubject::query()->create([
                    'course_code' => $subject['course_code'],
                    'course_name' => $subject['course_name'],
                    'credit_hour' => $subject['credit_hour'],
                    'is_active' => true,
                ]);
                $result['subjects']++;
            }

            foreach ($plan->newClassGroups as $group) {
                AcademicClassGroup::query()->create([
                    'academic_semester_id' => $plan->semesterId,
                    'programme_id' => $plan->programmeId,
                    'class_name' => $group['class_name'],
                    'current_semester' => $group['current_semester'],
                    'is_active' => true,
                ]);
                $result['class_groups']++;
            }

            $subjectIds = AcademicSubject::query()
                ->whereIn('course_code', array_map('strval', array_keys($plan->offerings)))
                ->get(['id', 'course_code'])
                ->mapWithKeys(fn (AcademicSubject $subject): array => [$subject->course_code => $subject->id]);

            $classGroupIds = AcademicClassGroup::query()
                ->where('academic_semester_id', $plan->semesterId)
                ->where('programme_id', $plan->programmeId)
                ->get(['id', 'class_name'])
                ->mapWithKeys(fn (AcademicClassGroup $group): array => [$group->class_name => $group->id]);

            foreach ($plan->offerings as $code => $item) {
                $ids = array_map(fn (string $name): int => $classGroupIds[$name], $item['class_names']);

                if ($item['offering_id'] === null) {
                    $offering = AcademicSubjectOffering::query()->create([
                        'academic_semester_id' => $plan->semesterId,
                        'academic_subject_id' => $subjectIds[(string) $code],
                        'programme_id' => $plan->programmeId,
                        'offered_semester' => $item['offered_semester'],
                        'coordinator_user_id' => $item['coordinator']['id'] ?? null,
                        'is_active' => true,
                    ]);
                    $offering->classGroups()->sync($ids);
                    $result['offerings_created']++;
                } else {
                    $offering = AcademicSubjectOffering::query()->findOrFail($item['offering_id']);
                    $offering->classGroups()->syncWithoutDetaching($ids);

                    if ($item['coordinator'] !== null && $offering->coordinator_user_id === null) {
                        $offering->update(['coordinator_user_id' => $item['coordinator']['id']]);
                    }

                    $result['offerings_updated']++;
                }

                $result['class_links'] += count($ids);
            }

            return $result;
        });
    }

    /**
     * @param  array<string, array{course_name: string, class_names: array<string, true>, coordinator: string}>  $courses
     * @param  list<string>  $warnings
     * @return array<string, array{id: int, name: string}>
     */
    private function resolveCoordinators(array $courses, array &$warnings): array
    {
        $values = [];

        foreach ($courses as $course) {
            if ($course['coordinator'] !== '') {
                $values[strtolower($course['coordinator'])] = true;
            }
        }

        if ($values === []) {
            return [];
        }

        $values = array_map('strval', array_keys($values));

        $users = User::query()
            ->where('account_status', 'approved')
            ->where(fn ($query) => $query->whereIn('email', $values)->orWhereIn('staff_short_code', $values))
            ->get(['id', 'name', 'email', 'staff_short_code']);

        $byEmail = $users->keyBy(fn (User $user): string => strtolower((string) $user->email));
        $byShortCode = $users
            ->filter(fn (User $user): bool => filled($user->staff_short_code))
            ->keyBy(fn (User $user): string => strtolower((string) $user->staff_short_code));

        $resolved = [];

        foreach ($courses as $code => $course) {
            if ($course['coordinator'] === '') {
                continue;
            }

            $key = strtolower($course['coordinator']);
            $user = $byEmail->get($key) ?? $byShortCode->get($key);

            if (! $user) {
                $warnings[] = "{$code}: coordinator \"{$course['coordinator']}\" not found; left empty.";

                continue;
            }

            $resolved[(string) $code] = ['id' => $user->id, 'name' => $user->name];
        }

        return $resolved;
    }

    private function creditHourFromCode(string $code): ?int
    {
        $last = substr($code, -1);

        return ctype_digit($last) ? (int) $last : null;
    }

    private function currentSemesterFromName(string $name): ?string
    {
        return preg_match('/\d+/', $name, $matches) === 1 ? $matches[0] : null;
    }

    /**
     * @param  list<string>  $classNames
     * @param  array<string, ?string>  $levelOfClass
     */
    private function offeredSemester(array $classNames, array $levelOfClass): ?string
    {
        $levels = [];

        foreach ($classNames as $name) {
            $level = $levelOfClass[$name] ?? null;

            if ($level !== null && $level !== '') {
                $levels[(string) $level] = true;
            }
        }

        if ($levels === []) {
            return null;
        }

        $levels = array_map('strval', array_keys($levels));
        sort($levels, SORT_NATURAL);

        return implode(' & ', $levels);
    }
```

- [ ] **Step 5: Run to verify pass**

Run: `composer test -- --filter=AcademicOfferingImport`
Expected: the 7 service tests and the 4 parse tests PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Modules/AcademicCore/Services/AcademicOfferingImportPlan.php app/Modules/AcademicCore/Services/AcademicOfferingImportService.php tests/Feature/AcademicCore/AcademicOfferingImportServiceTest.php
git commit -m "Plan and execute Academic Core offering imports

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 4: Upload, preview and confirm pages

**Files:**
- Create: `app/Modules/AcademicCore/Requests/ImportAcademicSubjectOfferingsRequest.php`
- Create: `app/Modules/AcademicCore/Controllers/AcademicSubjectOfferingImportController.php`
- Create: `resources/views/academic-core/offerings/import/create.blade.php`
- Create: `resources/views/academic-core/offerings/import/preview.blade.php`
- Modify: `resources/views/academic-core/offerings/index.blade.php:2-10`
- Modify: `routes/web.php` (import near line 22; routes before line 261 `Route::resource('offerings', ...)`)
- Create: `tests/Feature/AcademicCore/AcademicOfferingImportHttpTest.php`

**Interfaces:**
- Consumes: `AcademicOfferingImportService::parse/plan/execute`, `AcademicOfferingImportPlan` (Task 3), `AcademicImportFixtures` (Task 2).
- Produces: routes `academic-core.offerings.import.create|template|preview|store`; session key `academic_offering_import` = `array{academic_semester_id: int, programme_id: int, rows: list<array>}`.

- [ ] **Step 1: Write the failing HTTP tests**

`tests/Feature/AcademicCore/AcademicOfferingImportHttpTest.php`:

```php
<?php

namespace Tests\Feature\AcademicCore;

use App\Models\User;
use App\Modules\AcademicCore\Models\AcademicSemester;
use App\Modules\AcademicCore\Models\AcademicSubjectOffering;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\AcademicImportFixtures;
use Tests\TestCase;

class AcademicOfferingImportHttpTest extends TestCase
{
    use AcademicImportFixtures;
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true, 'account_status' => 'approved']);
    }

    private function csvUpload(string $contents): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('offerings.csv', $contents);
    }

    public function test_users_without_manage_permission_are_forbidden(): void
    {
        $user = User::factory()->create(['account_status' => 'approved']);

        $this->actingAs($user)->get(route('academic-core.offerings.import.create'))->assertForbidden();
        $this->actingAs($user)->get(route('academic-core.offerings.import.template'))->assertForbidden();
        $this->actingAs($user)->post(route('academic-core.offerings.import.preview'))->assertForbidden();
        $this->actingAs($user)->post(route('academic-core.offerings.import.store'))->assertForbidden();
    }

    public function test_admin_can_preview_and_confirm_an_import(): void
    {
        $semester = $this->makeSemester();
        $programme = $this->makeProgramme();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('academic-core.offerings.import.create'))
            ->assertOk()
            ->assertSee('Import Subject Offerings');

        $this->actingAs($admin)
            ->post(route('academic-core.offerings.import.preview'), [
                'academic_semester_id' => $semester->id,
                'programme_id' => $programme->id,
                'file' => $this->csvUpload("course_code,course_name,class_name\nDFW40292,SECURITY IN WEB DEVELOPMENT,DIT4B\n"),
            ])
            ->assertOk()
            ->assertSee('DFW40292')
            ->assertSee('Confirm Import');

        $this->assertSame(0, AcademicSubjectOffering::query()->count());

        $this->actingAs($admin)
            ->post(route('academic-core.offerings.import.store'))
            ->assertRedirect(route('academic-core.offerings.index', ['academic_semester_id' => $semester->id]))
            ->assertSessionHas('status');

        $this->assertSame(1, AcademicSubjectOffering::query()->count());
        $this->assertNull(session('academic_offering_import'));
    }

    public function test_a_file_level_error_returns_to_the_form(): void
    {
        $semester = $this->makeSemester();
        $programme = $this->makeProgramme();

        $this->actingAs($this->admin())
            ->from(route('academic-core.offerings.import.create'))
            ->post(route('academic-core.offerings.import.preview'), [
                'academic_semester_id' => $semester->id,
                'programme_id' => $programme->id,
                'file' => $this->csvUpload("course_code,class_name\nDFW40292,DIT4B\n"),
            ])
            ->assertRedirect(route('academic-core.offerings.import.create'))
            ->assertSessionHasErrors('file');
    }

    public function test_archived_semesters_are_rejected(): void
    {
        $semester = $this->makeSemester(['status' => AcademicSemester::STATUS_ARCHIVED, 'is_current' => false]);
        $programme = $this->makeProgramme();

        $this->actingAs($this->admin())
            ->post(route('academic-core.offerings.import.preview'), [
                'academic_semester_id' => $semester->id,
                'programme_id' => $programme->id,
                'file' => $this->csvUpload("course_code,course_name,class_name\nDFW40292,SECURITY IN WEB DEVELOPMENT,DIT4B\n"),
            ])
            ->assertSessionHasErrors('academic_semester_id');
    }

    public function test_confirm_without_a_pending_import_returns_to_the_form(): void
    {
        $this->actingAs($this->admin())
            ->post(route('academic-core.offerings.import.store'))
            ->assertRedirect(route('academic-core.offerings.import.create'))
            ->assertSessionHas('error');
    }

    public function test_admin_can_download_the_template(): void
    {
        $response = $this->actingAs($this->admin())->get(route('academic-core.offerings.import.template'));

        $response->assertOk()->assertDownload('academic-offerings-template.csv');
        $this->assertStringContainsString('course_code,course_name,class_name,coordinator', $response->streamedContent());
    }
}
```

- [ ] **Step 2: Run to verify failure**

Run: `composer test -- --filter=AcademicOfferingImportHttpTest`
Expected: errors, `Route [academic-core.offerings.import.create] not defined.`

- [ ] **Step 3: Create the form request**

`app/Modules/AcademicCore/Requests/ImportAcademicSubjectOfferingsRequest.php`:

```php
<?php

namespace App\Modules\AcademicCore\Requests;

use App\Modules\AcademicCore\Models\AcademicSemester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportAcademicSubjectOfferingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-academic-core') ?? false;
    }

    public function rules(): array
    {
        return [
            'academic_semester_id' => ['required', 'integer', Rule::exists('academic_semesters', 'id')->whereNull('deleted_at')],
            'programme_id' => ['required', 'integer', Rule::exists('programmes', 'id')],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:1024'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $semester = AcademicSemester::query()->find($this->integer('academic_semester_id'));

            if ($semester?->isArchived()) {
                $validator->errors()->add('academic_semester_id', 'Archived semesters cannot receive imports.');
            }
        });
    }
}
```

- [ ] **Step 4: Create the controller**

`app/Modules/AcademicCore/Controllers/AcademicSubjectOfferingImportController.php`:

```php
<?php

namespace App\Modules\AcademicCore\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AcademicCore\Models\AcademicSemester;
use App\Modules\AcademicCore\Requests\ImportAcademicSubjectOfferingsRequest;
use App\Modules\AcademicCore\Services\AcademicOfferingImportService;
use App\Modules\GantiGo\Models\Programme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AcademicSubjectOfferingImportController extends Controller
{
    private const SESSION_KEY = 'academic_offering_import';

    public function __construct(private readonly AcademicOfferingImportService $importer) {}

    public function create(): View
    {
        Gate::authorize('manage-academic-core');

        $semesters = AcademicSemester::query()
            ->where('status', '!=', AcademicSemester::STATUS_ARCHIVED)
            ->orderByDesc('start_date')
            ->get()
            ->reject(fn (AcademicSemester $semester): bool => $semester->isArchived())
            ->values();

        $programmes = Programme::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        return view('academic-core.offerings.import.create', [
            'semesters' => $semesters,
            'programmes' => $programmes,
            'defaultSemesterId' => $semesters->firstWhere('is_current', true)?->id,
            'defaultProgrammeId' => $programmes->firstWhere('code', 'DIT')?->id,
        ]);
    }

    public function template(): StreamedResponse
    {
        Gate::authorize('manage-academic-core');

        return response()->streamDownload(function (): void {
            echo "\xEF\xBB\xBF";
            echo "course_code,course_name,class_name,coordinator\n";
            echo "DFC20283,DATABASE FUNDAMENTALS,DIT2A,\n";
        }, 'academic-offerings-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function preview(ImportAcademicSubjectOfferingsRequest $request): View|RedirectResponse
    {
        $parsed = $this->importer->parse($request->file('file')->getRealPath());

        if ($parsed['errors'] !== []) {
            return back()->withInput()->withErrors(['file' => $parsed['errors']]);
        }

        $semester = AcademicSemester::query()->findOrFail($request->integer('academic_semester_id'));
        $programme = Programme::query()->findOrFail($request->integer('programme_id'));
        $plan = $this->importer->plan($parsed['rows'], $semester, $programme);

        $request->session()->put(self::SESSION_KEY, [
            'academic_semester_id' => $semester->id,
            'programme_id' => $programme->id,
            'rows' => $parsed['rows'],
        ]);

        return view('academic-core.offerings.import.preview', compact('plan', 'semester', 'programme'));
    }

    public function store(Request $request): View|RedirectResponse
    {
        Gate::authorize('manage-academic-core');

        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending)) {
            return redirect()
                ->route('academic-core.offerings.import.create')
                ->with('error', 'The import session expired. Please upload the file again.');
        }

        $semester = AcademicSemester::query()->findOrFail($pending['academic_semester_id']);
        abort_if($semester->isArchived(), 403, 'Archived semesters are read-only.');
        $programme = Programme::query()->findOrFail($pending['programme_id']);

        // Re-plan against the current database so the preview can never be stale.
        $plan = $this->importer->plan($pending['rows'], $semester, $programme);

        if ($plan->hasErrors()) {
            return view('academic-core.offerings.import.preview', compact('plan', 'semester', 'programme'));
        }

        $result = $this->importer->execute($plan);
        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route('academic-core.offerings.index', ['academic_semester_id' => $semester->id])
            ->with('status', "Import complete: {$result['offerings_created']} offerings created, {$result['offerings_updated']} updated, {$result['subjects']} subjects and {$result['class_groups']} class groups added, {$result['class_links']} class links.");
    }
}
```

- [ ] **Step 5: Register routes**

In `routes/web.php`, add the import next to the other Academic Core controller imports (after the `use App\Modules\AcademicCore\Controllers\AcademicSubjectOfferingController;` line):

```php
use App\Modules\AcademicCore\Controllers\AcademicSubjectOfferingImportController;
```

Inside the `academic-core` group, **immediately before** `Route::patch('offerings/{offering}/toggle', ...)`, add:

```php
        Route::get('offerings/import', [AcademicSubjectOfferingImportController::class, 'create'])->name('offerings.import.create');
        Route::get('offerings/import/template', [AcademicSubjectOfferingImportController::class, 'template'])->name('offerings.import.template');
        Route::post('offerings/import/preview', [AcademicSubjectOfferingImportController::class, 'preview'])->name('offerings.import.preview');
        Route::post('offerings/import', [AcademicSubjectOfferingImportController::class, 'store'])->name('offerings.import.store');
```

- [ ] **Step 6: Create the upload form view**

`resources/views/academic-core/offerings/import/create.blade.php`:

```blade
<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-[var(--color-text)]">Import Subject Offerings</h2>
            <p class="mt-1 text-sm text-[var(--color-muted)]">Upload a CSV to create subjects, class groups and offerings for one semester in bulk. Nothing is saved until you confirm the preview.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-toast />

            @if ($semesters->isEmpty())
                <div class="enterprise-card rounded-xl border p-6 text-sm text-[var(--color-muted)] shadow-sm">
                    There is no open semester to import into. Create or activate a semester first.
                </div>
            @else
                <form method="POST" action="{{ route('academic-core.offerings.import.preview') }}" enctype="multipart/form-data" class="enterprise-card space-y-6 rounded-xl border p-6 shadow-sm">
                    @csrf

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="min-w-0">
                            <x-input-label for="academic_semester_id" value="Semester" />
                            <select id="academic_semester_id" name="academic_semester_id" required class="mt-1 block w-full rounded-lg border-[var(--color-border)] bg-[var(--color-surface)] text-sm text-[var(--color-text)] shadow-sm focus:border-[var(--color-accent)] focus:ring-[var(--color-accent)]">
                                @foreach ($semesters as $semester)
                                    <option value="{{ $semester->id }}" @selected((int) old('academic_semester_id', $defaultSemesterId) === $semester->id)>
                                        {{ $semester->name }} ({{ $semester->academic_session }}){{ $semester->is_current ? ' - current' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('academic_semester_id')" class="mt-2" />
                        </div>

                        <div class="min-w-0">
                            <x-input-label for="programme_id" value="Programme" />
                            <select id="programme_id" name="programme_id" required class="mt-1 block w-full rounded-lg border-[var(--color-border)] bg-[var(--color-surface)] text-sm text-[var(--color-text)] shadow-sm focus:border-[var(--color-accent)] focus:ring-[var(--color-accent)]">
                                @foreach ($programmes as $programme)
                                    <option value="{{ $programme->id }}" @selected((int) old('programme_id', $defaultProgrammeId) === $programme->id)>{{ $programme->code }} - {{ $programme->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('programme_id')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="file" value="CSV file" />
                        <input id="file" name="file" type="file" accept=".csv,text/csv" required class="mt-1 block w-full text-sm text-[var(--color-text)]" />
                        <x-input-error :messages="$errors->get('file')" class="mt-2" />
                        <p class="mt-2 break-words text-xs text-[var(--color-muted)]">
                            One row per subject and class. Required columns: <code>course_code</code>, <code>course_name</code>, <code>class_name</code>.
                            Optional: <code>coordinator</code> (staff email or short code). Other columns are ignored.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <x-primary-button>Preview Import</x-primary-button>
                        <a href="{{ route('academic-core.offerings.import.template') }}" class="theme-button-secondary rounded-lg px-4 py-2 text-xs font-semibold uppercase tracking-widest">Download Template</a>
                        <a href="{{ route('academic-core.offerings.index') }}" class="theme-button-secondary rounded-lg px-4 py-2 text-xs font-semibold uppercase tracking-widest">Back</a>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
```

- [ ] **Step 7: Create the preview view**

`resources/views/academic-core/offerings/import/preview.blade.php`:

```blade
@php
    $summary = $plan->summary();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-[var(--color-text)]">Import Preview</h2>
            <p class="mt-1 text-sm text-[var(--color-muted)]">{{ $semester->name }} ({{ $semester->academic_session }}) &middot; {{ $programme->code }}. Nothing has been saved yet.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-stat-card label="New subjects" :value="$summary['new_subjects']" tone="blue" />
                <x-stat-card label="New class groups" :value="$summary['new_class_groups']" tone="purple" />
                <x-stat-card label="Offerings to create" :value="$summary['offerings_to_create']" tone="emerald" />
                <x-stat-card label="Offerings to update" :value="$summary['offerings_to_update']" tone="amber" />
            </div>

            <p class="text-sm text-[var(--color-muted)]">
                {{ $summary['class_links'] }} class link(s) will be added. {{ $summary['unchanged_offerings'] }} offering(s) are already up to date.
            </p>

            @if ($plan->errors !== [])
                <div class="rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200">
                    <p class="font-semibold">{{ count($plan->errors) }} error(s) must be fixed before importing:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($plan->errors as $error)
                            <li class="break-words">{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($plan->warnings !== [])
                <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200">
                    <p class="font-semibold">{{ count($plan->warnings) }} warning(s):</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($plan->warnings as $warning)
                            <li class="break-words">{{ $warning }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($plan->newSubjects !== [])
                <section class="enterprise-card rounded-xl border p-4 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-[var(--color-muted)]">New subjects</h3>
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-[var(--color-border)] text-sm">
                            <thead class="text-left text-xs font-semibold uppercase tracking-wide text-[var(--color-muted)]">
                                <tr><th class="px-3 py-2">Code</th><th class="px-3 py-2">Name</th><th class="px-3 py-2">Credit hour</th></tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--color-border)]">
                                @foreach ($plan->newSubjects as $subject)
                                    <tr>
                                        <td class="px-3 py-2 font-medium text-[var(--color-text)]">{{ $subject['course_code'] }}</td>
                                        <td class="px-3 py-2 text-[var(--color-muted)]">{{ $subject['course_name'] }}</td>
                                        <td class="px-3 py-2 text-[var(--color-muted)]">{{ $subject['credit_hour'] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @if ($plan->newClassGroups !== [])
                <section class="enterprise-card rounded-xl border p-4 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-[var(--color-muted)]">New class groups</h3>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($plan->newClassGroups as $group)
                            <span class="rounded-lg border border-[var(--color-border)] px-3 py-1 text-sm text-[var(--color-text)]">
                                {{ $group['class_name'] }}<span class="text-[var(--color-muted)]">{{ $group['current_semester'] ? ' - sem '.$group['current_semester'] : '' }}</span>
                            </span>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($plan->offerings !== [])
                <section class="enterprise-card rounded-xl border p-4 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-[var(--color-muted)]">Offerings</h3>
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-[var(--color-border)] text-sm">
                            <thead class="text-left text-xs font-semibold uppercase tracking-wide text-[var(--color-muted)]">
                                <tr>
                                    <th class="px-3 py-2">Subject</th>
                                    <th class="px-3 py-2">Action</th>
                                    <th class="px-3 py-2">Offered semester</th>
                                    <th class="px-3 py-2">Classes to link</th>
                                    <th class="px-3 py-2">Coordinator</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--color-border)]">
                                @foreach ($plan->offerings as $offering)
                                    <tr>
                                        <td class="px-3 py-2">
                                            <div class="font-medium text-[var(--color-text)]">{{ $offering['course_code'] }}</div>
                                            <div class="text-[var(--color-muted)]">{{ $offering['course_name'] }}</div>
                                        </td>
                                        <td class="px-3 py-2 text-[var(--color-muted)]">{{ $offering['offering_id'] === null ? 'Create' : 'Add classes' }}</td>
                                        <td class="px-3 py-2 text-[var(--color-muted)]">{{ $offering['offered_semester'] ?? '-' }}</td>
                                        <td class="px-3 py-2 break-words text-[var(--color-muted)]">{{ implode(', ', $offering['class_names']) ?: '-' }}</td>
                                        <td class="px-3 py-2 text-[var(--color-muted)]">{{ $offering['coordinator']['name'] ?? 'Not assigned' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            <div class="flex flex-wrap gap-3">
                @if ($plan->hasErrors())
                    <button type="button" disabled class="theme-button-primary cursor-not-allowed rounded-lg px-4 py-2 text-xs font-semibold uppercase tracking-widest opacity-50">Confirm Import</button>
                @else
                    <form method="POST" action="{{ route('academic-core.offerings.import.store') }}">
                        @csrf
                        <x-primary-button>Confirm Import</x-primary-button>
                    </form>
                @endif
                <a href="{{ route('academic-core.offerings.import.create') }}" class="theme-button-secondary rounded-lg px-4 py-2 text-xs font-semibold uppercase tracking-widest">Upload Another File</a>
            </div>
        </div>
    </div>
</x-app-layout>
```

- [ ] **Step 8: Add the Import button on the offerings index**

In `resources/views/academic-core/offerings/index.blade.php`, replace the single "Create Offering" link in the header:

```blade
            <a href="{{ route('academic-core.offerings.create') }}" class="theme-button-primary inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm font-semibold">Create Offering</a>
```

with:

```blade
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('academic-core.offerings.import.create') }}" class="theme-button-secondary inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm font-semibold">Import CSV</a>
                <a href="{{ route('academic-core.offerings.create') }}" class="theme-button-primary inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm font-semibold">Create Offering</a>
            </div>
```

- [ ] **Step 9: Run to verify pass**

Run: `composer test -- --filter=AcademicOfferingImport`
Expected: the 6 HTTP tests, 7 service tests and 4 parse tests PASS.

- [ ] **Step 10: Lint and full suite**

Run: `vendor/bin/pint app/Modules/AcademicCore tests/Support tests/Unit/AcademicCore tests/Feature/AcademicCore routes/web.php`, then `composer test`.
Expected: Pint fixes style only. The full suite shows no new failures beyond the known list recorded in Task 1.

- [ ] **Step 11: Commit**

```bash
git add app/Modules/AcademicCore/Requests/ImportAcademicSubjectOfferingsRequest.php app/Modules/AcademicCore/Controllers/AcademicSubjectOfferingImportController.php resources/views/academic-core/offerings/import resources/views/academic-core/offerings/index.blade.php routes/web.php tests/Feature/AcademicCore/AcademicOfferingImportHttpTest.php app/Modules/AcademicCore/Services tests/Support tests/Unit/AcademicCore tests/Feature/AcademicCore
git commit -m "Add CSV import pages for Academic Core subject offerings

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 5: Import SESI 2 2026/2027 on local and verify

**Files:** none committed. Temporary script in the session scratchpad only.

**Interfaces:**
- Consumes: the working import (Tasks 2–4) and `JADUAL/offerings-sesi2-2026-2027.csv`.
- Produces: local `jtmk_go` with this semester's offerings, matching what will be done on production.

- [ ] **Step 1: Back up the local DB**

```bash
B="/c/Users/Faizal/Documents/JTMK GO AWS/local-backup-$(date +%Y%m%d-%H%M%S)-before-offering-import"
mkdir -p "$B" && /c/xampp/mysql/bin/mysqldump.exe -uroot --single-transaction --default-character-set=utf8mb4 --result-file="$B/local-jtmk_go.sql" jtmk_go && tail -1 "$B/local-jtmk_go.sql"
```

Expected: `-- Dump completed on ...`.

- [ ] **Step 2: Dry run (plan only) through the real service**

Write `<scratchpad>/import_offerings.php`:

```php
<?php
require 'C:/Users/Faizal/Herd/jtmkgo/vendor/autoload.php';
$app = require 'C:/Users/Faizal/Herd/jtmkgo/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Modules\AcademicCore\Models\AcademicSemester;
use App\Modules\AcademicCore\Services\AcademicOfferingImportService;
use App\Modules\GantiGo\Models\Programme;

$importer = app(AcademicOfferingImportService::class);
$parsed = $importer->parse('C:/Users/Faizal/Herd/jtmkgo/JADUAL/offerings-sesi2-2026-2027.csv');
if ($parsed['errors']) { print_r($parsed['errors']); exit(1); }
$plan = $importer->plan($parsed['rows'], AcademicSemester::query()->findOrFail(3), Programme::query()->where('code', 'DIT')->firstOrFail());
print_r($plan->summary());
print_r($plan->warnings);
print_r($plan->errors);
if (($argv[1] ?? '') === '--execute') {
    print_r($importer->execute($plan));
}
```

Run (PowerShell): `php <scratchpad>\import_offerings.php`
Expected summary: `new_subjects => 5`, `new_class_groups => 9`, `offerings_to_create => 31`, `offerings_to_update => 0`, `class_links => 96`, `errors => 0`. If anything differs, stop and investigate before executing.

- [ ] **Step 3: Execute**

Run: `php <scratchpad>\import_offerings.php --execute`
Expected result: `subjects => 5, class_groups => 9, offerings_created => 31, offerings_updated => 0, class_links => 96`.

- [ ] **Step 4: Verify with SQL**

```bash
/c/xampp/mysql/bin/mysql.exe -uroot jtmk_go -e "SELECT COUNT(*) offerings FROM academic_subject_offerings WHERE academic_semester_id=3 AND deleted_at IS NULL; SELECT COUNT(*) links FROM academic_subject_offering_class_groups l JOIN academic_subject_offerings o ON o.id=l.academic_subject_offering_id WHERE o.academic_semester_id=3; SELECT course_code, course_name, credit_hour FROM academic_subjects WHERE course_code IN ('DFP30522','DFP40532','DFW30282','DFW40292','MPU22162'); SELECT class_name, current_semester FROM academic_class_groups WHERE academic_semester_id=3 AND class_name IN ('DIT1A','DIT1B','DITKL','CMDIT1A','CMDIT1B','CMDIT2','CMDIT3A','CMDIT4B','CMDIT5') ORDER BY class_name;"
```

Expected: 31 offerings, 96 links, 5 subjects with credit hours 2/2/2/2/2, and 9 class groups (`DITKL` with null `current_semester`).

Then re-run the dry run (Step 2). Expected: `offerings_to_create => 0`, `unchanged_offerings => 31`, proving the re-import is a no-op.

- [ ] **Step 5: Deactivate CMDIT5A and CMDIT5B**

`AcademicClassGroupController::toggle` only flips `is_active` through `$classGroup->update(...)` (verified 2026-11-29), so this UPDATE is equivalent:

```bash
/c/xampp/mysql/bin/mysql.exe -uroot jtmk_go -e "UPDATE academic_class_groups SET is_active=0, updated_at=NOW() WHERE academic_semester_id=3 AND class_name IN ('CMDIT5A','CMDIT5B') AND deleted_at IS NULL; SELECT class_name, is_active FROM academic_class_groups WHERE academic_semester_id=3 AND class_name LIKE 'CMDIT5%';"
```
- [ ] **Step 6: Check in the browser**

Open `http://jtmkgo.test/academic-core/offerings?academic_semester_id=3` (logged in as an Academic Core admin). Confirm that 31 offerings are listed, the Import CSV button appears, and the import form renders with SESI 2 2026/2027 and DIT preselected.

---

### Task 6: Push and deploy (permission-gated)

- [ ] **Step 1: Push**

```bash
git push origin feature/program-go
```

- [ ] **Step 2: Ask the user for permission to deploy.** Do not continue without an explicit yes.

- [ ] **Step 3: Pull-only deploy on production** (host `43.217.20.147`; the runbook IP is stale)

```bash
"/c/Program Files/PuTTY/plink.exe" -batch -hostkey SHA256:rgNQ3Vnu4+J6qIXH4hHzh900JSZXU7nVmn1jgIVO4Iw -i "C:\\Users\\Faizal\\Documents\\JTMK GO AWS\\jtmkgo.ppk" ubuntu@43.217.20.147 'cd /var/www/jtmkgo && git status --short && git fetch origin feature/program-go && git pull --ff-only origin feature/program-go && php artisan optimize:clear && php artisan view:cache && git log -1 --oneline'
```

Expected: clean status before the pull, a fast-forward to the pushed commit, and no migration (none is needed).

- [ ] **Step 4: Verify** that `https://go.jtmkpolimas.com/up` returns 200 and that the import page loads for an admin.

- [ ] **Step 5: Production data import.** This is a production data change, so ask the user first. The user uploads `JADUAL/offerings-sesi2-2026-2027.csv` via **Academic Core → Subject Offerings → Import CSV**, checks that the preview shows 5 / 9 / 31 / 96, confirms, then toggles `CMDIT5A`/`CMDIT5B` inactive. Run the dry-run numbers against production first if the user wants Claude to do it.
