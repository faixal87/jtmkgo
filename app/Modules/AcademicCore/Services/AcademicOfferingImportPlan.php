<?php

namespace App\Modules\AcademicCore\Services;

final class AcademicOfferingImportPlan
{
    /**
     * @param  array<string, array{course_code: string, course_name: string, credit_hour: ?int}>  $newSubjects
     * @param  array<string, array{class_name: string, current_semester: ?string}>  $newClassGroups
     * @param  array<string, array{course_code: string, course_name: string, offering_id: ?int, class_names: list<string>, offered_semester: ?string, coordinator: ?array{id: int, name: string}}>  $offerings
     * @param  list<string>  $warnings
     * @param  list<string>  $errors
     */
    public function __construct(
        public readonly int $semesterId,
        public readonly int $programmeId,
        public readonly array $newSubjects,
        public readonly array $newClassGroups,
        public readonly array $offerings,
        public readonly int $unchangedOfferings,
        public readonly array $warnings,
        public readonly array $errors,
    ) {}

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function offeringsToCreate(): array
    {
        return array_filter($this->offerings, fn (array $offering): bool => $offering['offering_id'] === null);
    }

    public function offeringsToUpdate(): array
    {
        return array_filter($this->offerings, fn (array $offering): bool => $offering['offering_id'] !== null);
    }

    /**
     * @return array{new_subjects: int, new_class_groups: int, offerings_to_create: int, offerings_to_update: int, unchanged_offerings: int, class_links: int, warnings: int, errors: int}
     */
    public function summary(): array
    {
        return [
            'new_subjects' => count($this->newSubjects),
            'new_class_groups' => count($this->newClassGroups),
            'offerings_to_create' => count($this->offeringsToCreate()),
            'offerings_to_update' => count($this->offeringsToUpdate()),
            'unchanged_offerings' => $this->unchangedOfferings,
            'class_links' => array_sum(array_map(fn (array $offering): int => count($offering['class_names']), $this->offerings)),
            'warnings' => count($this->warnings),
            'errors' => count($this->errors),
        ];
    }
}
