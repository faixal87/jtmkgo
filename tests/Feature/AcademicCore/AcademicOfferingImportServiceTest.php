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
