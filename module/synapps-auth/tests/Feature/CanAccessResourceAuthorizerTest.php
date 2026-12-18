<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\Synapse\Contracts\ResourceAuthorizer;
use VmEngine\Synapse\Resources\Field;
use VmEngine\Synapse\Resources\Resource;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Resources\CanAccessResourceAuthorizer;

uses(RefreshDatabase::class);

/** A throwaway resource whose acl() is the given base key (null = open). */
function blogPostResource(?string $acl): Resource
{
    $resource = new class extends Resource
    {
        public static ?string $aclKey = null;

        public static function model(): string
        {
            return User::class;
        }

        public static function module(): string
        {
            return 'blog';
        }

        public function fields(): array
        {
            return [Field::text('name')];
        }

        public function acl(): ?string
        {
            return self::$aclKey;
        }
    };

    $resource::$aclKey = $acl;

    return $resource;
}

it('is the bound resource authorizer', function () {
    expect(app(ResourceAuthorizer::class))->toBeInstanceOf(CanAccessResourceAuthorizer::class);
});

it('checks role permissions per action', function () {
    $role = Role::factory()->level(10)->create(['slug' => 'reader']);
    $user = User::factory()->create();
    $user->roles()->attach($role);
    RolePermission::factory()->forRole($role)->forModule('blog', 'posts')->withActions(['read'])->create();
    $this->actingAs($user->refresh());

    $authorizer = app(ResourceAuthorizer::class);
    $resource = blogPostResource('blog.posts');

    expect($authorizer->allows($resource, 'view'))->toBeTrue()
        ->and($authorizer->allows($resource, 'create'))->toBeFalse()
        ->and($authorizer->allows($resource, 'update'))->toBeFalse()
        ->and($authorizer->allows($resource, 'delete'))->toBeFalse();
});

it('denies guests and allows open resources', function () {
    $authorizer = app(ResourceAuthorizer::class);

    expect($authorizer->allows(blogPostResource('blog.posts'), 'view'))->toBeFalse()
        ->and($authorizer->allows(blogPostResource(null), 'delete'))->toBeTrue();
});
