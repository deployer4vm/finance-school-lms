<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Resources\Testing;

use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use PHPUnit\Framework\Assert;
use VmEngine\Synapse\Contracts\ResourceAuthorizer;
use VmEngine\Synapse\Livewire\ResourceForm;
use VmEngine\Synapse\Livewire\ResourceList;
use VmEngine\Synapse\Resources\Resource;
use VmEngine\Synapse\Resources\ResourceRegistry;

/**
 * Test helper for a module's own suite: one call proves a Resource's permission gate, create,
 * list, forged-token rejection and delete paths.
 *
 *     uses(TestsResource::class);
 *     it('behaves', fn () => $this->assertResourceBehaves(PostResource::class, [
 *         'create' => ['title' => 'Hello'], 'label' => 'Hello',
 *     ]));
 *
 * @phpstan-ignore trait.unused
 */
trait TestsResource
{
    /** Bind an authorizer that allows (or denies) every action of every resource. */
    protected function authorizeAllResourceActions(bool $allow = true): void
    {
        app()->instance(ResourceAuthorizer::class, new class($allow) implements ResourceAuthorizer
        {
            public function __construct(private readonly bool $allow) {}

            public function allows(Resource $resource, string $action, ?Model $record = null): bool
            {
                return $this->allow;
            }
        });
    }

    /**
     * @param  class-string<Resource>  $resourceClass
     * @param  array{create: array<string, mixed>, label: string}  $example  valid form data, and text the list must show for it
     */
    protected function assertResourceBehaves(string $resourceClass, array $example): void
    {
        $registry = app(ResourceRegistry::class);

        if (! $registry->has($resourceClass::key())) {
            $registry->register($resourceClass);
        }

        $key = $resourceClass::key();
        $model = $resourceClass::model();

        $this->authorizeAllResourceActions(false);
        Livewire::test(ResourceList::class, ['resource' => $key])->assertForbidden();
        Livewire::test(ResourceForm::class, ['resource' => $key])->assertForbidden();

        $this->authorizeAllResourceActions();

        $form = Livewire::test(ResourceForm::class, ['resource' => $key]);

        foreach ($example['create'] as $field => $value) {
            $form->set('data.'.$field, $value);
        }

        $form->call('save')->assertHasNoErrors();

        $record = $model::query()->latest((new $model)->getKeyName())->firstOrFail();

        Livewire::test(ResourceList::class, ['resource' => $key])
            ->assertSee($example['label'])
            ->call('delete', 'forged-token')
            ->assertDispatched('notify', variant: 'danger')
            ->call('delete', $record->getAttribute('delete_token'))
            ->assertDispatched('notify', variant: 'success');

        Assert::assertNull($model::query()->find($record->getKey()), 'The record should be deleted.');
    }
}
