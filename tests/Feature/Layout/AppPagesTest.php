<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->developer = User::factory()->create(['name' => 'Dewi Admin'])->assignRole('developer');
});

test('the users page lists users with role labels inside a responsive table', function () {
    $agent = User::factory()->create(['name' => 'Rina Agent', 'email' => 'rina@example.com'])->assignRole('agent');

    $response = $this->actingAs($this->developer)->get(route('users.index'));

    $response->assertOk()
        ->assertSee('table-responsive', false)
        ->assertSee('Rina Agent')
        ->assertSee('rina@example.com')
        ->assertSee('Tambah Pengguna')
        ->assertSee('bg-label-secondary', false)
        ->assertSee('bg-label-primary', false);

    expect($response->getContent())->toContain(route('users.destroy', $agent));
});

test('the users page does not offer to delete the logged in user', function () {
    $response = $this->actingAs($this->developer)->get(route('users.index'));

    expect($response->getContent())->not->toContain('action="'.route('users.destroy', $this->developer).'"');
});

test('the delete form asks for confirmation', function () {
    User::factory()->create()->assignRole('agent');

    $this->actingAs($this->developer)
        ->get(route('users.index'))
        ->assertSee('data-confirm=', false);
});

test('the create user form renders every field with the two roles', function () {
    $this->actingAs($this->developer)
        ->get(route('users.create'))
        ->assertOk()
        ->assertSee('action="'.route('users.store').'"', false)
        ->assertSee('name="name"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false)
        ->assertSee('<option value="developer"', false)
        ->assertSee('<option value="agent" selected', false);
});

test('the edit user form is filled with the user and keeps the password optional', function () {
    $agent = User::factory()->create(['name' => 'Rina Agent', 'email' => 'rina@example.com'])->assignRole('agent');

    $this->actingAs($this->developer)
        ->get(route('users.edit', $agent))
        ->assertOk()
        ->assertSee('action="'.route('users.update', $agent).'"', false)
        ->assertSee('value="Rina Agent"', false)
        ->assertSee('value="rina@example.com"', false)
        ->assertSee('Kosongkan bila tidak ingin mengubah password.')
        ->assertSee('<option value="agent" selected', false);
});

test('the user pages are forbidden for an agent', function () {
    $agent = User::factory()->create()->assignRole('agent');

    $this->actingAs($agent)->get(route('users.create'))->assertForbidden();
    $this->actingAs($agent)->get(route('users.edit', $this->developer))->assertForbidden();
});

test('the profile page shows the profile and password forms for every role', function (string $role) {
    $user = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@example.com'])->assignRole($role);

    $this->actingAs($user)
        ->get(route('profil.index'))
        ->assertOk()
        ->assertSee('action="'.route('profil.update').'"', false)
        ->assertSee('action="'.route('profil.password').'"', false)
        ->assertSee('value="Budi Santoso"', false)
        ->assertSee('value="budi@example.com"', false)
        ->assertSee('name="current_password"', false)
        ->assertSee('name="password_confirmation"', false);
})->with(['developer', 'agent']);

test('the profile page needs a login', function () {
    $this->get(route('profil.index'))->assertRedirect(route('login.index'));
});

test('error pages are in indonesian and carry the viewport meta', function (string $uri, int $status, string $message) {
    $this->get($uri)
        ->assertStatus($status)
        ->assertSee($message)
        ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1">', false);
})->with([
    'not found' => ['/halaman-yang-tidak-ada', 404, 'Halaman tidak ditemukan'],
]);

test('the forbidden page does not leak the exception message', function () {
    $agent = User::factory()->create()->assignRole('agent');

    $this->actingAs($agent)
        ->get(route('users.index'))
        ->assertForbidden()
        ->assertSee('Akses ditolak')
        ->assertSee('Anda tidak memiliki izin untuk membuka halaman ini.');
});
