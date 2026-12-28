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

        $classes = $semester->classGroups()->active()
            ->with(['academicAdvisor' => fn ($query) => $query->approvedStaff()->select('id', 'name', 'email', 'profile_photo')])
            ->get(['id', 'academic_semester_id', 'class_name', 'current_semester', 'academic_advisor_user_id'])
            ->filter(fn (AcademicClassGroup $group) => $this->regularClassLevel($group->class_name) !== null)
            ->keyBy('id');

        $offerings = $semester->subjectOfferings()->active()
            ->whereHas('subject', fn ($query) => $query->active())
            ->with([
                'subject:id,course_code,course_name',
                'classGroups' => fn ($query) => $query->whereIn('academic_class_groups.id', $classes->keys())
                    ->select('academic_class_groups.id'),
            ])
            ->get(['id', 'academic_subject_id', 'offered_semester'])
            ->filter(fn (AcademicSubjectOffering $offering) => $offering->classGroups->isNotEmpty());

        $subjectLevels = $offerings->flatMap(function (AcademicSubjectOffering $offering) use ($classes) {
            $levels = collect(explode('&', (string) $offering->offered_semester))
                ->map($this->semesterLevel(...))->filter(fn (string $level) => $level !== '')->unique()->values();

            return $offering->classGroups->map(function (AcademicClassGroup $group) use ($offering, $classes, $levels) {
                $class = $classes->get($group->id);

                return [
                    'level' => $levels->count() === 1 ? $levels->first() : $this->classSemester($class),
                    'code' => $offering->subject->course_code,
                    'name' => $offering->subject->course_name,
                    'class' => $class->class_name,
                ];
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

        // Both tracks list the same grades, so each grade sits on one shared row of the chart.
        $grades = $people->whereIn('placement', ['sad-staff', 'web-staff'])->groupBy('gradeGroup')
            ->sortKeysUsing(function (string $left, string $right): int {
                $rank = fn (string $grade) => str_starts_with($grade, 'DH') ? (int) substr($grade, 2) : 0;

                return ($rank($right) <=> $rank($left))
                    ?: (($left === 'ungraded') <=> ($right === 'ungraded'))
                    ?: strnatcasecmp($left, $right);
            });

        $tracks = collect(['sad', 'web'])->map(fn (string $track) => [
            'name' => trans('organization-chart.'.$track, locale: 'en'),
            'lead' => $people->firstWhere('placement', $track.'-lead'),
            'grades' => $grades->map(fn (Collection $members, string $grade) => [
                'title' => $grade === 'ungraded' ? 'Grade not set' : $grade,
                'accent' => $grade === 'ungraded' ? null : $members->pluck('cardStyle')->map(fn (string $style) => str($style)->match('/--accent:(#[\da-f]{6})/i')->toString())
                    ->filter()->countBy()->sortDesc()->keys()->first(),
                'members' => $members->where('placement', $track.'-staff')->values(),
            ])->values(),
            'count' => $people->where('placement', $track.'-staff')->count(),
        ]);

        return ['head' => $people->firstWhere('placement', 'head'), 'tracks' => $tracks, 'count' => $people->count()];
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
            'position' => $this->englishPosition($position),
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

    /** The shared chart labels positions in Malay; this page is in English. */
    private function englishPosition(string $position): string
    {
        return match (mb_strtolower($position)) {
            'ketua jabatan' => 'Head of Department',
            'ketua program' => 'Head of Programme',
            'pensyarah utama' => 'Principal Lecturer',
            'pensyarah kanan' => 'Senior Lecturer',
            'pensyarah' => 'Lecturer',
            default => $position === mb_strtoupper($position) ? mb_convert_case($position, MB_CASE_TITLE) : $position,
        };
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
