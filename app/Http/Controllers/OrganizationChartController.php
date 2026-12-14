<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OrganizationChartCustomization;
use App\Services\OrganizationChartRoster;
use App\Services\StaffPortraits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationChartController extends Controller
{
    public function __invoke(Request $request, OrganizationChartRoster $roster, StaffPortraits $portraits, OrganizationChartCustomization $customization): View|JsonResponse
    {
        $canCustomize = $customization->canCustomize($request->user());
        $settings = $customization->settings();
        $placements = Schema::hasTable('organization_chart_assignments')
            ? DB::table('organization_chart_assignments')->pluck('placement', 'user_id')
            : null;

        $staff = User::query()
            ->approvedStaff()
            ->get(['id', 'name', 'email', 'phone', 'position', 'grade', 'staff_short_code', 'profile_photo']);

        $placements ??= $roster->initialPlacements($staff);
        $available = $canCustomize ? $staff->reject(fn (User $person) => $placements->has($person->id))
            ->map(fn (User $person) => ['id' => $person->id, 'name' => $person->name])->sortBy('name')->values() : [];
        $staff = $staff->filter(fn (User $person) => $placements->has($person->id));
        $portraitUrls = $portraits->chartUrls($staff);

        $search = $request->query('q');
        $search = is_string($search) ? mb_strtolower(mb_substr(trim($search), 0, 100)) : '';
        $selectedGrade = $request->query('grade');
        $selectedGrade = is_string($selectedGrade) ? mb_substr($selectedGrade, 0, 30) : '';
        $isFiltered = $search !== '' || $selectedGrade !== '';

        $people = $staff->map(function (User $person) use ($placements, $portraitUrls, $search, $selectedGrade, $settings, $customization): array {
            $grade = preg_replace('/\s*\(/', ' (', mb_strtoupper(trim((string) $person->grade)));
            preg_match('/^DH\s*(\d+)\b/', $grade, $gradeNumber);
            $gradeGroup = isset($gradeNumber[1]) ? 'DH'.$gradeNumber[1] : $grade;
            $searchableName = mb_strtolower($person->name.' '.$person->staff_short_code);
            $photos = $portraitUrls->get($person->id, []);

            return [
                'id' => $person->id,
                'name' => $person->name,
                'position' => trim((string) $person->position),
                'chartPosition' => $customization->displayPosition($placements->get($person->id), $person->grade, $person->position),
                'email' => $person->email,
                'phone' => trim((string) $person->phone),
                'shortCode' => $person->staff_short_code,
                'grade' => $grade,
                'initials' => mb_substr($person->initials(), 0, 2),
                'photoUrl' => $photos[0] ?? null,
                'photoFallbackUrls' => array_slice($photos, 1),
                'profileUrl' => route('staff-directory.index', ['user_id' => $person->id]),
                'placement' => $placements->get($person->id),
                'gradeGroup' => $gradeGroup ?: 'ungraded',
                'gradeRank' => (int) ($gradeNumber[1] ?? 0),
                'matches' => ($search === '' || str_contains($searchableName, $search))
                    && ($selectedGrade === '' || ($gradeGroup ?: 'ungraded') === $selectedGrade),
                'appearance' => [
                    ...$customization->appearance($person, $settings),
                    'backgroundUrl' => isset($settings['people'][$person->id]['backgroundPath'])
                        ? Storage::url($settings['people'][$person->id]['backgroundPath']) : null,
                ],
                'inheritedAppearance' => $customization->appearance($person, $settings, false),
            ];
        })->sort(fn (array $left, array $right) => ($right['gradeRank'] <=> $left['gradeRank'])
            ?: strcmp($left['grade'], $right['grade'])
            ?: strnatcasecmp($left['name'], $right['name']));

        $chart = [
            'head' => $people->firstWhere('placement', 'head'),
            'tracks' => [$this->track($people, 'sad', $settings), $this->track($people, 'web', $settings)],
            'grades' => $people->pluck('gradeGroup')->unique()->values(),
            'total' => $people->count(),
            'matches' => $people->where('matches', true)->count(),
            'filtered' => $isFiltered,
            'canCustomize' => $canCustomize,
            'available' => $available,
            'revision' => (int) ($settings['revision'] ?? 0),
            'updateUrl' => route('organization-chart.update', ['user' => '__USER__']),
            'appearanceUrl' => route('organization-chart.appearance'),
            'appearanceRules' => $canCustomize ? ($settings['appearance'] ?? []) : [],
            'branding' => [
                'polimasUrl' => asset('images/organization-chart/polimas.png'),
                'polyccUrl' => asset('images/organization-chart/polycc.png'),
            ],
        ];

        if ($request->expectsJson()) {
            return response()->json($chart);
        }

        return view('organization-chart.index', ['chart' => $chart]);
    }

    public function update(Request $request, User $user, OrganizationChartCustomization $customization): JsonResponse
    {
        abort_unless($customization->canCustomize($request->user()), 403);
        abort_unless($user->account_status === 'approved' && ! $user->is_super_admin, 404);
        abort_unless(Schema::hasTable('organization_chart_assignments'), 503, __('organization-chart.storage_unavailable'));
        if (is_string($request->input('staff_short_code')) && filled($request->input('staff_short_code'))) {
            $request->merge(['staff_short_code' => strtoupper($request->input('staff_short_code'))]);
        }
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            'placement' => ['sometimes', 'required', Rule::in([...OrganizationChartCustomization::PLACEMENTS, 'unassigned'])],
            'before_id' => ['nullable', 'integer', 'different:user'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'position' => ['sometimes', 'nullable', 'string', 'max:255'],
            'grade' => ['sometimes', 'nullable', 'string', 'max:255'],
            'staff_short_code' => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/^[A-Z0-9]+$/', Rule::unique('users')->ignore($user->id)],
            'cardStyle' => ['sometimes', Rule::in(['classic', 'lower-third', 'minimal'])],
            'backgroundColor' => ['sometimes', 'nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'cardColor' => ['sometimes', 'nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'fontFamily' => ['sometimes', 'nullable', Rule::in(['inter', 'arial', 'georgia', 'times', 'verdana', 'system'])],
            'fontSize' => ['sometimes', 'nullable', 'integer', 'between:10,28'],
            'reset_appearance' => ['sometimes', 'boolean'],
            'background' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=4096,max_height=4096'],
            'remove_background' => ['sometimes', 'boolean'],
        ]);
        $customization->update($request, $user, $data);

        return response()->json(['message' => __('organization-chart.saved')]);
    }

    public function updateAppearance(Request $request, OrganizationChartCustomization $customization): JsonResponse
    {
        abort_unless($customization->canCustomize($request->user()), 403);
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            'scope' => ['required', Rule::in(['all', 'grade', 'individual'])],
            'grade_group' => ['required_if:scope,grade', 'nullable', 'string', 'max:255'],
            'user_id' => ['required_if:scope,individual', 'nullable', 'integer', Rule::exists('users', 'id')->where('account_status', 'approved')->where('is_super_admin', 0)],
            'appearance' => ['required', 'array:cardStyle,backgroundColor,cardColor,fontFamily,fontSize', 'min:1'],
            'appearance.cardStyle' => ['sometimes', 'nullable', Rule::in(['classic', 'lower-third', 'minimal'])],
            'appearance.backgroundColor' => ['sometimes', 'nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'appearance.cardColor' => ['sometimes', 'nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'appearance.fontFamily' => ['sometimes', 'nullable', Rule::in(['inter', 'arial', 'georgia', 'times', 'verdana', 'system'])],
            'appearance.fontSize' => ['sometimes', 'nullable', 'integer', 'between:10,28'],
        ]);
        if ($data['scope'] === 'grade') {
            $grades = User::approvedStaff()->pluck('grade')->map(fn ($grade) => $customization->gradeGroup($grade));
            abort_unless($grades->contains($data['grade_group']), 422, __('organization-chart.invalid_grade'));
        }
        $customization->updateAppearance($request, $data);

        return response()->json(['message' => __('organization-chart.appearance_saved')]);
    }

    private function track(Collection $people, string $track, array $settings): array
    {
        $staff = $people->where('placement', $track.'-staff');
        $order = $settings['order'][$track.'-staff'] ?? [];
        if ($order !== []) {
            $ranks = array_flip($order);
            $staff = $staff->sortBy(fn (array $person) => $ranks[$person['id']] ?? PHP_INT_MAX);
        }
        // Manual order can cross grades; keep the group shape for existing chart consumers.
        $groups = $order !== [] ? collect([['grade' => '', 'people' => $staff->where('matches', true)->values()]]) : null;
        $groups ??= $staff->where('matches', true)->groupBy('gradeGroup')
            ->map(fn (Collection $group, string $grade) => ['grade' => $grade, 'people' => $group->values()])
            ->values();

        return [
            'id' => $track,
            'lead' => $people->firstWhere('placement', $track.'-lead'),
            'total' => $staff->count(),
            'matches' => $groups->sum(fn (array $group) => $group['people']->count()),
            'groups' => $groups,
        ];
    }
}
