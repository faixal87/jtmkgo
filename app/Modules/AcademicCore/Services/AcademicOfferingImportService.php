<?php

namespace App\Modules\AcademicCore\Services;

use App\Models\User;
use App\Modules\AcademicCore\Models\AcademicClassGroup;
use App\Modules\AcademicCore\Models\AcademicSemester;
use App\Modules\AcademicCore\Models\AcademicSubject;
use App\Modules\AcademicCore\Models\AcademicSubjectOffering;
use App\Modules\GantiGo\Models\Programme;
use Illuminate\Support\Facades\DB;
use LogicException;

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
}
