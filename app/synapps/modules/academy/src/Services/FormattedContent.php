<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Database\Eloquent\Model;
use VmEngine\Synapse\Rte\RichText;

final class FormattedContent
{
    /** @param array<string, mixed> $data */
    public static function html(array $data, string $field, ?Model $current = null): ?string
    {
        $column = $field.'_html';
        if (array_key_exists($column, $data)) {
            return RichText::clean($data[$column]);
        }

        return $current && $current->getAttribute($field) === ($data[$field] ?? null)
            ? $current->getAttribute($column)
            : null;
    }
}
