<?php

use App\Concerns\BelongsToTenant;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class TenantRecord extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    public $timestamps = false;
}

beforeEach(function () {
    Schema::create('tenant_records', function (Blueprint $table) {
        $table->id();
        $table->foreignId('tenant_id')->constrained('teams')->cascadeOnDelete();
        $table->string('name');
    });
});

test('teams expose tenant configuration fields', function () {
    $trialEndsAt = now()->addDays(14);

    $team = Team::factory()->create([
        'currency' => 'USD',
        'trial_ends_at' => $trialEndsAt,
    ]);

    expect($team->currency)->toBe('USD')
        ->and($team->trial_ends_at?->format('Y-m-d H:i:s'))
        ->toBe($trialEndsAt->format('Y-m-d H:i:s'));
});

test('tenant scoped records are isolated and tenant ids are enforced', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    app()->instance('currentTenant', $teamA);

    $record = TenantRecord::create([
        'tenant_id' => $teamB->id,
        'name' => 'Team A record',
    ]);

    expect($record->tenant_id)->toBe($teamA->id);

    app()->instance('currentTenant', $teamB);

    expect(TenantRecord::find($record->id))->toBeNull();

    app()->instance('currentTenant', $teamA);

    expect(TenantRecord::find($record->id)?->tenant_id)->toBe($teamA->id);
});

test('tenant scoped records require an explicitly resolved tenant', function () {
    app()->forgetInstance('currentTenant');

    expect(fn () => TenantRecord::query()->get())
        ->toThrow(RuntimeException::class, 'A current tenant must be bound');
});

test('a member cannot access another teams dashboard', function () {
    $user = User::factory()->create();
    $otherTeam = Team::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard', ['current_team' => $otherTeam->slug]))
        ->assertForbidden();
});

test('an unknown team dashboard returns not found', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard', ['current_team' => 'missing-team']))
        ->assertNotFound();
});
