<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Http\Request;

final class AssessmentQuestionInput
{
    public static function validate(Request $request, array $extra = [], bool $withExplanation = false): array
    {
        $rules = [
            'prompt' => ['required', 'string', 'max:5000'],
            'choices' => ['required', 'array', 'size:4'],
            'choices.*' => ['required', 'string', 'max:1000', 'distinct:strict'],
            'correct_index' => ['required', 'integer', 'min:0', 'max:3'],
        ];
        if ($withExplanation) {
            $rules['explanation'] = ['nullable', 'string', 'max:2000'];
        }

        $data = $request->validate($rules + $extra);
        abort_unless(array_is_list($data['choices']), 422);

        return $data;
    }
}
