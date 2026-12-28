<?php

namespace Tests\Feature;

use App\Modules\AcademicCore\Models\AcademicSubjectOffering;
use App\Services\LandingPageData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AcademicImportFixtures;
use Tests\TestCase;

class LandingPageSubjectsTest extends TestCase
{
    use AcademicImportFixtures, RefreshDatabase;

    public function test_subjects_taught_to_combined_classes_are_listed_under_each_class(): void
    {
        $semester = $this->makeSemester();
        $programme = $this->makeProgramme();
        $groups = collect(['DIT3A' => '3', 'DIT3AB' => '3', 'DIT5AB' => '5', 'CMDIT3' => '3'])
            ->map(fn (string $level, string $name) => $this->makeClassGroup($semester, $programme, $name, $level));

        $offer = function (string $code, string $level, array $classes) use ($semester, $programme, $groups): void {
            AcademicSubjectOffering::query()->create([
                'academic_semester_id' => $semester->id,
                'academic_subject_id' => $this->makeSubject($code, 'Subject '.$code)->id,
                'programme_id' => $programme->id,
                'offered_semester' => $level,
                'is_active' => true,
            ])->classGroups()->attach($groups->only($classes)->pluck('id'));
        };
        $offer('AAA1', '3', ['DIT3A', 'DIT3AB']);
        $offer('BBB2', '3 & 5', ['DIT3AB', 'DIT5AB']);
        $offer('CCC3', '3', ['CMDIT3']);

        $academic = app(LandingPageData::class)->academic();
        $listed = $academic['subjectGroups']->mapWithKeys(fn (array $group) => [
            $group['title'] => $group['subjects']->mapWithKeys(fn (array $subject) => [$subject['code'] => $subject['classes']->all()])->all(),
        ])->all();

        $this->assertSame([
            'Semester 3' => ['AAA1' => ['DIT3A', 'DIT3B'], 'BBB2' => ['DIT3A', 'DIT3B']],
            'Semester 5' => ['BBB2' => ['DIT5A', 'DIT5B']],
        ], $listed);
        $this->assertSame(2, $academic['subjectCount']);
        // A combined class is not a separate class with its own advisor.
        $this->assertSame(1, $academic['classCount']);
    }
}
