<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear('agent@example.com|127.0.0.1');
});

test('guests are redirected to the login page', function () {
    $this->get('/dashboard')->assertRedirect(route('login.index'));
});

test('login form is shown to guests', function () {
    $this->get('/login')->assertOk()->assertSee('Lupa password?');
});

test('valid credentials log the user in and redirect to the dashboard', function () {
    User::factory()->create(['email' => 'agent@example.com', 'password' => 'secret-pass']);

    $this->post('/login', ['email' => 'agent@example.com', 'password' => 'secret-pass'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();
});

test('failed login shows the exact message and keeps the email input', function () {
    User::factory()->create(['email' => 'agent@example.com', 'password' => 'secret-pass']);

    $this->from('/login')
        ->post('/login', ['email' => 'agent@example.com', 'password' => 'wrong-pass'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email' => 'Email atau password yang Anda masukkan salah.'])
        ->assertSessionHasInput('email', 'agent@example.com');

    $this->assertGuest();
});

test('login is throttled after repeated failures', function () {
    User::factory()->create(['email' => 'agent@example.com', 'password' => 'secret-pass']);

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => 'agent@example.com', 'password' => 'wrong-pass']);
    }

    $this->post('/login', ['email' => 'agent@example.com', 'password' => 'secret-pass'])
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('Terlalu banyak percobaan login');
    $this->assertGuest();
});

test('logout invalidates the session and flashes a message', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect(route('login.index'))
        ->assertSessionHas('success', 'Anda berhasil Logout!');

    $this->assertGuest();
});

test('authenticated users are redirected away from the login page', function () {
    $this->actingAs(User::factory()->create())
        ->get('/login')
        ->assertRedirect(route('dashboard'));
});
