<?php

namespace Tests\Feature;

use App\Jobs\SendOrganizationChartAnnouncementEmail;
use App\Mail\AnnouncementMail;
use App\Models\EmailLog;
use App\Models\FeaturePermission;
use App\Models\Module;
use App\Models\ModuleAdmin;
use App\Models\Setting;
use App\Models\User;
use App\Modules\PhotoRepository\Models\MediaCategory;
use App\Modules\PhotoRepository\Models\MediaPhoto;
use App\Modules\PhotoRepository\Models\MediaProfile;
use App\Services\LandingPageData;
use App\Services\OrganizationChartCustomization;
use App\Support\AnnouncementTemplates;
use App\Support\BrandingSettings;
use App\Support\MailSettings;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class OrganizationChartTest extends TestCase
{
    use RefreshDatabase {
        migrateDatabases as private migrateApplicationDatabases;
    }

    protected function migrateDatabases(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->migrateApplicationDatabases();

            return;
        }

        // Exercise the actual chart/profile/access migrations in memory. Older academic migrations
        // and the legacy short-code index migration contain MySQL-only ALTER/SHOW statements.
        $files = [
            '0001_01_01_000000_create_users_table.php',
            '2026_05_06_051955_add_core_fields_to_users_table.php',
            '2026_05_06_051959_create_modules_table.php',
            '2026_05_06_052003_create_module_user_access_table.php',
            '2026_05_06_052006_create_module_admins_table.php',
            '2026_05_06_060000_create_activity_logs_table.php',
            '2026_05_07_120000_add_profile_and_theme_fields_to_users_table.php',
            '2026_05_07_120010_create_settings_table.php',
            '2026_05_07_130000_add_staff_profile_fields_to_users_table.php',
            '2026_05_07_140000_create_notifications_table.php',
            '2026_05_07_140020_add_force_password_change_to_users_table.php',
            '2026_05_08_100000_add_theme_preference_to_users_table.php',
            '2026_05_10_080000_create_media_profiles_table.php',
            '2026_05_10_080010_create_media_categories_table.php',
            '2026_05_10_080020_create_media_photos_table.php',
            '2026_05_17_090000_add_language_preference_to_users_table.php',
            '2026_05_25_130000_add_audit_requirement_link_and_feature_permissions.php',
            '2026_06_10_090000_add_action_fields_to_notifications_table.php',
            '2026_07_11_090000_create_email_logs_table.php',
            '2026_12_14_000000_create_organization_chart_assignments_table.php',
        ];
        $this->artisan('migrate:fresh', ['--path' => array_map(fn ($file) => database_path('migrations/'.$file), $files), '--realpath' => true]);
        Schema::table('users', function (Blueprint $table): void {
            $table->string('staff_short_code', 20)->nullable()->unique();
        });
    }

    public function test_the_chart_requires_an_approved_account(): void
    {
        $url = route('organization-chart.index');
        $this->get($url)->assertRedirect(route('login'));

        $pending = User::factory()->create(['account_status' => 'pending']);
        $this->actingAs($pending)->get($url)->assertRedirect(route('pending-approval'));
    }

    public function test_the_public_chart_lists_grades_in_order_and_only_official_contacts(): void
    {
        $senior = User::factory()->create([
            'account_status' => 'approved',
            'name' => 'Zahra Senior',
            'grade' => 'DH13(M)',
            'email' => 'zahra@polimas.edu.my',
        ]);
        $junior = User::factory()->create([
            'account_status' => 'approved',
            'name' => 'Amin Junior',
            'grade' => 'DH9',
            'email' => 'amin@example.com',
        ]);
        $pending = User::factory()->create([
            'account_status' => 'pending',
            'name' => 'Pending Staff',
            'email' => 'pending@polimas.edu.my',
        ]);
        DB::table('organization_chart_assignments')->insert([
            ['user_id' => $senior->id, 'placement' => 'sad-staff'],
            ['user_id' => $junior->id, 'placement' => 'sad-staff'],
            ['user_id' => $pending->id, 'placement' => 'sad-staff'],
        ]);

        $this->withoutVite()->get(route('landing'))
            ->assertOk()
            ->assertSeeInOrder(['DH13 (M)', 'Amin Junior', 'DH9'])
            ->assertSee('mailto:zahra@polimas.edu.my')
            ->assertDontSee($junior->email)
            ->assertDontSee($pending->name)
            ->assertDontSee($pending->email);
    }

    public function test_the_public_chart_tidies_names_and_supports_staff_search(): void
    {
        $graded = User::factory()->create(['account_status' => 'approved', 'name' => 'Ts.NOORAZA', 'grade' => 'DH13']);
        $ungraded = User::factory()->create(['account_status' => 'approved', 'name' => 'TS. ABDUL', 'grade' => null, 'position' => 'PENSYARAH']);
        DB::table('organization_chart_assignments')->insert([
            ['user_id' => $graded->id, 'placement' => 'sad-staff'],
            ['user_id' => $ungraded->id, 'placement' => 'sad-staff'],
        ]);

        $response = $this->withoutVite()->get(route('landing'))
            ->assertOk()
            ->assertSee('data-filter-text="Ts. NOORAZA Pensyarah Utama DH13"', false)
            ->assertSee('Ts. ABDUL')
            ->assertDontSee('PENSYARAH');

        $this->assertSame(1, substr_count($response->getContent(), 'Grade not set'));
        $this->assertSame('Ts.NOORAZA', $graded->fresh()->name);
    }

    public function test_the_public_chart_uses_the_configured_card_colors_and_shows_emails(): void
    {
        $graded = User::factory()->create(['account_status' => 'approved', 'grade' => 'DH12', 'email' => 'graded@polimas.edu.my']);
        $custom = User::factory()->create(['account_status' => 'approved', 'grade' => 'DH12']);
        DB::table('organization_chart_assignments')->insert([
            ['user_id' => $graded->id, 'placement' => 'sad-staff'],
            ['user_id' => $custom->id, 'placement' => 'sad-staff'],
        ]);
        Setting::create(['setting_key' => OrganizationChartCustomization::KEY, 'setting_value' => json_encode([
            'appearance' => ['grades' => ['DH12' => ['backgroundColor' => '#38c2f0']]],
            'people' => [$custom->id => ['backgroundColor' => 'red;}', 'cardColor' => '#14234c']],
        ])]);

        $this->withoutVite()->get(route('landing'))
            ->assertOk()
            ->assertSee('style="--accent:#38c2f0"', false)
            ->assertSee('data-person-open', false)
            ->assertSee('style="--card-bg:#14234c;--card-ink:#ffffff"', false)
            ->assertDontSee('red;}', false)
            ->assertSee('href="mailto:graded@polimas.edu.my"', false)
            ->assertDontSee('class="person-contact"', false);
    }

    public function test_the_public_chart_fills_every_row_and_balances_both_tracks(): void
    {
        foreach (['sad-staff' => 19, 'web-staff' => 18] as $placement => $count) {
            User::factory()->count($count)->create(['account_status' => 'approved', 'grade' => 'DH12'])
                ->each(fn (User $user) => DB::table('organization_chart_assignments')->insert(['user_id' => $user->id, 'placement' => $placement]));
        }

        $tracks = app(LandingPageData::class)->organization()['tracks'];

        foreach (['wide' => [5, 5], 'medium' => [7, 7], 'narrow' => [10, 9]] as $size => $rows) {
            foreach ($rows as $track => $expected) {
                $spans = $tracks[$track]['members']->map(fn (array $member) => (int) str($member['spans'])->match("/--{$size}:(\d+)/")->toString());
                $this->assertSame($expected * 12, $spans->sum(), "{$size}, track {$track}");
            }
        }
    }

    public function test_the_public_chart_uses_the_same_portraits_as_the_signed_in_chart(): void
    {
        Storage::fake('public');
        $person = User::factory()->create(['account_status' => 'approved', 'profile_photo' => 'profile-photos/staff.webp']);
        DB::table('organization_chart_assignments')->insert(['user_id' => $person->id, 'placement' => 'sad-staff']);

        $this->withoutVite()->get(route('landing'))->assertOk()->assertSee('src="'.Storage::url('profile-photos/staff.webp').'"', false);

        // The chart's background-free copy is preferred when there is one.
        Storage::disk('public')->put('organization-chart/staff.webp', 'x');
        $this->get(route('landing'))->assertSee('src="'.Storage::url('organization-chart/staff.webp').'"', false);
    }

    public function test_the_landing_page_uses_branding_logos_with_a_wordmark_fallback(): void
    {
        $this->withoutVite()->get(route('landing'))->assertOk()->assertSee('<small>POLIMAS</small>', false);

        app(BrandingSettings::class)->update(['landing_page_logo_1' => 'branding/logo.png', 'system_title' => 'Portal Ujian']);

        $this->get(route('landing'))
            ->assertOk()
            ->assertSee(asset('storage/branding/logo.png'))
            ->assertSee('aria-label="Portal Ujian, home', false)
            ->assertDontSee('<small>POLIMAS</small>', false);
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

    public function test_ordinary_staff_cannot_customize_even_with_a_forged_request(): void
    {
        $viewer = User::factory()->create(['account_status' => 'approved']);
        $target = User::factory()->create(['account_status' => 'approved', 'grade' => 'DH13']);
        $this->actingAs($viewer)->getJson(route('organization-chart.index'))->assertJsonPath('canCustomize', false)->assertJsonCount(0, 'available');
        $this->postJson(route('organization-chart.update', $target), ['revision' => 0, 'grade' => 'DH14', 'placement' => 'head'])
            ->assertForbidden();
        $this->assertSame('DH13', $target->fresh()->grade);
    }

    public function test_superadmin_kj_kpro_and_any_active_module_admin_can_customize(): void
    {
        $target = User::factory()->create(['account_status' => 'approved']);
        $module = Module::create(['name' => 'Example', 'slug' => 'chart-access-test', 'is_active' => true]);
        $super = User::factory()->create(['account_status' => 'approved', 'is_super_admin' => true]);
        $kj = User::factory()->create(['account_status' => 'approved']);
        $kpro = User::factory()->create(['account_status' => 'approved']);
        DB::table('organization_chart_assignments')->insert(['user_id' => $kj->id, 'placement' => 'head']);
        FeaturePermission::create(['user_id' => $kpro->id, 'permission_key' => FeaturePermission::STAFF_DIRECTORY_SENSITIVE_VIEW, 'is_active' => true]);
        $admin = User::factory()->create(['account_status' => 'approved']);
        $assignment = ModuleAdmin::create(['module_id' => $module->id, 'user_id' => $admin->id, 'is_active' => true]);
        foreach ([$super, $kj, $kpro, $admin] as $revision => $actor) {
            $this->actingAs($actor)->getJson(route('organization-chart.index'))->assertJsonPath('canCustomize', true);
            $this->postJson(route('organization-chart.update', $target), ['revision' => $revision, 'grade' => 'DH'.(10 + $revision)])->assertOk();
        }
        $assignment->update(['is_active' => false]);
        $this->actingAs($admin)->postJson(route('organization-chart.update', $target), ['revision' => 4, 'grade' => 'DH14'])->assertForbidden();
    }

    public function test_chart_edits_update_the_actual_profile_without_changing_system_privileges(): void
    {
        $admin = User::factory()->create(['account_status' => 'approved', 'is_super_admin' => true]);
        $target = User::factory()->create(['account_status' => 'approved', 'grade' => 'DH13']);
        $this->actingAs($admin)->postJson(route('organization-chart.update', $target), [
            'revision' => 0, 'placement' => 'web-staff', 'grade' => 'DH14', 'name' => 'Updated Staff',
            'email' => 'updated@example.test', 'phone' => '0123456789', 'staff_short_code' => 'xyz',
            'cardStyle' => 'lower-third', 'backgroundColor' => '#123456', 'is_super_admin' => true,
        ])->assertOk();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'name' => 'Updated Staff', 'grade' => 'DH14', 'staff_short_code' => 'XYZ', 'phone' => '0123456789', 'is_super_admin' => false]);
        $this->assertNull($target->fresh()->email_verified_at);
        $this->getJson(route('organization-chart.index'))->assertJsonPath('tracks.1.groups.0.people.0.grade', 'DH14')
            ->assertJsonPath('tracks.1.groups.0.people.0.appearance.cardStyle', 'lower-third');
        $this->assertDatabaseHas('activity_logs', ['action' => 'organization_chart.updated']);
    }

    public function test_promotion_replaces_the_previous_leader_and_demotion_updates_role_access(): void
    {
        $admin = User::factory()->create(['account_status' => 'approved', 'is_super_admin' => true]);
        $old = User::factory()->create(['account_status' => 'approved']);
        $next = User::factory()->create(['account_status' => 'approved']);
        DB::table('organization_chart_assignments')->insert(['user_id' => $old->id, 'placement' => 'web-lead']);
        FeaturePermission::create(['user_id' => $old->id, 'permission_key' => FeaturePermission::STAFF_DIRECTORY_SENSITIVE_VIEW, 'is_active' => true]);
        $this->actingAs($admin)->postJson(route('organization-chart.update', $next), ['revision' => 0, 'placement' => 'web-lead'])->assertOk();
        $this->assertDatabaseHas('organization_chart_assignments', ['user_id' => $old->id, 'placement' => 'web-staff']);
        $this->assertDatabaseHas('users', ['id' => $next->id, 'position' => 'KETUA PROGRAM (WEB)']);
        $this->assertDatabaseHas('feature_permissions', ['user_id' => $next->id, 'is_active' => true]);
        $this->assertDatabaseHas('feature_permissions', ['user_id' => $old->id, 'is_active' => false]);
        $this->postJson(route('organization-chart.update', $next), ['revision' => 1, 'placement' => 'head'])->assertOk();
        $this->assertSame('KETUA JABATAN', $next->fresh()->position);
        $this->postJson(route('organization-chart.update', $next), ['revision' => 2, 'placement' => 'sad-staff'])->assertOk();
        $this->assertSame('PENSYARAH', $next->fresh()->position);
        $this->assertDatabaseHas('feature_permissions', ['user_id' => $next->id, 'is_active' => false]);
    }

    public function test_manual_moves_and_removal_preserve_accounts_and_reject_stale_edits(): void
    {
        $admin = User::factory()->create(['account_status' => 'approved', 'is_super_admin' => true]);
        $a = User::factory()->create(['account_status' => 'approved', 'grade' => 'DH14']);
        $b = User::factory()->create(['account_status' => 'approved', 'grade' => 'DH9']);
        foreach ([$a, $b] as $staff) {
            DB::table('organization_chart_assignments')->insert(['user_id' => $staff->id, 'placement' => 'sad-staff']);
        }
        $this->actingAs($admin)->postJson(route('organization-chart.update', $b), ['revision' => 0, 'placement' => 'sad-staff', 'before_id' => $a->id])->assertOk();
        $this->getJson(route('organization-chart.index'))->assertJsonPath('tracks.0.groups.0.people.0.id', $b->id);
        $this->postJson(route('organization-chart.update', $a), ['revision' => 0, 'grade' => 'DH10'])->assertStatus(409);
        $this->assertSame('DH14', $a->fresh()->grade);
        $this->postJson(route('organization-chart.update', $b), ['revision' => 1, 'placement' => 'web-staff'])->assertOk();
        $this->postJson(route('organization-chart.update', $b), ['revision' => 2, 'placement' => 'unassigned'])->assertOk();
        $this->assertDatabaseHas('users', ['id' => $b->id, 'account_status' => 'approved']);
        $this->assertDatabaseMissing('organization_chart_assignments', ['user_id' => $b->id]);
    }

    public function test_background_uploads_are_validated_and_saved_per_person(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['account_status' => 'approved', 'is_super_admin' => true]);
        $target = User::factory()->create(['account_status' => 'approved']);
        $this->actingAs($admin)->postJson(route('organization-chart.update', $target), ['revision' => 0, 'cardStyle' => 'malicious', 'backgroundColor' => 'url(evil)'])->assertUnprocessable();
        $this->post(route('organization-chart.update', $target), ['revision' => 0, 'background' => UploadedFile::fake()->image('background.png')], ['Accept' => 'application/json'])->assertOk();
        $settings = json_decode(Setting::where('setting_key', OrganizationChartCustomization::KEY)->value('setting_value'), true);
        $path = $settings['people'][$target->id]['backgroundPath'];
        Storage::disk('public')->assertExists($path);
        $this->postJson(route('organization-chart.update', $target), ['revision' => 1, 'remove_background' => true])->assertOk();
        Storage::disk('public')->assertMissing($path);
    }

    public function test_individual_card_colors_and_typography_are_saved_and_can_inherit_again(): void
    {
        $admin = User::factory()->create(['account_status' => 'approved', 'is_super_admin' => true]);
        $person = User::factory()->create(['account_status' => 'approved', 'grade' => 'DH13']);
        DB::table('organization_chart_assignments')->insert(['user_id' => $person->id, 'placement' => 'sad-staff']);
        $this->actingAs($admin)->postJson(route('organization-chart.update', $person), [
            'revision' => 0, 'cardColor' => '#123456', 'fontFamily' => 'georgia', 'fontSize' => '22',
        ])->assertOk();
        $appearance = $this->chartAppearance($person);
        $this->assertSame('#123456', $appearance['cardColor']);
        $this->assertSame('georgia', $appearance['fontFamily']);
        $this->assertSame(22, $appearance['fontSize']);
        $this->postJson(route('organization-chart.update', $person), ['revision' => 1, 'phone' => '0123456789'])->assertOk();
        $this->assertSame(22, $this->chartAppearance($person)['fontSize']);
        $this->postJson(route('organization-chart.update', $person), ['revision' => 2, 'reset_appearance' => true])->assertOk();
        $this->assertNull($this->chartAppearance($person)['fontSize']);
        $this->assertNull($this->chartAppearance($person)['cardColor']);
    }

    public function test_shared_background_color_replaces_lower_overrides_without_changing_other_fields(): void
    {
        $admin = User::factory()->create(['account_status' => 'approved', 'is_super_admin' => true]);
        $person = User::factory()->create(['account_status' => 'approved', 'grade' => 'DH13', 'name' => 'Existing Name']);
        DB::table('organization_chart_assignments')->insert(['user_id' => $person->id, 'placement' => 'sad-staff']);
        Setting::create(['setting_key' => OrganizationChartCustomization::KEY, 'setting_value' => json_encode([
            'appearance' => ['grades' => ['DH13' => ['backgroundColor' => '#111111', 'fontFamily' => 'verdana']]],
            'people' => [$person->id => ['backgroundColor' => '#222222', 'cardColor' => '#333333', 'backgroundPath' => 'keep.jpg']],
        ])]);
        $this->actingAs($admin)->postJson(route('organization-chart.appearance'), [
            'revision' => 0, 'scope' => 'all', 'appearance' => ['backgroundColor' => '#aabbcc'],
        ])->assertOk();
        $appearance = $this->chartAppearance($person);
        $this->assertSame('#aabbcc', $appearance['backgroundColor']);
        $this->assertSame('#333333', $appearance['cardColor']);
        $this->assertSame('verdana', $appearance['fontFamily']);
        $this->assertSame(Storage::url('keep.jpg'), $appearance['backgroundUrl']);
        $this->assertSame('Existing Name', $person->fresh()->name);
        $this->postJson(route('organization-chart.appearance'), ['revision' => 0, 'scope' => 'all', 'appearance' => ['backgroundColor' => '#000000']])->assertStatus(409);
        $this->assertSame('#aabbcc', $this->chartAppearance($person)['backgroundColor']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'organization_chart.appearance_updated']);
    }

    public function test_grade_styles_follow_current_grades_and_individual_overrides_can_be_cleared(): void
    {
        $admin = User::factory()->create(['account_status' => 'approved', 'is_super_admin' => true]);
        $a = User::factory()->create(['account_status' => 'approved', 'grade' => 'DH13(M)']);
        $b = User::factory()->create(['account_status' => 'approved', 'grade' => 'DH10']);
        foreach ([$a, $b] as $person) {
            DB::table('organization_chart_assignments')->insert(['user_id' => $person->id, 'placement' => 'web-staff']);
        }
        $this->actingAs($admin)->postJson(route('organization-chart.appearance'), [
            'revision' => 0, 'scope' => 'grade', 'grade_group' => 'DH13', 'appearance' => ['backgroundColor' => '#778899', 'fontSize' => 18],
        ])->assertOk();
        $this->assertSame('#778899', $this->chartAppearance($a)['backgroundColor']);
        $this->assertNull($this->chartAppearance($b)['backgroundColor']);
        $b->update(['grade' => 'DH13']);
        $this->assertSame(18, $this->chartAppearance($b)['fontSize']);
        $new = User::factory()->create(['account_status' => 'approved', 'grade' => 'DH13']);
        DB::table('organization_chart_assignments')->insert(['user_id' => $new->id, 'placement' => 'web-staff']);
        $this->assertSame('#778899', $this->chartAppearance($new)['backgroundColor']);
        $this->postJson(route('organization-chart.appearance'), [
            'revision' => 1, 'scope' => 'individual', 'user_id' => $a->id, 'appearance' => ['backgroundColor' => '#aabbcc'],
        ])->assertOk();
        $this->assertSame('#aabbcc', $this->chartAppearance($a)['backgroundColor']);
        $this->assertSame('#778899', $this->chartAppearance($b)['backgroundColor']);
        $this->postJson(route('organization-chart.update', $a), ['revision' => 2, 'reset_appearance' => true])->assertOk();
        $this->assertSame('#778899', $this->chartAppearance($a)['backgroundColor']);
    }

    public function test_shared_appearance_requires_admin_access_and_rejects_invalid_style_values(): void
    {
        $user = User::factory()->create(['account_status' => 'approved']);
        $payload = ['revision' => 0, 'scope' => 'all', 'appearance' => ['backgroundColor' => '#123456']];
        $this->actingAs($user)->postJson(route('organization-chart.appearance'), $payload)->assertForbidden();
        $admin = User::factory()->create(['account_status' => 'approved', 'is_super_admin' => true]);
        $this->actingAs($admin);
        foreach ([['fontSize' => 100], ['fontFamily' => 'url(evil)'], ['cardColor' => 'red;display:none'], ['unknown' => true]] as $invalid) {
            $this->postJson(route('organization-chart.appearance'), [...$payload, 'appearance' => $invalid])->assertUnprocessable();
        }
        $this->postJson(route('organization-chart.appearance'), [...$payload, 'scope' => 'grade', 'grade_group' => 'DH999'])->assertUnprocessable();
        $this->assertDatabaseMissing('settings', ['setting_key' => OrganizationChartCustomization::KEY]);
    }

    private function chartAppearance(User $person): array
    {
        $chart = $this->getJson(route('organization-chart.index'))->assertOk()->json();
        $people = collect([$chart['head']])->merge(collect($chart['tracks'])->flatMap(fn ($track) => [
            $track['lead'], ...collect($track['groups'])->flatMap(fn ($group) => $group['people'])->all(),
        ]))->filter();

        return $people->firstWhere('id', $person->id)['appearance'];
    }

    public function test_print_positions_follow_requested_grades_and_preserve_profile_positions(): void
    {
        $viewer = User::factory()->create(['account_status' => 'approved']);
        $grades = ['DH12' => 'Pensyarah Kanan', 'DH10' => 'Pensyarah Kanan', 'DH13 (M)' => 'Pensyarah Utama', 'DH14' => 'Pensyarah Utama', 'DH9' => 'Pensyarah'];
        foreach ($grades as $grade => $role) {
            $person = User::factory()->create(['account_status' => 'approved', 'grade' => $grade, 'position' => 'Original position']);
            DB::table('organization_chart_assignments')->insert(['user_id' => $person->id, 'placement' => 'sad-staff']);
        }
        $head = User::factory()->create(['account_status' => 'approved', 'grade' => 'DH13']);
        $lead = User::factory()->create(['account_status' => 'approved', 'grade' => 'DH10']);
        DB::table('organization_chart_assignments')->insert([
            ['user_id' => $head->id, 'placement' => 'head'], ['user_id' => $lead->id, 'placement' => 'web-lead'],
        ]);
        $data = $this->actingAs($viewer)->getJson(route('organization-chart.index'))->assertOk()
            ->assertJsonPath('head.chartPosition', 'Ketua Jabatan')->assertJsonPath('tracks.1.lead.chartPosition', 'Ketua Program')
            ->assertJsonPath('branding.polimasUrl', asset('images/organization-chart/polimas.png'))
            ->assertJsonPath('branding.polyccUrl', asset('images/organization-chart/polycc.png'))->json();
        foreach (collect($data['tracks'][0]['groups'])->flatMap(fn ($group) => $group['people']) as $person) {
            $this->assertSame($grades[$person['grade']], $person['chartPosition']);
            $this->assertDatabaseHas('users', ['id' => $person['id'], 'position' => 'Original position']);
        }
    }

    public function test_announcement_email_embeds_the_chart_and_attaches_the_pdf(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('chart.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9ZQmcAAAAASUVORK5CYII='));
        Storage::disk('local')->put('chart.pdf', '%PDF-1.4 test attachment');
        $template = AnnouncementTemplates::organizationChartUpdate();
        $sent = Mail::mailer('array')->to('preview@example.test')->send(new AnnouncementMail(
            $template['subject'], AnnouncementTemplates::personalize($template['html'], 'Test Staff'),
            inlineImages: ['orgchart_cid' => Storage::disk('local')->path('chart.png')],
            fileAttachments: [['path' => Storage::disk('local')->path('chart.pdf'), 'name' => 'Carta-Organisasi-JTMK-Simple.pdf', 'mime' => 'application/pdf']],
        ));
        $email = $sent->getOriginalMessage();
        $this->assertStringContainsString('src="cid:', $email->getHtmlBody());
        $this->assertStringNotContainsString('{orgchart_cid}', $email->getHtmlBody());
        $this->assertStringContainsString('Test Staff', $email->getHtmlBody());
        $this->assertCount(2, $email->getAttachments());
        $this->assertTrue(collect($email->getAttachments())->contains(fn ($part) => $part->getFilename() === 'Carta-Organisasi-JTMK-Simple.pdf' && $part->getMediaSubtype() === 'pdf'));
    }

    public function test_unapproved_announcements_do_not_send(): void
    {
        Mail::fake();
        $recipient = User::factory()->create(['account_status' => 'approved']);
        $log = EmailLog::create(['user_id' => $recipient->id, 'recipient_email' => $recipient->email, 'subject' => 'Review', 'status' => EmailLog::STATUS_QUEUED]);
        Setting::create(['setting_key' => 'orgchart_campaign_test', 'setting_value' => json_encode(['approved' => false])]);
        try {
            (new SendOrganizationChartAnnouncementEmail('orgchart_campaign_test', $recipient->id, $log->id))->handle(app(MailSettings::class));
            $this->fail('An unapproved announcement must not send.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('awaiting review', $exception->getMessage());
        }
        Mail::assertNothingSent();
        $this->assertSame(EmailLog::STATUS_FAILED, $log->fresh()->status);
    }

    public function test_reviewed_announcements_are_idempotent_and_reject_changed_attachments(): void
    {
        Storage::fake('local');
        Mail::fake();
        $recipient = User::factory()->create(['account_status' => 'approved']);
        $campaign = ['approved' => true, 'subject' => 'Reviewed org chart', 'recipient_ids' => [$recipient->id], 'files' => []];
        foreach (['html' => '<p>Hello {name}</p><img src="{orgchart_cid}">', 'image' => 'image', 'pdf' => '%PDF-1.4'] as $kind => $contents) {
            Storage::disk('local')->put('campaign/'.$kind, $contents);
            $campaign['files'][$kind] = ['path' => 'campaign/'.$kind, 'sha256' => hash('sha256', $contents)];
        }
        Setting::create(['setting_key' => 'orgchart_campaign_test', 'setting_value' => json_encode($campaign)]);
        $log = EmailLog::create(['user_id' => $recipient->id, 'recipient_email' => $recipient->email, 'subject' => $campaign['subject'], 'status' => EmailLog::STATUS_QUEUED]);
        $settings = \Mockery::mock(MailSettings::class);
        $settings->shouldReceive('applyToRuntimeConfig')->once();
        $job = new SendOrganizationChartAnnouncementEmail('orgchart_campaign_test', $recipient->id, $log->id);
        $job->handle($settings);
        $job->handle($settings);
        Mail::assertSent(AnnouncementMail::class, 1);
        $this->assertSame(EmailLog::STATUS_SENT, $log->fresh()->status);
        Storage::disk('local')->put('campaign/image', 'changed image');
        $second = EmailLog::create(['user_id' => $recipient->id, 'recipient_email' => $recipient->email, 'subject' => $campaign['subject'], 'status' => EmailLog::STATUS_QUEUED]);
        try {
            (new SendOrganizationChartAnnouncementEmail('orgchart_campaign_test', $recipient->id, $second->id))->handle($settings);
            $this->fail('Changed review attachments must not send.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('has changed', $exception->getMessage());
        }
        Mail::assertSent(AnnouncementMail::class, 1);
        $this->assertSame(EmailLog::STATUS_FAILED, $second->fresh()->status);
    }

    public function test_landing_page_campaign_embeds_its_screenshots_without_a_pdf(): void
    {
        Storage::fake('local');
        Mail::fake();
        $template = AnnouncementTemplates::landingPageUpdate();
        $recipient = User::factory()->create(['name' => 'Test Staff', 'account_status' => 'approved']);
        $campaign = ['approved' => true, 'subject' => $template['subject'], 'images' => [], 'recipient_ids' => [$recipient->id], 'files' => []];
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9ZQmcAAAAASUVORK5CYII=');
        Storage::disk('local')->put('campaign/html', $template['html']);
        $campaign['files']['html'] = ['path' => 'campaign/html', 'sha256' => hash('sha256', $template['html'])];
        $tokens = ['chart_cid', 'advisors_cid', 'subjects_cid'];
        foreach ($tokens as $token) {
            Storage::disk('local')->put('campaign/'.$token, $image);
            $campaign['images'][$token] = ['path' => 'campaign/'.$token, 'sha256' => hash('sha256', $image)];
        }
        Setting::create(['setting_key' => 'landing_campaign_test', 'setting_value' => json_encode($campaign)]);
        $log = EmailLog::create(['user_id' => $recipient->id, 'recipient_email' => $recipient->email, 'subject' => $campaign['subject'], 'status' => EmailLog::STATUS_QUEUED]);
        $settings = \Mockery::mock(MailSettings::class);
        $settings->shouldReceive('applyToRuntimeConfig')->once();

        (new SendOrganizationChartAnnouncementEmail('landing_campaign_test', $recipient->id, $log->id))->handle($settings);

        $this->assertSame(EmailLog::STATUS_SENT, $log->fresh()->status);
        $mailable = Mail::sent(AnnouncementMail::class)->sole();
        $this->assertSame([], $mailable->fileAttachments);
        $this->assertSame($tokens, array_keys($mailable->inlineImages));
        $this->assertStringContainsString('Test Staff', $mailable->htmlBody);
        foreach (['organization', 'advisors', 'subjects'] as $tab) {
            $this->assertStringContainsString('https://go.jtmkpolimas.com/#'.$tab, $mailable->htmlBody);
        }
        $body = view('emails.raw-announcement', ['embedPhotoPath' => null, 'htmlBody' => $mailable->htmlBody, 'inlineImages' => $mailable->inlineImages, 'message' => new class
        {
            public function embed(string $path): string
            {
                return 'cid:screenshot';
            }
        }])->render();
        $this->assertSame(3, substr_count($body, 'src="cid:screenshot"'));
        $this->assertDoesNotMatchRegularExpression('/\{[a-z_]+\}/', $body);
    }
}
