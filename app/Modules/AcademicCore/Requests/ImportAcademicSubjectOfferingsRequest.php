<?php

namespace App\Modules\AcademicCore\Requests;

use App\Modules\AcademicCore\Models\AcademicSemester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportAcademicSubjectOfferingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-academic-core') ?? false;
    }

    public function rules(): array
    {
        return [
            'academic_semester_id' => ['required', 'integer', Rule::exists('academic_semesters', 'id')->whereNull('deleted_at')],
            'programme_id' => ['required', 'integer', Rule::exists('programmes', 'id')],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:1024'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $semester = AcademicSemester::query()->find($this->integer('academic_semester_id'));

            if ($semester?->isArchived()) {
                $validator->errors()->add('academic_semester_id', 'Archived semesters cannot receive imports.');
            }
        });
    }
}
