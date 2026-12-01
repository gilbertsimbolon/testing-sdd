<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('each role has its landing route', function () {
    expect(User::factory()->create()->assignRole('developer')->homeRoute())->toBe('dashboard')
        ->and(User::factory()->create()->assignRole('agent')->homeRoute())->toBe('inbox.index')
        ->and(User::factory()->create()->homeRoute())->toBe('dashboard');
});

test('an agent who logs in goes straight to conversations', function () {
    User::factory()->create(['email' => 'agen@example.com', 'password' => 'secret-pass'])->assignRole('agent');

    $this->post('/login', ['email' => 'agen@example.com', 'password' => 'secret-pass'])
        ->assertRedirect(route('inbox.index'));
});

test('an administrator who logs in goes to the dashboard', function () {
    User::factory()->create(['email' => 'admin@example.com', 'password' => 'secret-pass'])->assignRole('developer');

    $this->post('/login', ['email' => 'admin@example.com', 'password' => 'secret-pass'])
        ->assertRedirect(route('dashboard'));
});

test('the seeded accounts land on their own page', function (string $email, string $route) {
    $this->seed(UserSeeder::class);

    $this->post('/login', ['email' => $email, 'password' => 'password'])->assertRedirect(route($route));
})->with([
    ['administrator@katalis.app', 'dashboard'],
    ['agent@katalis.app', 'inbox.index'],
]);

test('the dashboard is hidden from agents and sends them to conversations', function () {
    $this->actingAs(User::factory()->create()->assignRole('agent'))
        ->get(route('dashboard'))
        ->assertRedirect(route('inbox.index'));
});

test('the dashboard stays open for administrators', function () {
    $this->actingAs(User::factory()->create()->assignRole('developer'))
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Anda berhasil login sebagai Admin');
});

test('an agent opening the site root ends on conversations', function () {
    $this->actingAs(User::factory()->create()->assignRole('agent'));

    $this->followingRedirects()->get('/')->assertOk()->assertSee('id="conversationListPanel"', false);
});

test('an authenticated agent visiting the login page is sent to conversations', function () {
    $this->actingAs(User::factory()->create()->assignRole('agent'))
        ->get('/login')
        ->assertRedirect(route('inbox.index'));
});

test('an authenticated administrator visiting the login page is sent to the dashboard', function () {
    $this->actingAs(User::factory()->create()->assignRole('developer'))
        ->get('/login')
        ->assertRedirect(route('dashboard'));
});
