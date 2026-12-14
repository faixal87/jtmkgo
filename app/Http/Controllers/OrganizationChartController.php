<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OrganizationChartRoster;
use App\Services\StaffPortraits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class OrganizationChartController extends Controller
{
    public function __invoke(Request $request, OrganizationChartRoster $roster, StaffPortraits $portraits): View|JsonResponse
    {
        $placements = Schema::hasTable('organization_chart_assignments')
            ? DB::table('organization_chart_assignments')->pluck('placement', 'user_id')
            : null;

        $staff = User::query()
            ->approvedStaff()
            ->when($placements !== null, fn ($query) => $query->whereKey($placements->keys()))
            ->get(['id', 'name', 'email', 'phone', 'position', 'grade', 'staff_short_code', 'profile_photo']);

        $placements ??= $roster->initialPlacements($staff);
        $staff = $staff->filter(fn (User $person) => $placements->has($person->id));
        $portraitUrls = $portraits->chartUrls($staff);

        $search = $request->query('q');
        $search = is_string($search) ? mb_strtolower(mb_substr(trim($search), 0, 100)) : '';
        $selectedGrade = $request->query('grade');
        $selectedGrade = is_string($selectedGrade) ? mb_substr($selectedGrade, 0, 30) : '';
        $isFiltered = $search !== '' || $selectedGrade !== '';

        $people = $staff->map(function (User $person) use ($placements, $portraitUrls, $search, $selectedGrade): array {
            $grade = preg_replace('/\s*\(/', ' (', mb_strtoupper(trim((string) $person->grade)));
            preg_match('/^DH\s*(\d+)\b/', $grade, $gradeNumber);
            $gradeGroup = isset($gradeNumber[1]) ? 'DH'.$gradeNumber[1] : $grade;
            $searchableName = mb_strtolower($person->name.' '.$person->staff_short_code);
            $photos = $portraitUrls->get($person->id, []);

            return [
                'id' => $person->id,
                'name' => $person->name,
                'position' => trim((string) $person->position),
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
            ];
        })->sort(fn (array $left, array $right) => ($right['gradeRank'] <=> $left['gradeRank'])
            ?: strcmp($left['grade'], $right['grade'])
            ?: strnatcasecmp($left['name'], $right['name']));

        $chart = [
            'head' => $people->firstWhere('placement', 'head'),
            'tracks' => [$this->track($people, 'sad'), $this->track($people, 'web')],
            'grades' => $people->pluck('gradeGroup')->unique()->values(),
            'total' => $people->count(),
            'matches' => $people->where('matches', true)->count(),
            'filtered' => $isFiltered,
        ];

        if ($request->expectsJson()) {
            return response()->json($chart);
        }

        return view('organization-chart.index', ['chart' => $chart]);
    }

    private function track(Collection $people, string $track): array
    {
        $staff = $people->where('placement', $track.'-staff');
        $groups = $staff->where('matches', true)->groupBy('gradeGroup')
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
