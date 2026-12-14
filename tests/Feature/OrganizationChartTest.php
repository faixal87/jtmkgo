<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\PhotoRepository\Models\MediaCategory;
use App\Modules\PhotoRepository\Models\MediaPhoto;
use App\Modules\PhotoRepository\Models\MediaProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrganizationChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_chart_requires_an_approved_account(): void
    {
        $url = route('organization-chart.index');
        $this->get($url)->assertRedirect(route('login'));

        $pending = User::factory()->create(['account_status' => 'pending']);
        $this->actingAs($pending)->get($url)->assertRedirect(route('pending-approval'));
    }

    public function test_the_chart_uses_current_staff_data_and_preserves_leadership_during_filtering(): void
    {
        $approved = User::factory()->state(['account_status' => 'approved']);
        $head = $approved->create(['name' => 'NOOR AZMIZA BINTI IDERIS', 'grade' => 'DH12', 'staff_short_code' => 'NAI']);
        $sadLead = $approved->create(['name' => 'ROHANI BINTI ABU BAKAR', 'grade' => 'DH10']);
        $webLead = $approved->create(['name' => 'NOORHEEZA BINTI MOHD ZAIDIN', 'grade' => 'DH10']);
        $senior = $approved->create([
            'name' => 'Ts.NOORAZA BT OTHMAN',
            'grade' => 'DH13(M)',
            'profile_photo' => 'profiles/nooraza.png',
            'staff_short_code' => 'AZA',
            'position' => 'PENSYARAH',
            'phone' => '012-345 6789',
        ]);
        $junior = $approved->create(['name' => 'NURR HIDAYAH BINTI ABDUS SALAM', 'grade' => 'DH10']);
        $webStaff = $approved->create(['name' => 'MUHAMMAD IRSYAD FAHMI FADHIL', 'grade' => 'DH9']);
        $viewer = $approved->create();
        User::factory()->create(['name' => 'NOORAZURA BINTI NATHA @ MOKHTAR', 'account_status' => 'inactive']);

        $migration = require database_path('migrations/2026_12_14_000000_create_organization_chart_assignments_table.php');
        $migration->up();
        $this->assertDatabaseHas('organization_chart_assignments', ['user_id' => $webStaff->id, 'placement' => 'web-staff']);

        $profile = MediaProfile::query()->create(['linked_user_id' => $senior->id, 'name' => $senior->name]);
        $category = MediaCategory::query()->create(['name' => 'Portraits', 'slug' => 'portraits']);
        MediaPhoto::query()->create([
            'media_profile_id' => $profile->id,
            'media_category_id' => $category->id,
            'photo_path' => 'portraits/nooraza.jpg',
            'thumbnail_path' => 'portraits/nooraza-thumb.jpg',
            'status' => MediaPhoto::STATUS_APPROVED,
            'is_current_official' => true,
        ]);

        $this->withoutVite()->actingAs($viewer);
        $this->get(route('organization-chart.index'))->assertOk()->assertViewIs('organization-chart.index');
        $this->getJson(route('organization-chart.index'))
            ->assertOk()
            ->assertJsonPath('total', 6)
            ->assertJsonPath('head.id', $head->id)
            ->assertJsonPath('head.shortCode', 'NAI')
            ->assertJsonPath('tracks.0.lead.id', $sadLead->id)
            ->assertJsonPath('tracks.1.lead.id', $webLead->id)
            ->assertJsonPath('tracks.0.groups.0.grade', 'DH13')
            ->assertJsonPath('tracks.0.groups.0.people.0.grade', 'DH13 (M)')
            ->assertJsonPath('tracks.0.groups.0.people.0.shortCode', 'AZA')
            ->assertJsonPath('tracks.0.groups.0.people.0.photoUrl', Storage::url('portraits/nooraza-thumb.jpg'))
            ->assertJsonPath('tracks.0.groups.0.people.0.photoFallbackUrls', [Storage::url('portraits/nooraza.jpg'), Storage::url('profiles/nooraza.png')])
            ->assertJsonPath('tracks.0.groups.1.people.0.id', $junior->id)
            ->assertJsonPath('head.email', $head->email)
            ->assertJsonPath('tracks.0.groups.0.people.0.position', 'PENSYARAH')
            ->assertJsonPath('tracks.0.groups.0.people.0.phone', '012-345 6789')
            ->assertJsonMissingPath('head.ic_number')
            ->assertJsonMissingPath('head.date_of_birth');

        $senior->update(['name' => 'Ts. Nooraza Binti Othman', 'grade' => 'DH14']);

        $this->getJson(route('organization-chart.index', ['q' => 'AZA', 'grade' => 'DH14']))
            ->assertOk()
            ->assertJsonPath('matches', 1)
            ->assertJsonPath('head.id', $head->id)
            ->assertJsonPath('tracks.0.groups.0.people.0.grade', 'DH14')
            ->assertJsonPath('tracks.0.groups.0.people.0.name', $senior->name)
            ->assertJsonCount(0, 'tracks.1.groups');

        DB::table('organization_chart_assignments')->where('user_id', $webStaff->id)->update(['placement' => 'sad-staff']);
        $migration->up();
        $this->assertDatabaseHas('organization_chart_assignments', ['user_id' => $webStaff->id, 'placement' => 'sad-staff']);
    }

    public function test_staff_are_ordered_by_grade_with_acting_grades_after_the_plain_grade(): void
    {
        $approved = User::factory()->state(['account_status' => 'approved']);
        $staff = [
            'SALEHAH BINTI OMAR' => 'DH10',
            'ANIS ELIANI BINTI ABDUL RAHMAN' => 'DH13 (M)',
            'UMAIMAH BINTI MOKHTAR' => 'DH13',
            'AFZANIZAM BIN ALIAS' => 'DH14 (M)',
            'MAZUIN BINTI STAPAH @ SALLEH' => 'DH13',
        ];
        foreach ($staff as $name => $grade) {
            $approved->create(['name' => $name, 'grade' => $grade]);
        }
        $this->assignInitialPlacements();

        $chart = $this->actingAs($approved->create())->getJson(route('organization-chart.index'))->assertOk()->json();

        $this->assertSame(
            ['AFZANIZAM BIN ALIAS', 'MAZUIN BINTI STAPAH @ SALLEH', 'UMAIMAH BINTI MOKHTAR', 'ANIS ELIANI BINTI ABDUL RAHMAN', 'SALEHAH BINTI OMAR'],
            collect($chart['tracks'][0]['groups'])->flatMap(fn (array $group) => array_column($group['people'], 'name'))->all(),
        );
    }

    public function test_a_cutout_is_used_only_for_the_photo_it_was_made_from(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('organization-chart/first.webp', 'cutout');
        $head = User::factory()->create(['name' => 'NOOR AZMIZA BINTI IDERIS', 'account_status' => 'approved', 'profile_photo' => 'profile-photos/first.webp']);
        $this->assignInitialPlacements();
        $url = route('organization-chart.index');

        $this->actingAs($head)->getJson($url)
            ->assertJsonPath('head.photoUrl', Storage::url('organization-chart/first.webp'))
            ->assertJsonPath('head.photoFallbackUrls', [Storage::url('profile-photos/first.webp')]);

        $head->update(['profile_photo' => 'profile-photos/second.webp']);

        $this->getJson($url)->assertJsonPath('head.photoUrl', Storage::url('profile-photos/second.webp'));
    }

    /** The migration seeds placements from existing staff, so it has to run again once the test's staff exist. */
    private function assignInitialPlacements(): void
    {
        (require database_path('migrations/2026_12_14_000000_create_organization_chart_assignments_table.php'))->up();
    }
}
