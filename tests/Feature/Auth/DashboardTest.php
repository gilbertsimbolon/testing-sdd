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

test('an authenticated user opening the root is sent to the dashboard route', function () {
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

test('the seeded accounts log in with the password "password"', function (string $email, string $route) {
    $this->seed(UserSeeder::class);

    $this->post('/login', ['email' => $email, 'password' => 'password'])
        ->assertRedirect(route($route));

    $this->assertAuthenticated();
})->with([
    ['administrator@katalis.app', 'dashboard'],
    ['agent@katalis.app', 'inbox.index'],
]);

test('only the two seeded accounts exist', function () {
    $this->seed(UserSeeder::class);

    expect(User::orderBy('email')->pluck('email')->all())
        ->toBe(['administrator@katalis.app', 'agent@katalis.app']);
});

test('every landing page has a logout form that posts to the logout route', function (string $role) {
    $user = User::factory()->create()->assignRole($role);

    $this->actingAs($user)
        ->get(route($user->homeRoute()))
        ->assertOk()
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee('Logout');
})->with(['developer', 'agent']);

test('logging out returns to the login page for both seeded roles', function (string $email) {
    $this->seed(UserSeeder::class);

    $this->post('/login', ['email' => $email, 'password' => 'password']);
    $this->assertAuthenticated();

    $this->post('/logout')->assertRedirect(route('login.index'));
    $this->assertGuest();

    $this->get('/dashboard')->assertRedirect(route('login.index'));
})->with(['administrator@katalis.app', 'agent@katalis.app']);

test('the login card header is taken from APP_NAME', function () {
    config(['app.name' => 'Nama Aplikasi Uji']);

    $this->get('/login')
        ->assertOk()
        ->assertSee('Nama Aplikasi Uji')
        ->assertSee('<title>Masuk - Nama Aplikasi Uji</title>', false);
});

test('the wide logo is on the login page and the round profile logo is on the panel', function () {
    $this->get('/login')->assertSee('img/logo.png');

    $this->actingAs(User::factory()->create()->assignRole('agent'))
        ->get(route('inbox.index'))
        ->assertSee('img/logo-profil.jpg');
});
