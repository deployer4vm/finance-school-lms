<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Resources;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Turns a model's value for a Field into the plain text of a list cell (Blade escapes it). */
final class FieldDisplay
{
    public static function for(Field $field, Model $model): string
    {
        $value = $field->type === 'has_many' ? $model->getAttribute($field->name.'_count') : $model->{$field->name};

        return match ($field->type) {
            'select' => $field->options[(string) self::scalar($value)] ?? self::scalar($value),
            'toggle' => $value ? __('Yes') : __('No'),
            'date' => $value instanceof DateTimeInterface ? $value->format('Y-m-d') : self::scalar($value),
            'belongs_to' => $value instanceof Model ? self::scalar($value->getAttribute($field->labelColumn)) : '',
            'tags' => $value instanceof Collection ? $value->pluck($field->labelColumn)->implode(', ') : '',
            'has_many' => (string) (is_numeric($value) ? $value : 0),
            default => self::scalar($value),
        };
    }

    private static function scalar(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
