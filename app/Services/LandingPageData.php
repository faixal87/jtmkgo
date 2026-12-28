<?php

namespace App\Services;

use App\Models\User;
use App\Modules\AcademicCore\Models\AcademicClassGroup;
use App\Modules\AcademicCore\Models\AcademicSemester;
use App\Modules\AcademicCore\Models\AcademicSubjectOffering;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class LandingPageData
{
    public function __construct(
        private OrganizationChartRoster $roster,
        private OrganizationChartCustomization $chart,
        private StaffPortraits $portraits,
    ) {}

    public function academic(): array
    {
        $semester = Schema::hasTable('academic_semesters')
            ? AcademicSemester::query()->current()->active()->latest('start_date')->first()
            : null;

        if (! $semester) {
            return [
                'semester' => null, 'subjectGroups' => collect(), 'subjectCount' => 0,
                'advisorGroups' => collect(), 'advisorCount' => 0, 'classCount' => 0,
            ];
        }

        $activeClasses = $semester->classGroups()->active()
            ->with(['academicAdvisor' => fn ($query) => $query->approvedStaff()->select('id', 'name', 'email', 'profile_photo')])
            ->get(['id', 'academic_semester_id', 'class_name', 'current_semester', 'academic_advisor_user_id'])
            ->keyBy('id');
        $classes = $activeClasses->filter(fn (AcademicClassGroup $group) => $this->regularClassLevel($group->class_name) !== null);
        // Subjects are also taught to combined classes: DIT3AB is DIT3A and DIT3B together.
        $taughtClasses = $activeClasses->map(fn (AcademicClassGroup $group) => $this->regularClassNames($group->class_name))->filter();

        $offerings = $semester->subjectOfferings()->active()
            ->whereHas('subject', fn ($query) => $query->active())
            ->with([
                'subject:id,course_code,course_name',
                'classGroups' => fn ($query) => $query->whereIn('academic_class_groups.id', $taughtClasses->keys())
                    ->select('academic_class_groups.id'),
            ])
            ->get(['id', 'academic_subject_id', 'offered_semester'])
            ->filter(fn (AcademicSubjectOffering $offering) => $offering->classGroups->isNotEmpty());

        $subjectLevels = $offerings->flatMap(function (AcademicSubjectOffering $offering) use ($activeClasses, $taughtClasses) {
            $levels = collect(explode('&', (string) $offering->offered_semester))
                ->map($this->semesterLevel(...))->filter(fn (string $level) => $level !== '')->unique()->values();

            return $offering->classGroups->flatMap(function (AcademicClassGroup $group) use ($offering, $activeClasses, $taughtClasses, $levels) {
                return array_map(fn (string $class) => [
                    'level' => $levels->count() === 1 ? $levels->first() : $this->classSemester($activeClasses->get($group->id)),
                    'code' => $offering->subject->course_code,
                    'name' => $offering->subject->course_name,
                    'class' => $class,
                ], $taughtClasses->get($group->id));
            });
        })->groupBy('level');

        $advisorPhotos = $this->staffPortraits($classes->pluck('academicAdvisor')->filter()->unique('id'));
        $advisorLevels = $classes->groupBy($this->classSemester(...));

        return [
            'semester' => preg_replace('/\Asesi\b/i', 'Session', $semester->name),
            'subjectGroups' => $this->sortLevels($subjectLevels)->map(fn (Collection $rows, $level) => [
                'title' => $this->semesterLabel((string) $level),
                'subjects' => $rows->groupBy('code')->sortKeys(SORT_NATURAL)->map(fn (Collection $subjects, string $code) => [
                    'code' => $code,
                    'name' => $subjects->first()['name'],
                    'classes' => $subjects->pluck('class')->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values(),
                ])->values(),
            ])->values(),
            'subjectCount' => $offerings->pluck('subject.course_code')->unique()->count(),
            'advisorGroups' => $this->sortLevels($advisorLevels)->map(fn (Collection $rows, $level) => [
                'title' => $this->semesterLabel((string) $level),
                'advisors' => $rows->groupBy(fn (AcademicClassGroup $group) => $group->academicAdvisor?->id)
                    ->map(function (Collection $groups) use ($advisorPhotos) {
                        $advisor = $groups->first()->academicAdvisor;

                        return [
                            'person' => $advisor ? $this->person($advisor, $advisorPhotos, 'Academic Advisor') : null,
                            'classes' => $groups->pluck('class_name')->sort(SORT_NATURAL | SORT_FLAG_CASE)->values(),
                        ];
                    })->sortBy(fn (array $advisor) => $advisor['classes']->first(), SORT_NATURAL | SORT_FLAG_CASE)->values(),
            ])->values(),
            'advisorCount' => $classes->filter(fn (AcademicClassGroup $group) => $group->academicAdvisor !== null)->count(),
            'classCount' => $classes->count(),
        ];
    }

    public function organization(): array
    {
        if (! Schema::hasTable('users')) {
            return ['head' => null, 'tracks' => collect(), 'count' => 0];
        }

        $staff = User::query()->approvedStaff()->get(['id', 'name', 'email', 'grade', 'position', 'profile_photo']);
        $placements = $this->roster->placements($staff);
        $staff = $staff->filter(fn (User $person) => $placements->has($person->id));
        $photos = $this->staffPortraits($staff);
        $settings = $this->chart->settings();
        $people = $staff->map(function (User $person) use ($placements, $photos, $settings) {
            $placement = $placements->get($person->id);

            return [
                ...$this->person($person, $photos, $this->chart->displayPosition($placement, $person->grade, $person->position)),
                'placement' => $placement,
                'cardStyle' => $this->cardStyle($this->chart->appearance($person, $settings)),
                'grade' => preg_replace('/\s*\(/', ' (', mb_strtoupper(trim((string) $person->grade))),
                'gradeGroup' => $this->chart->gradeGroup($person->grade),
            ];
        })->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);

        $rank = fn (string $grade) => str_starts_with($grade, 'DH') ? (int) substr($grade, 2) : 0;
        $staffByTrack = collect(['sad', 'web'])->mapWithKeys(fn (string $track) => [
            $track => $people->where('placement', $track.'-staff')
                ->sortBy(fn (array $person) => -$rank($person['gradeGroup']))->values(),
        ]);
        $largest = $staffByTrack->max(fn (Collection $staff) => $staff->count());

        $tracks = $staffByTrack->map(fn (Collection $staff, string $track) => [
            'name' => trans('organization-chart.'.$track, locale: 'en'),
            'lead' => $people->firstWhere('placement', $track.'-lead'),
            'members' => $staff->zip(
                $this->cardSpans($staff->count(), 4, $largest),
                $this->cardSpans($staff->count(), 3, $largest),
                $this->cardSpans($staff->count(), 2, $staff->count()),
            )->map(fn (Collection $row) => [...$row[0], 'spans' => "--wide:{$row[1]};--medium:{$row[2]};--narrow:{$row[3]}"]),
            'count' => $staff->count(),
        ])->values();

        return ['head' => $people->firstWhere('placement', 'head'), 'tracks' => $tracks, 'count' => $people->count()];
    }

    /**
     * Spans on a 12-column grid that leave no gaps: cards are spread evenly over the rows the largest track needs, so
     * every row is full and both tracks end level.
     *
     * @return list<int>
     */
    private function cardSpans(int $count, int $perRow, int $largest): array
    {
        if ($count === 0) {
            return [];
        }

        $rows = (int) ceil($largest / $perRow);
        // A much smaller track would get very wide cards, so it keeps its own row count.
        if ($count < $rows * 2) {
            $rows = (int) ceil($count / $perRow);
        }

        return collect(range(0, $rows - 1))->flatMap(function (int $row) use ($count, $rows): array {
            $cards = intdiv($count, $rows) + ($row < $count % $rows ? 1 : 0);

            return array_fill(0, $cards, intdiv(12, $cards));
        })->all();
    }

    /** Official photos first; staff without one get the same portrait as the signed-in chart. */
    private function staffPortraits(Collection $staff): Collection
    {
        if (! Schema::hasTable('media_photos') || ! Schema::hasTable('media_profiles')) {
            return collect();
        }

        $official = $this->portraits->officialUrls($staff);
        $fallback = $this->portraits->chartUrls($staff->reject(fn (User $person) => $official->has($person->id)))
            ->map(fn (array $urls) => $urls[0] ?? null)->filter();

        return $official->union($fallback);
    }

    private function person(User $person, Collection $photos, string $position): array
    {
        $email = trim((string) $person->email);

        return [
            'name' => $this->tidyName($person->name),
            'initials' => mb_substr($person->initials(), 0, 2),
            'position' => $position === mb_strtoupper($position) ? mb_convert_case($position, MB_CASE_TITLE) : $position,
            'portrait' => $photos->get($person->id),
            'email' => filter_var($email, FILTER_VALIDATE_EMAIL) && str_ends_with(strtolower($email), '@polimas.edu.my') ? $email : null,
        ];
    }

    /** The signed-in chart's colours: its photo background becomes the accent, and ink stays readable on the card colour. */
    private function cardStyle(array $appearance): string
    {
        $colors = array_filter(
            ['--accent' => $appearance['backgroundColor'], '--card-bg' => $appearance['cardColor']],
            fn (?string $color) => preg_match('/\A#[\da-f]{6}\z/i', (string) $color) === 1,
        );

        if (isset($colors['--card-bg'])) {
            [$red, $green, $blue] = array_map(function (string $hex): float {
                $value = hexdec($hex) / 255;

                return $value <= .04045 ? $value / 12.92 : (($value + .055) / 1.055) ** 2.4;
            }, str_split(substr($colors['--card-bg'], 1), 2));
            $colors['--card-ink'] = .2126 * $red + .7152 * $green + .0722 * $blue > .179 ? '#0f172a' : '#ffffff';
        }

        return collect($colors)->map(fn (string $color, string $name) => $name.':'.$color)->implode(';');
    }

    /** Staff type their own names, so "Ts.ALI" and "TS. ALI" both become "Ts. ALI". */
    private function tidyName(string $name): string
    {
        return trim(preg_replace_callback(
            '/(?<!\pL)(ts|ir|dr)\.\s*/iu',
            fn (array $matches) => ucfirst(strtolower($matches[1])).'. ',
            $name,
        ));
    }

    private function classSemester(AcademicClassGroup $class): string
    {
        $level = $this->semesterLevel($class->current_semester);

        return $level !== '' ? $level : ($this->regularClassLevel($class->class_name) ?? '');
    }

    /** @return list<string> */
    private function regularClassNames(?string $code): array
    {
        return preg_match('/\ADIT\s*([1-9]\d*)\s*([A-Z]+)\z/', (string) $code, $matches) === 1
            ? array_map(fn (string $letter) => 'DIT'.$matches[1].$letter, str_split($matches[2]))
            : [];
    }

    private function regularClassLevel(?string $code): ?string
    {
        return preg_match('/\ADIT\s*([1-9]\d*)\s*[A-Z]\z/', (string) $code, $matches) === 1 ? $matches[1] : null;
    }

    private function semesterLevel(?string $value): string
    {
        $value = trim((string) $value);
        preg_match('/^(?:(?:sem(?:ester)?)[.\s-]*)?(\d+)$/i', $value, $matches);

        return isset($matches[1]) ? (string) (int) $matches[1] : $value;
    }

    private function semesterLabel(string $level): string
    {
        return match (true) {
            $level === '' => 'Semester not set',
            ctype_digit($level) => 'Semester '.$level,
            default => $level,
        };
    }

    private function sortLevels(Collection $groups): Collection
    {
        return $groups->sortKeysUsing(fn (string|int $left, string|int $right) => (($left === '') <=> ($right === ''))
            ?: strnatcasecmp((string) $left, (string) $right));
    }
}
