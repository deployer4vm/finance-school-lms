<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use VmEngine\SynAuth\Models\User;

class ConditionEvaluator
{
    /**
     * Evaluate a condition tree against a subject. A condition node is either
     * a leaf ({field, operator, value}), a group ({"and": [...]} / {"or": [...]}),
     * or a bare list of nodes (shorthand for an implicit "and").
     *
     * @param  array<array-key, mixed>  $condition
     */
    public function evaluate(array $condition, mixed $subject, User $user): bool
    {
        if (array_is_list($condition) && $condition !== []) {
            return $this->evaluateAnd($condition, $subject, $user);
        }

        if (isset($condition['and']) && is_array($condition['and'])) {
            return $this->evaluateAnd($condition['and'], $subject, $user);
        }

        if (isset($condition['or']) && is_array($condition['or'])) {
            return $this->evaluateOr($condition['or'], $subject, $user);
        }

        return $this->evaluateLeaf($condition, $subject, $user);
    }

    /**
     * @param  array<int, mixed>  $nodes
     */
    private function evaluateAnd(array $nodes, mixed $subject, User $user): bool
    {
        foreach ($nodes as $node) {
            if (! is_array($node) || ! $this->evaluate($node, $subject, $user)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, mixed>  $nodes
     */
    private function evaluateOr(array $nodes, mixed $subject, User $user): bool
    {
        foreach ($nodes as $node) {
            if (is_array($node) && $this->evaluate($node, $subject, $user)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<array-key, mixed>  $leaf
     */
    private function evaluateLeaf(array $leaf, mixed $subject, User $user): bool
    {
        $field = $leaf['field'] ?? null;
        $operator = $leaf['operator'] ?? null;

        if (! is_string($field) || ! is_string($operator)) {
            return false;
        }

        $actual = data_get($subject, $field);
        $expected = $this->resolveValue($leaf['value'] ?? null, $user);

        return match ($operator) {
            'eq' => $actual == $expected,
            'neq' => $actual != $expected,
            'gt' => $actual > $expected,
            'lt' => $actual < $expected,
            'in' => is_array($expected) && in_array($actual, $expected, false),
            'contains' => is_array($actual) && in_array($expected, $actual, false),
            default => false,
        };
    }

    private function resolveValue(mixed $value, User $user): mixed
    {
        if (is_string($value) && str_starts_with($value, '$user.')) {
            return data_get($user, substr($value, 6));
        }

        return $value;
    }
}
