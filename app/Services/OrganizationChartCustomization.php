<?php

namespace App\Services;

use App\Models\FeaturePermission;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrganizationChartCustomization
{
    public const KEY = 'organization_chart_customization';

    public const PLACEMENTS = ['head', 'sad-lead', 'web-lead', 'sad-staff', 'web-staff'];

    public const APPEARANCE_FIELDS = ['cardStyle', 'backgroundColor', 'cardColor', 'fontFamily', 'fontSize'];

    public function displayPosition(?string $placement, ?string $grade, ?string $position): string
    {
        return match ($placement) {
            'head' => 'Ketua Jabatan',
            'sad-lead', 'web-lead' => 'Ketua Program',
            default => match ($this->gradeGroup($grade)) {
                'DH12', 'DH10' => 'Pensyarah Utama',
                'DH13', 'DH14' => 'Pensyarah Kanan',
                'DH9' => 'Pensyarah',
                default => trim((string) $position) ?: 'Pensyarah',
            },
        };
    }

    public function gradeGroup(?string $grade): string
    {
        $grade = mb_strtoupper(trim((string) $grade));
        preg_match('/^DH\s*(\d+)\b/', $grade, $match);

        return isset($match[1]) ? 'DH'.$match[1] : ($grade ?: 'ungraded');
    }

    public function appearance(User $person, array $settings, bool $includeIndividual = true): array
    {
        $layers = [
            ['cardStyle' => 'classic', 'backgroundColor' => null, 'cardColor' => null, 'fontFamily' => null, 'fontSize' => null],
            $settings['appearance']['all'] ?? [],
            $settings['appearance']['grades'][$this->gradeGroup($person->grade)] ?? [],
        ];
        if ($includeIndividual) {
            $layers[] = array_intersect_key($settings['people'][$person->id] ?? [], array_flip(self::APPEARANCE_FIELDS));
        }
        $result = $layers[0];
        foreach (array_slice($layers, 1) as $layer) {
            // A cleared override inherits its grade/global value.
            $result = array_replace($result, array_filter($layer, fn ($value) => $value !== null && $value !== ''));
        }

        return $result;
    }

    public function updateAppearance(Request $request, array $data): void
    {
        DB::transaction(function () use ($request, $data): void {
            Setting::firstOrCreate(['setting_key' => self::KEY], ['setting_value' => '{}']);
            $record = Setting::where('setting_key', self::KEY)->lockForUpdate()->firstOrFail();
            $settings = json_decode($record->setting_value, true) ?: [];
            abort_if((int) ($settings['revision'] ?? 0) !== (int) $data['revision'], 409, __('organization-chart.conflict'));
            $changes = $data['appearance'];
            if (isset($changes['fontSize'])) {
                $changes['fontSize'] = (int) $changes['fontSize'];
            }
            $scope = $data['scope'];
            $grade = $data['grade_group'] ?? null;
            $person = $scope === 'individual' ? User::approvedStaff()->findOrFail($data['user_id']) : null;
            if ($person) {
                $settings['people'][$person->id] = array_replace($settings['people'][$person->id] ?? [], $changes);
            } else {
                if ($scope === 'all') {
                    $settings['appearance']['all'] = array_replace($settings['appearance']['all'] ?? [], $changes);
                    foreach ($settings['appearance']['grades'] ?? [] as $key => $rule) {
                        $settings['appearance']['grades'][$key] = array_diff_key($rule, $changes);
                    }
                } else {
                    $settings['appearance']['grades'][$grade] = array_replace($settings['appearance']['grades'][$grade] ?? [], $changes);
                }
                // Applying a shared value makes it uniform, including cards customized previously.
                $affected = User::approvedStaff()->get(['id', 'grade'])->filter(fn ($user) => $scope === 'all' || $this->gradeGroup($user->grade) === $grade);
                foreach ($affected as $user) {
                    if (isset($settings['people'][$user->id])) {
                        $settings['people'][$user->id] = array_diff_key($settings['people'][$user->id], $changes);
                    }
                }
            }
            $settings['revision'] = (int) ($settings['revision'] ?? 0) + 1;
            $record->update(['setting_value' => json_encode($settings, JSON_THROW_ON_ERROR)]);
            ActivityLogger::record('organization_chart.appearance_updated', 'Scope: '.$scope.'; target: '.($person?->id ?? $grade ?? 'all').'; fields: '.implode(', ', array_keys($changes)), $request->user(), $request);
        });
    }

    public function settings(): array
    {
        return json_decode(Setting::where('setting_key', self::KEY)->value('setting_value') ?? '{}', true) ?: [];
    }

    public function canCustomize(User $user): bool
    {
        return $user->is_super_admin
            || $user->canViewSensitiveStaffDirectory()
            || $user->adminModules()->wherePivot('is_active', true)->where('modules.is_active', true)->exists()
            || (Schema::hasTable('organization_chart_assignments') && DB::table('organization_chart_assignments')->where('user_id', $user->id)
                ->whereIn('placement', ['head', 'sad-lead', 'web-lead'])->exists());
    }

    public function update(Request $request, User $person, array $data): void
    {
        $newFile = null;
        $oldFile = null;

        try {
            DB::transaction(function () use ($request, $person, $data, &$newFile, &$oldFile): void {
                Setting::query()->firstOrCreate(['setting_key' => self::KEY], ['setting_value' => '{}']);
                $record = Setting::where('setting_key', self::KEY)->lockForUpdate()->firstOrFail();
                $settings = json_decode($record->setting_value, true) ?: [];
                abort_if((int) ($settings['revision'] ?? 0) !== (int) $data['revision'], 409, __('organization-chart.conflict'));
                $person = User::approvedStaff()->lockForUpdate()->findOrFail($person->id);
                $before = $person->only(['name', 'email', 'phone', 'position', 'grade', 'staff_short_code']);
                $oldPlacement = DB::table('organization_chart_assignments')->where('user_id', $person->id)->value('placement');
                $placement = $data['placement'] ?? $oldPlacement;

                if (array_key_exists('placement', $data)) {
                    // One occupant per leadership position. Replaced leaders remain on the chart as staff.
                    if (in_array($placement, ['head', 'sad-lead', 'web-lead'], true)) {
                        $incumbents = DB::table('organization_chart_assignments')->where('placement', $placement)
                            ->where('user_id', '!=', $person->id)->lockForUpdate()->get();
                        foreach ($incumbents as $incumbent) {
                            $track = $placement === 'head' ? ($settings['people'][$incumbent->user_id]['homeTrack'] ?? 'sad') : explode('-', $placement)[0];
                            $this->assign(User::findOrFail($incumbent->user_id), $track.'-staff', $request);
                        }
                    }

                    if ($placement !== 'head' && $placement !== 'unassigned') {
                        $settings['people'][$person->id]['homeTrack'] = explode('-', $placement)[0];
                    }
                    $this->assign($person, $placement, $request);

                    foreach ($settings['order'] ?? [] as $key => $ids) {
                        $settings['order'][$key] = array_values(array_diff($ids, [$person->id]));
                    }
                    if ($placement !== 'unassigned') {
                        // Start with the same grade/name ordering as the read view, then keep manual ordering.
                        $ids = DB::table('organization_chart_assignments')->join('users', 'users.id', '=', 'user_id')
                            ->where('placement', $placement)->where('users.id', '!=', $person->id)
                            ->where('account_status', 'approved')->where('is_super_admin', false)
                            ->get(['users.id', 'grade', 'name'])->sort(function ($a, $b) {
                                preg_match('/^DH\s*(\d+)/i', (string) $a->grade, $left);
                                preg_match('/^DH\s*(\d+)/i', (string) $b->grade, $right);

                                return ((int) ($right[1] ?? 0) <=> (int) ($left[1] ?? 0))
                                    ?: strcmp((string) $a->grade, (string) $b->grade) ?: strnatcasecmp($a->name, $b->name);
                            })->pluck('id')->all();
                        $ordered = array_values(array_intersect($settings['order'][$placement] ?? [], $ids));
                        $ordered = array_merge($ordered, array_values(array_diff($ids, $ordered)));
                        $beforeId = $data['before_id'] ?? null;
                        if ($beforeId && ! in_array($beforeId, $ordered)) {
                            throw ValidationException::withMessages(['before_id' => __('organization-chart.invalid_target')]);
                        }
                        array_splice($ordered, $beforeId ? array_search($beforeId, $ordered) : count($ordered), 0, [$person->id]);
                        $settings['order'][$placement] = $ordered;
                    }
                }

                $profile = array_intersect_key($data, $before);
                if (array_key_exists('staff_short_code', $profile)) {
                    $profile['staff_short_code'] = filled($profile['staff_short_code']) ? strtoupper($profile['staff_short_code']) : null;
                }
                $person->fill($profile);
                if ($person->isDirty('email')) {
                    $person->email_verified_at = null;
                }
                $person->save();

                if ($request->boolean('reset_appearance')) {
                    $settings['people'][$person->id] = array_diff_key($settings['people'][$person->id] ?? [], array_flip(self::APPEARANCE_FIELDS));
                }
                foreach (self::APPEARANCE_FIELDS as $field) {
                    if (array_key_exists($field, $data)) {
                        $settings['people'][$person->id][$field] = $field === 'fontSize' && $data[$field] !== null ? (int) $data[$field] : $data[$field];
                    }
                }
                if ($request->hasFile('background') || $request->boolean('remove_background')) {
                    $oldFile = $settings['people'][$person->id]['backgroundPath'] ?? null;
                    $newFile = $request->hasFile('background') ? $request->file('background')->store('organization-chart-backgrounds', 'public') : null;
                    abort_if($request->hasFile('background') && ! $newFile, 500, __('organization-chart.save_error'));
                    $settings['people'][$person->id]['backgroundPath'] = $newFile;
                }
                $settings['revision'] = (int) ($settings['revision'] ?? 0) + 1;
                $record->update(['setting_value' => json_encode($settings, JSON_THROW_ON_ERROR)]);
                ActivityLogger::record('organization_chart.updated', 'Updated staff #'.$person->id.'; placement: '.($oldPlacement ?? 'unassigned').' -> '.($placement ?? 'unassigned').'; profile fields: '.implode(', ', array_keys($person->getChanges())), $request->user(), $request);
            });
        } catch (Throwable $exception) {
            if ($newFile) {
                Storage::disk('public')->delete($newFile);
            }
            throw $exception;
        }

        if ($oldFile && $oldFile !== $newFile) {
            Storage::disk('public')->delete($oldFile);
        }
    }

    private function assign(User $person, string $placement, Request $request): void
    {
        $old = DB::table('organization_chart_assignments')->where('user_id', $person->id)->value('placement');
        $wasLeader = in_array($old, ['head', 'sad-lead', 'web-lead'], true);
        $isLeader = in_array($placement, ['head', 'sad-lead', 'web-lead'], true);
        if ($placement === 'unassigned') {
            DB::table('organization_chart_assignments')->where('user_id', $person->id)->delete();
        } else {
            DB::table('organization_chart_assignments')->updateOrInsert(['user_id' => $person->id], ['placement' => $placement]);
        }
        if ($old !== $placement && ($wasLeader || $isLeader)) {
            $person->update(['position' => match ($placement) {
                'head' => 'KETUA JABATAN',
                'sad-lead' => 'KETUA PROGRAM (SAD)',
                'web-lead' => 'KETUA PROGRAM (WEB)',
                default => 'PENSYARAH',
            }]);
            if ($isLeader) {
                FeaturePermission::updateOrCreate(['user_id' => $person->id, 'permission_key' => FeaturePermission::STAFF_DIRECTORY_SENSITIVE_VIEW], [
                    'is_active' => true, 'granted_by' => $request->user()->id, 'granted_at' => now(), 'revoked_at' => null,
                ]);
            } else {
                FeaturePermission::where('user_id', $person->id)->where('permission_key', FeaturePermission::STAFF_DIRECTORY_SENSITIVE_VIEW)
                    ->update(['is_active' => false, 'revoked_at' => now()]);
            }
            ActivityLogger::record('organization_chart.role_changed', 'Staff #'.$person->id.': '.($old ?? 'unassigned').' -> '.$placement, $request->user(), $request);
        }
    }
}
