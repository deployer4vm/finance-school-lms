<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Traits\HasCreator;
use VmEngine\SynAuth\Traits\HasUpdater;

uses(RefreshDatabase::class);

beforeEach(function () {
    Schema::create('audited_things', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->unsignedBigInteger('updated_by')->nullable();
        $table->timestamps();
    });
});

function makeAuditedThing(User $user): Model
{
    $thing = new class extends Model
    {
        use HasCreator;
        use HasUpdater;

        protected $table = 'audited_things';

        protected $guarded = [];
    };

    return $thing->newQuery()->create(['created_by' => $user->id, 'updated_by' => $user->id]);
}

it('keeps creator and updater attribution after the user is soft deleted', function () {
    $user = User::factory()->create(['name' => 'Former Staff']);
    $thing = makeAuditedThing($user);

    $user->delete();

    $fresh = $thing->fresh();
    expect($fresh->creator?->name)->toBe('Former Staff')
        ->and($fresh->updater?->name)->toBe('Former Staff')
        ->and($thing->newQuery()->with('creator', 'updater')->first()->creator?->id)->toBe($user->id);
});
