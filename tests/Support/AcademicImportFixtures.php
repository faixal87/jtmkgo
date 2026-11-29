<?php

namespace Tests\Support;

use App\Modules\AcademicCore\Models\AcademicClassGroup;
use App\Modules\AcademicCore\Models\AcademicSemester;
use App\Modules\AcademicCore\Models\AcademicSubject;
use App\Modules\GantiGo\Models\Programme;

trait AcademicImportFixtures
{
    protected function csvFile(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'acimp');
        file_put_contents($path, $contents);

        return $path;
    }

    protected function makeSemester(array $overrides = []): AcademicSemester
    {
        return AcademicSemester::query()->create(array_merge([
            'name' => 'SESI 2 2026/2027',
            'academic_session' => '2026/2027',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'status' => AcademicSemester::STATUS_ACTIVE,
            'is_current' => true,
            'auto_activate' => false,
        ], $overrides));
    }

    protected function makeProgramme(string $code = 'DIT'): Programme
    {
        return Programme::query()->firstOrCreate(
            ['code' => $code],
            ['name' => "Diploma {$code}", 'is_active' => true]
        );
    }

    protected function makeSubject(string $code, string $name, array $overrides = []): AcademicSubject
    {
        return AcademicSubject::query()->create(array_merge([
            'course_code' => $code,
            'course_name' => $name,
            'is_active' => true,
        ], $overrides));
    }

    protected function makeClassGroup(AcademicSemester $semester, Programme $programme, string $name, ?string $level = null): AcademicClassGroup
    {
        return AcademicClassGroup::query()->create([
            'academic_semester_id' => $semester->id,
            'programme_id' => $programme->id,
            'class_name' => $name,
            'current_semester' => $level,
            'is_active' => true,
        ]);
    }
}
