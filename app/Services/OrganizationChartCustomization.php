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

                foreach (['cardStyle', 'backgroundColor'] as $field) {
                    if (array_key_exists($field, $data)) {
                        $settings['people'][$person->id][$field] = $data[$field];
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
