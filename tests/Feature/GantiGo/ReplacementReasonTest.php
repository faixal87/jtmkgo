<?php

namespace Tests\Feature\GantiGo;

use App\Models\Module;
use App\Models\ModuleUserAccess;
use App\Models\User;
use App\Modules\AcademicCore\Models\AcademicSubjectOffering;
use App\Modules\GantiGo\Models\ClassReplacement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\AcademicImportFixtures;
use Tests\TestCase;

class ReplacementReasonTest extends TestCase
{
    use AcademicImportFixtures;
    use RefreshDatabase;

    private User $lecturer;

    /** @var array<string, mixed> */
    private array $payload;

    protected function setUp(): void
    {
        parent::setUp();

        // Notification emails are queued; never let them reach a real SMTP server.
        Queue::fake();

        $semester = $this->makeSemester();
        $programme = $this->makeProgramme();
        $subject = $this->makeSubject('DFC20283', 'DATABASE FUNDAMENTALS');
        $classGroup = $this->makeClassGroup($semester, $programme, 'DIT2A', '2');
        $offering = AcademicSubjectOffering::query()->create([
            'academic_semester_id' => $semester->id,
            'academic_subject_id' => $subject->id,
            'programme_id' => $programme->id,
            'is_active' => true,
        ]);
        $offering->classGroups()->sync([$classGroup->id]);

        $module = Module::query()->firstOrCreate(
            ['slug' => 'ganti-go'],
            ['name' => 'Ganti Go', 'route_prefix' => 'ganti-go', 'is_active' => true]
        );
        $this->lecturer = User::factory()->create(['account_status' => 'approved']);
        ModuleUserAccess::query()->create([
            'user_id' => $this->lecturer->id,
            'module_id' => $module->id,
            'is_active' => true,
        ]);

        $this->payload = [
            'academic_semester_id' => $semester->id,
            'academic_subject_offering_id' => $offering->id,
            'academic_class_group_ids' => [$classGroup->id],
            'already_implemented' => 0,
            'original_class_date' => now()->toDateString(),
            'original_start_time' => '08:00',
            'original_end_time' => '10:00',
            'replacement_date' => now()->addDay()->toDateString(),
            'replacement_start_time' => '14:00',
            'replacement_end_time' => '16:00',
            'replacement_method' => 'Online',
            'reason_category' => 'rasmi',
            'reason' => 'rasmi_mesyuarat',
            'remarks' => 'Test',
        ];
    }

    public function test_reason_labels_include_the_category(): void
    {
        $this->assertSame('URUSAN RASMI — Mesyuarat Rasmi', ClassReplacement::reasonLabelFor('rasmi_mesyuarat'));
        $this->assertSame('CUTI — Cuti Rehat', ClassReplacement::reasonLabelFor('cuti_rehat'));
        $this->assertSame('URUSAN RASMI — KURSUS', ClassReplacement::reasonLabelFor('kursus'));
        $this->assertSame('URUSAN RASMI', ClassReplacement::reasonLabelFor('urusan_rasmi'));
        $this->assertSame('CUTI', ClassReplacement::reasonLabelFor('cuti'));
        $this->assertSame('No reason provided.', ClassReplacement::reasonLabelFor(null));
    }

    public function test_a_valid_category_and_reason_is_saved(): void
    {
        $this->actingAs($this->lecturer)
            ->post(route('ganti-go.replacements.store'), $this->payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('rasmi_mesyuarat', ClassReplacement::query()->sole()->reason);
    }

    public function test_a_reason_from_another_category_is_rejected(): void
    {
        $this->actingAs($this->lecturer)
            ->post(route('ganti-go.replacements.store'), ['reason_category' => 'cuti'] + $this->payload)
            ->assertSessionHasErrors('reason');

        $this->assertSame(0, ClassReplacement::query()->count());
    }

    public function test_legacy_reasons_cannot_be_selected(): void
    {
        $this->actingAs($this->lecturer)
            ->post(route('ganti-go.replacements.store'), ['reason' => 'kursus'] + $this->payload)
            ->assertSessionHasErrors('reason');
    }

    public function test_the_reason_category_is_required(): void
    {
        $payload = $this->payload;
        unset($payload['reason_category']);

        $this->actingAs($this->lecturer)
            ->post(route('ganti-go.replacements.store'), $payload)
            ->assertSessionHasErrors('reason_category');
    }

    public function test_the_edit_page_asks_for_a_new_reason_on_legacy_records(): void
    {
        $replacement = ClassReplacement::query()->create([
            'user_id' => $this->lecturer->id,
            'academic_semester_id' => $this->payload['academic_semester_id'],
            'academic_subject_offering_id' => $this->payload['academic_subject_offering_id'],
            'already_implemented' => false,
            'original_class_date' => $this->payload['original_class_date'],
            'original_start_time' => '08:00:00',
            'original_end_time' => '10:00:00',
            'replacement_date' => $this->payload['replacement_date'],
            'replacement_start_time' => '14:00:00',
            'replacement_end_time' => '16:00:00',
            'replacement_method' => 'Online',
            'reason' => 'kursus',
            'remarks' => 'Legacy record',
            'status' => ClassReplacement::STATUS_PLANNED,
        ]);
        $replacement->academicClassGroups()->sync($this->payload['academic_class_group_ids']);

        $this->actingAs($this->lecturer)
            ->get(route('ganti-go.replacements.edit', $replacement))
            ->assertOk()
            ->assertSee('Edit Details')
            ->assertSee('Previous reason:')
            ->assertSee('URUSAN RASMI — KURSUS');
    }

    public function test_a_failed_submit_reopens_the_wizard_with_errors(): void
    {
        $payload = $this->payload;
        unset($payload['remarks']);

        $this->actingAs($this->lecturer)
            ->from(route('ganti-go.replacements.create'))
            ->followingRedirects()
            ->post(route('ganti-go.replacements.store'), $payload)
            ->assertOk()
            ->assertSee('The remarks field is required.');
    }

    public function test_the_create_page_renders_the_wizard(): void
    {
        $this->actingAs($this->lecturer)
            ->get(route('ganti-go.replacements.create'))
            ->assertOk()
            ->assertSee('Subject & Classes')
            ->assertSee('Review')
            ->assertSee('aria-label="Close"', false)
            ->assertSee('Select Subject')
            ->assertDontSee('Select course')
            ->assertSee('Tick every class group taking this replacement.')
            ->assertDontSee('Hold Ctrl')
            ->assertSee('URUSAN RASMI')
            ->assertSee('Mesyuarat Rasmi');
    }
}
