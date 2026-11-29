<?php

namespace App\Modules\AcademicCore\Services;

class AcademicOfferingImportService
{
    public const REQUIRED_COLUMNS = ['course_code', 'course_name', 'class_name'];

    public const MAX_ROWS = 2000;

    /**
     * Read a CSV into normalised rows. A non-empty "errors" list is a file-level failure.
     *
     * @return array{rows: list<array{line: int, course_code: string, course_name: string, class_name: string, coordinator: string}>, errors: list<string>}
     */
    public function parse(string $path): array
    {
        $contents = @file_get_contents($path);

        if ($contents === false) {
            return ['rows' => [], 'errors' => ['The file could not be read.']];
        }

        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        $firstLine = strtok($contents, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $contents);
        rewind($stream);

        try {
            $header = fgetcsv($stream, null, $delimiter, '"', '');

            if ($header === false || $header === [null]) {
                return ['rows' => [], 'errors' => ['The file is empty.']];
            }

            $columns = array_map(fn ($name): string => strtolower(trim((string) $name)), $header);
            $missing = array_values(array_diff(self::REQUIRED_COLUMNS, $columns));

            if ($missing !== []) {
                return ['rows' => [], 'errors' => ['Missing required column(s): '.implode(', ', $missing).'.']];
            }

            $index = array_flip($columns);
            $rows = [];
            $line = 1;

            while (($record = fgetcsv($stream, null, $delimiter, '"', '')) !== false) {
                $line++;

                if ($record === [null] || trim(implode('', array_map('strval', $record))) === '') {
                    continue;
                }

                if (count($rows) >= self::MAX_ROWS) {
                    return ['rows' => [], 'errors' => ['The file has more than '.self::MAX_ROWS.' data rows.']];
                }

                $value = fn (string $column): string => isset($index[$column])
                    ? trim((string) ($record[$index[$column]] ?? ''))
                    : '';

                $rows[] = [
                    'line' => $line,
                    'course_code' => strtoupper($value('course_code')),
                    'course_name' => preg_replace('/\s+/', ' ', $value('course_name')) ?? '',
                    'class_name' => strtoupper(preg_replace('/\s+/', '', $value('class_name')) ?? ''),
                    'coordinator' => $value('coordinator'),
                ];
            }

            return ['rows' => $rows, 'errors' => []];
        } finally {
            fclose($stream);
        }
    }
}
