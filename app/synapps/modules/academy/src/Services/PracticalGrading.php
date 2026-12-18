<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\PracticalAssignment;

class PracticalGrading
{
    public const MAX_CRITERIA = 6;

    public function rubric(array $rows): ?array
    {
        $criteria = [];
        $labels = [];
        foreach ($rows as $index => $row) {
            $label = $row['label'] ?? null;
            $max = $row['max_points'] ?? null;
            if ($label === null && $max === null) {
                continue;
            }
            if ($label === null || $max === null) {
                throw ValidationException::withMessages(["rubric.$index" => 'Enter both a criterion and its maximum points.']);
            }

            $key = Str::lower($label);
            if (isset($labels[$key])) {
                throw ValidationException::withMessages(["rubric.$index.label" => 'Use a different name for each criterion.']);
            }
            $labels[$key] = true;
            $criteria[] = ['label' => $label, 'max_points' => (int) $max];
        }

        return $criteria === [] ? null : $criteria;
    }

    public function grade(PracticalAssignment $assignment, array $review): array
    {
        $score = isset($review['score']) ? (int) $review['score'] : null;
        $details = null;
        $approved = $review['outcome'] === 'approved';
        $scores = array_filter($review['rubric_scores'] ?? [], fn ($entry) => $entry !== null);
        $criteria = $assignment->rubric ?? [];

        if ($criteria === [] && $scores !== []) {
            throw ValidationException::withMessages(['rubric_scores' => 'This assignment uses a single score.']);
        }
        if ($criteria !== [] && $score !== null) {
            throw ValidationException::withMessages(['score' => 'Enter points for each rubric criterion.']);
        }
        if ($criteria !== [] && ($approved || $scores !== [])) {
            [$score, $details] = $this->scoreRubric($criteria, $scores);
        }
        if ($approved && $assignment->minimum_score !== null && ($score === null || $score < $assignment->minimum_score)) {
            throw ValidationException::withMessages([
                'score' => 'Approval requires a score of at least '.$assignment->minimum_score.' out of 100.',
            ]);
        }

        return ['score' => $score, 'grading_details' => $details];
    }

    private function scoreRubric(array $criteria, array $scores): array
    {
        if (count($criteria) !== count($scores) || array_diff_key($criteria, $scores) !== []) {
            throw ValidationException::withMessages(['rubric_scores' => 'Enter points for every criterion.']);
        }

        $details = [];
        $earned = 0;
        $available = 0;
        foreach ($criteria as $index => $criterion) {
            $points = (int) $scores[$index];
            if ($points > $criterion['max_points']) {
                throw ValidationException::withMessages([
                    "rubric_scores.$index" => 'Points for '.$criterion['label'].' must be between 0 and '.$criterion['max_points'].'.',
                ]);
            }
            $earned += $points;
            $available += $criterion['max_points'];
            $details[] = $criterion + ['earned_points' => $points];
        }

        return [intdiv($earned * 100, $available), $details];
    }
}
