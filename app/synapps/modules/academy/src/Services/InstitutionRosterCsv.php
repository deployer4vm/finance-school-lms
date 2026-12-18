<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\InstitutionInvitation;

class InstitutionRosterCsv
{
    public const MAX_ROWS = 200;

    /** @return list<array{row: int, email: string, cohort: ?string, errors: list<string>}> */
    public function parse(UploadedFile $file): array
    {
        $content = $file->get();
        if (! is_string($content) || ! mb_check_encoding($content, 'UTF-8') || str_contains($content, "\0")) {
            throw ValidationException::withMessages(['roster_file' => 'Upload a UTF-8 CSV file.']);
        }
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, $content);
        rewind($stream);
        try {
            $header = fgets($stream);
            [$separator, $columns] = $this->format($header === false ? '' : trim($header));

            return $this->rows($stream, $separator, $columns);
        } finally {
            fclose($stream);
        }
    }

    /** @return array{string, int} */
    private function format(string $line): array
    {
        foreach ([',', ';'] as $separator) {
            $header = array_map(fn (?string $value) => strtolower(trim($value ?? '')), str_getcsv($line, $separator, escape: ''));
            if (in_array($header, [['email'], ['email', 'cohort']], true)) {
                return [$separator, count($header)];
            }
        }

        throw ValidationException::withMessages(['roster_file' => 'Use the template header email,cohort.']);
    }

    /**
     * @param  resource  $stream
     * @return list<array{row: int, email: string, cohort: ?string, errors: list<string>}>
     */
    private function rows($stream, string $separator, int $columns): array
    {
        $rows = [];
        $rowNumber = 1;
        $counts = [];
        while (($record = fgetcsv($stream, separator: $separator, escape: '')) !== false) {
            $rowNumber++;
            $values = array_map(fn (?string $value) => trim($value ?? ''), $record);
            if (count($values) === 1 && $values[0] === '') {
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) {
                throw ValidationException::withMessages(['roster_file' => 'Import at most '.self::MAX_ROWS.' participants at a time.']);
            }

            $email = InstitutionInvitation::normalizeEmail($values[0]);
            $cohort = $values[1] ?? '';
            $errors = [];
            if (count($values) !== $columns) {
                $errors[] = 'Unexpected number of columns';
            }
            if (strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Invalid email';
            } else {
                $counts[$email] = ($counts[$email] ?? 0) + 1;
            }
            if (mb_strlen($cohort) > 120 || preg_match('/[\x00-\x1f\x7f]/u', $cohort)) {
                $errors[] = 'Invalid cohort';
            }
            $rows[] = ['row' => $rowNumber, 'email' => mb_substr($email, 0, 255), 'cohort' => $cohort === '' ? null : mb_substr($cohort, 0, 120), 'errors' => $errors];
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['roster_file' => 'Add at least one participant to the CSV.']);
        }

        foreach ($rows as &$row) {
            if (($counts[$row['email']] ?? 0) > 1) {
                $row['errors'][] = 'Duplicate email in file';
            }
        }

        return $rows;
    }
}
