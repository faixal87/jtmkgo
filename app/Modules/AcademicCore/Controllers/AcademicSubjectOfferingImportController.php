<?php

namespace App\Modules\AcademicCore\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AcademicCore\Models\AcademicSemester;
use App\Modules\AcademicCore\Requests\ImportAcademicSubjectOfferingsRequest;
use App\Modules\AcademicCore\Services\AcademicOfferingImportService;
use App\Modules\GantiGo\Models\Programme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AcademicSubjectOfferingImportController extends Controller
{
    private const SESSION_KEY = 'academic_offering_import';

    public function __construct(private readonly AcademicOfferingImportService $importer) {}

    public function create(): View
    {
        Gate::authorize('manage-academic-core');

        $semesters = AcademicSemester::query()
            ->where('status', '!=', AcademicSemester::STATUS_ARCHIVED)
            ->orderByDesc('start_date')
            ->get()
            ->reject(fn (AcademicSemester $semester): bool => $semester->isArchived())
            ->values();

        $programmes = Programme::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        return view('academic-core.offerings.import.create', [
            'semesters' => $semesters,
            'programmes' => $programmes,
            'defaultSemesterId' => $semesters->firstWhere('is_current', true)?->id,
            'defaultProgrammeId' => $programmes->firstWhere('code', 'DIT')?->id,
        ]);
    }

    public function template(): StreamedResponse
    {
        Gate::authorize('manage-academic-core');

        return response()->streamDownload(function (): void {
            echo "\xEF\xBB\xBF";
            echo "course_code,course_name,class_name,coordinator\n";
            echo "DFC20283,DATABASE FUNDAMENTALS,DIT2A,\n";
        }, 'academic-offerings-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function preview(ImportAcademicSubjectOfferingsRequest $request): View|RedirectResponse
    {
        $parsed = $this->importer->parse($request->file('file')->getRealPath());

        if ($parsed['errors'] !== []) {
            return back()->withInput()->withErrors(['file' => $parsed['errors']]);
        }

        $semester = AcademicSemester::query()->findOrFail($request->integer('academic_semester_id'));
        $programme = Programme::query()->findOrFail($request->integer('programme_id'));
        $plan = $this->importer->plan($parsed['rows'], $semester, $programme);

        $request->session()->put(self::SESSION_KEY, [
            'academic_semester_id' => $semester->id,
            'programme_id' => $programme->id,
            'rows' => $parsed['rows'],
        ]);

        return view('academic-core.offerings.import.preview', compact('plan', 'semester', 'programme'));
    }

    public function store(Request $request): View|RedirectResponse
    {
        Gate::authorize('manage-academic-core');

        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending)) {
            return redirect()
                ->route('academic-core.offerings.import.create')
                ->with('error', 'The import session expired. Please upload the file again.');
        }

        $semester = AcademicSemester::query()->findOrFail($pending['academic_semester_id']);
        abort_if($semester->isArchived(), 403, 'Archived semesters are read-only.');
        $programme = Programme::query()->findOrFail($pending['programme_id']);

        // Re-plan against the current database so the preview can never be stale.
        $plan = $this->importer->plan($pending['rows'], $semester, $programme);

        if ($plan->hasErrors()) {
            return view('academic-core.offerings.import.preview', compact('plan', 'semester', 'programme'));
        }

        $result = $this->importer->execute($plan);
        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route('academic-core.offerings.index', ['academic_semester_id' => $semester->id])
            ->with('status', "Import complete: {$result['offerings_created']} offerings created, {$result['offerings_updated']} updated, {$result['subjects']} subjects and {$result['class_groups']} class groups added, {$result['class_links']} class links.");
    }
}
