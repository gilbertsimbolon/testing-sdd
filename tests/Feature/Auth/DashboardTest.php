<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('opening the site as a guest shows the login page', function () {
    $this->get('/')->assertRedirect('/dashboard');

    $this->get('/dashboard')->assertRedirect(route('login.index'));

    $this->followingRedirects()->get('/')->assertOk()->assertSee('Masuk');
});

test('an authenticated user opening the root is sent to the dashboard', function () {
    $this->actingAs(User::factory()->create()->assignRole('agent'))
        ->get('/')
        ->assertRedirect('/dashboard');
});

test('an admin sees the admin login message', function () {
    $this->actingAs(User::factory()->create()->assignRole('developer'))
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Anda berhasil login sebagai Admin');
});

test('an agent sees the agent login message', function () {
    $this->actingAs(User::factory()->create()->assignRole('agent'))
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Anda berhasil login sebagai Agent');
});

test('the seeded accounts log in with the password "password"', function (string $email, string $message) {
    $this->seed(UserSeeder::class);

    $this->post('/login', ['email' => $email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->get('/dashboard')->assertSee($message);
})->with([
    ['administrator@katalis.app', 'Anda berhasil login sebagai Admin'],
    ['agent@katalis.app', 'Anda berhasil login sebagai Agent'],
]);

test('only the two seeded accounts exist', function () {
    $this->seed(UserSeeder::class);

    expect(User::orderBy('email')->pluck('email')->all())
        ->toBe(['administrator@katalis.app', 'agent@katalis.app']);
});
