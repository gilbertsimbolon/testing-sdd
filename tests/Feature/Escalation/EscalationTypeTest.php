<?php

use App\Models\Escalation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function typeDeveloper(): User
{
    return User::factory()->create()->assignRole('developer');
}

test('a template is created with a unique key, its team, priority and AI instructions', function () {
    $developer = typeDeveloper();
    $payload = ['name' => 'Refund Review', 'team' => 'billing', 'priority' => 'high', 'ai_instructions' => 'Fokus pada jumlah refund.'];

    $this->actingAs($developer)->post(route('escalations.types.store'), $payload)->assertRedirect(route('escalations.types.index'));
    $this->actingAs($developer)->post(route('escalations.types.store'), $payload)->assertRedirect();

    $types = Escalation::orderBy('id')->get();

    expect($types->pluck('key')->all())->toBe(['refund_review', 'refund_review_1'])
        ->and($types[0]->configuredTeam())->toBe('billing')
        ->and($types[0]->defaultPriority())->toBe('high')
        ->and($types[0]->aiInstructions())->toBe('Fokus pada jumlah refund.')
        ->and($types[0]->enabled)->toBeTrue();
});

test('a template needs a known team and priority', function () {
    $this->actingAs(typeDeveloper())->post(route('escalations.types.store'), ['name' => 'X', 'team' => 'ngawur', 'priority' => 'nope'])
        ->assertSessionHasErrors(['team', 'priority']);

    expect(Escalation::count())->toBe(0);
});

test('updating a template keeps the configuration keys the form does not own, and can disable it', function () {
    $type = Escalation::create(['name' => 'Lama', 'key' => 'lama', 'enabled' => true, 'configuration' => ['team' => 'support', 'priority' => 'normal', 'whatsapp_template' => 'tetap']]);

    $this->actingAs(typeDeveloper())->put(route('escalations.types.update', $type), [
        'name' => 'Baru', 'team' => 'technical', 'priority' => 'low', 'ai_instructions' => '',
    ])->assertRedirect();

    $type->refresh();

    expect($type->name)->toBe('Baru')
        ->and($type->key)->toBe('lama')
        ->and($type->enabled)->toBeFalse()
        ->and($type->configuredTeam())->toBe('technical')
        ->and($type->configuration['whatsapp_template'])->toBe('tetap');
});

test('a template can be deleted and the page lists the rest', function () {
    $type = Escalation::create(['name' => 'Hapus Aku', 'key' => 'hapus', 'enabled' => true, 'configuration' => ['team' => 'support']]);
    Escalation::create(['name' => 'Tetap Ada', 'key' => 'tetap', 'enabled' => true, 'configuration' => []]);
    $developer = typeDeveloper();

    $this->actingAs($developer)->get(route('escalations.types.index'))->assertOk()->assertSee('Hapus Aku')->assertSee('Tanpa tim');
    $this->actingAs($developer)->delete(route('escalations.types.destroy', $type))->assertRedirect();

    expect(Escalation::pluck('key')->all())->toBe(['tetap']);
});

test('templates are managed by users with the AI center permission only', function () {
    $agent = User::factory()->create()->assignRole('agent');

    $this->actingAs($agent)->get(route('escalations.types.index'))->assertForbidden();
    $this->actingAs($agent)->post(route('escalations.types.store'), ['name' => 'X', 'team' => 'billing', 'priority' => 'normal'])->assertForbidden();
});
