<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\ConditionEvaluator;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->evaluator = app(ConditionEvaluator::class);
    $this->user = User::factory()->create();
});

it('eq operator compares subject field to a literal value', function () {
    $condition = ['field' => 'status', 'operator' => 'eq', 'value' => 'draft'];

    expect($this->evaluator->evaluate($condition, ['status' => 'draft'], $this->user))->toBeTrue()
        ->and($this->evaluator->evaluate($condition, ['status' => 'published'], $this->user))->toBeFalse();
});

it('neq operator', function () {
    $condition = ['field' => 'status', 'operator' => 'neq', 'value' => 'draft'];

    expect($this->evaluator->evaluate($condition, ['status' => 'published'], $this->user))->toBeTrue()
        ->and($this->evaluator->evaluate($condition, ['status' => 'draft'], $this->user))->toBeFalse();
});

it('gt and lt operators', function () {
    expect($this->evaluator->evaluate(['field' => 'amount', 'operator' => 'gt', 'value' => 100], ['amount' => 150], $this->user))->toBeTrue()
        ->and($this->evaluator->evaluate(['field' => 'amount', 'operator' => 'gt', 'value' => 100], ['amount' => 50], $this->user))->toBeFalse()
        ->and($this->evaluator->evaluate(['field' => 'amount', 'operator' => 'lt', 'value' => 100], ['amount' => 50], $this->user))->toBeTrue();
});

it('in operator checks the subject field against a literal list', function () {
    $condition = ['field' => 'status', 'operator' => 'in', 'value' => ['draft', 'review']];

    expect($this->evaluator->evaluate($condition, ['status' => 'review'], $this->user))->toBeTrue()
        ->and($this->evaluator->evaluate($condition, ['status' => 'published'], $this->user))->toBeFalse();
});

it('contains operator checks a subject array field for a value', function () {
    $condition = ['field' => 'tags', 'operator' => 'contains', 'value' => 'featured'];

    expect($this->evaluator->evaluate($condition, ['tags' => ['featured', 'news']], $this->user))->toBeTrue()
        ->and($this->evaluator->evaluate($condition, ['tags' => ['news']], $this->user))->toBeFalse();
});

it('an unknown operator fails closed', function () {
    $condition = ['field' => 'status', 'operator' => 'nonsense', 'value' => 'draft'];

    expect($this->evaluator->evaluate($condition, ['status' => 'draft'], $this->user))->toBeFalse();
});

it('resolves a $user. placeholder against the acting user', function () {
    $condition = ['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id'];

    expect($this->evaluator->evaluate($condition, ['author_id' => $this->user->id], $this->user))->toBeTrue()
        ->and($this->evaluator->evaluate($condition, ['author_id' => $this->user->id + 1], $this->user))->toBeFalse();
});

it('evaluates an explicit "and" group requiring every child to pass', function () {
    $condition = ['and' => [
        ['field' => 'status', 'operator' => 'eq', 'value' => 'draft'],
        ['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id'],
    ]];

    expect($this->evaluator->evaluate($condition, ['status' => 'draft', 'author_id' => $this->user->id], $this->user))->toBeTrue()
        ->and($this->evaluator->evaluate($condition, ['status' => 'published', 'author_id' => $this->user->id], $this->user))->toBeFalse();
});

it('evaluates an "or" group requiring any child to pass', function () {
    $condition = ['or' => [
        ['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id'],
        ['field' => 'status', 'operator' => 'eq', 'value' => 'draft'],
    ]];

    expect($this->evaluator->evaluate($condition, ['author_id' => $this->user->id + 1, 'status' => 'draft'], $this->user))->toBeTrue()
        ->and($this->evaluator->evaluate($condition, ['author_id' => $this->user->id + 1, 'status' => 'published'], $this->user))->toBeFalse();
});

it('treats a bare array of leaves as an implicit "and"', function () {
    $condition = [
        ['field' => 'status', 'operator' => 'eq', 'value' => 'draft'],
        ['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id'],
    ];

    expect($this->evaluator->evaluate($condition, ['status' => 'draft', 'author_id' => $this->user->id], $this->user))->toBeTrue()
        ->and($this->evaluator->evaluate($condition, ['status' => 'published', 'author_id' => $this->user->id], $this->user))->toBeFalse();
});

it('supports nested groups', function () {
    $condition = ['and' => [
        ['field' => 'status', 'operator' => 'eq', 'value' => 'draft'],
        ['or' => [
            ['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id'],
            ['field' => 'is_public', 'operator' => 'eq', 'value' => true],
        ]],
    ]];

    expect($this->evaluator->evaluate($condition, ['status' => 'draft', 'author_id' => 999, 'is_public' => true], $this->user))->toBeTrue()
        ->and($this->evaluator->evaluate($condition, ['status' => 'draft', 'author_id' => 999, 'is_public' => false], $this->user))->toBeFalse();
});
