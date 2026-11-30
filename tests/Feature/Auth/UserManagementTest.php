<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->developer = User::factory()->create()->assignRole('developer');
});

test('agents cannot manage users', function () {
    $agent = User::factory()->create()->assignRole('agent');

    $this->actingAs($agent)->post('/users', [])->assertForbidden();
    $this->actingAs($agent)->delete('/users/'.$this->developer->id)->assertForbidden();
});

test('a developer creates a user with a role', function () {
    $this->actingAs($this->developer)
        ->post('/users', [
            'name' => 'Agen Baru',
            'email' => 'agen.baru@example.com',
            'password' => 'Password-123!',
            'role' => 'agent',
        ])
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success', 'Pengguna berhasil dibuat.');

    $user = User::where('email', 'agen.baru@example.com')->first();

    expect($user->hasRole('agent'))->toBeTrue()
        ->and($user->is_admin)->toBeFalse();
});

test('a developer role sets the legacy is_admin flag', function () {
    $this->actingAs($this->developer)->post('/users', [
        'name' => 'Dev Baru',
        'email' => 'dev.baru@example.com',
        'password' => 'Password-123!',
        'role' => 'developer',
    ]);

    expect(User::where('email', 'dev.baru@example.com')->first()->is_admin)->toBeTrue();
});

test('email must be unique and role must be valid', function () {
    $this->actingAs($this->developer)
        ->post('/users', [
            'name' => 'Duplikat',
            'email' => $this->developer->email,
            'password' => 'Password-123!',
            'role' => 'superuser',
        ])
        ->assertSessionHasErrors(['email', 'role']);
});

test('a developer updates a user and keeps the password when it is left blank', function () {
    $user = User::factory()->create(['password' => 'Original-Pass-1'])->assignRole('agent');
    $oldHash = $user->password;

    $this->actingAs($this->developer)
        ->put('/users/'.$user->id, [
            'name' => 'Nama Diubah',
            'email' => $user->email,
            'password' => '',
            'role' => 'developer',
        ])
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success', 'Pengguna berhasil diperbarui.');

    $user->refresh();

    expect($user->name)->toBe('Nama Diubah')
        ->and($user->password)->toBe($oldHash)
        ->and($user->hasRole('developer'))->toBeTrue()
        ->and($user->hasRole('agent'))->toBeFalse()
        ->and($user->is_admin)->toBeTrue();
});

test('a developer cannot delete their own account', function () {
    $this->actingAs($this->developer)
        ->delete('/users/'.$this->developer->id)
        ->assertForbidden();

    expect(User::find($this->developer->id))->not->toBeNull();
});

test('a developer deletes another user', function () {
    $other = User::factory()->create()->assignRole('agent');

    $this->actingAs($this->developer)
        ->delete('/users/'.$other->id)
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success', 'Pengguna berhasil dihapus.');

    expect(User::find($other->id))->toBeNull();
});
