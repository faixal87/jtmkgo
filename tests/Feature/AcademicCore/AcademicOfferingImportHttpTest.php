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
