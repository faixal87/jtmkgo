<?php

namespace Tests\Unit\AcademicCore;

use App\Modules\AcademicCore\Services\AcademicOfferingImportService;
use PHPUnit\Framework\TestCase;
use Tests\Support\AcademicImportFixtures;

class AcademicOfferingImportParseTest extends TestCase
{
    use AcademicImportFixtures;

    public function test_it_normalises_rows_and_ignores_extra_columns(): void
    {
        $path = $this->csvFile("\xEF\xBB\xBFCourse_Code,course_name,class_name,coordinator,catatan\n dfc20283 ,DATABASE   FUNDAMENTALS,cm dit1b,,note\n\n");

        $parsed = (new AcademicOfferingImportService())->parse($path);

        $this->assertSame([], $parsed['errors']);
        $this->assertSame([[
            'line' => 2,
            'course_code' => 'DFC20283',
            'course_name' => 'DATABASE FUNDAMENTALS',
            'class_name' => 'CMDIT1B',
            'coordinator' => '',
        ]], $parsed['rows']);
    }

    public function test_it_detects_a_semicolon_delimiter(): void
    {
        $path = $this->csvFile("course_code;course_name;class_name\nDFC20283;DATABASE FUNDAMENTALS;DIT2A\n");

        $parsed = (new AcademicOfferingImportService())->parse($path);

        $this->assertSame([], $parsed['errors']);
        $this->assertSame('DIT2A', $parsed['rows'][0]['class_name']);
    }

    public function test_a_missing_required_column_is_a_file_error(): void
    {
        $path = $this->csvFile("course_code,class_name\nDFC20283,DIT2A\n");

        $parsed = (new AcademicOfferingImportService())->parse($path);

        $this->assertSame(['Missing required column(s): course_name.'], $parsed['errors']);
        $this->assertSame([], $parsed['rows']);
    }

    public function test_too_many_rows_is_a_file_error(): void
    {
        $path = $this->csvFile("course_code,course_name,class_name\n".str_repeat("DFC20283,DATABASE FUNDAMENTALS,DIT2A\n", AcademicOfferingImportService::MAX_ROWS + 1));

        $parsed = (new AcademicOfferingImportService())->parse($path);

        $this->assertSame(['The file has more than 2000 data rows.'], $parsed['errors']);
        $this->assertSame([], $parsed['rows']);
    }
}
