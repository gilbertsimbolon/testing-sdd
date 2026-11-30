<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

test('forgot password rejects an unknown email with the indonesian message', function () {
    $this->post('/lupa-password', ['email' => 'nobody@example.com'])
        ->assertSessionHasErrors(['email' => 'Email tidak terdaftar di sistem kami.']);
});

test('forgot password writes a hashed token and then fails because the mail view is missing (D1 reproduced)', function () {
    User::factory()->create(['email' => 'agent@example.com']);

    $this->post('/lupa-password', ['email' => 'agent@example.com'])->assertStatus(500);

    $row = DB::table('password_reset_tokens')->where('email', 'agent@example.com')->first();

    expect($row)->not->toBeNull()
        ->and(strlen($row->token))->toBeGreaterThan(60);
});

test('reset form is rendered for a token and email', function () {
    $this->get('/reset-password/abc123/agent@example.com')
        ->assertOk()
        ->assertSee('Password Baru');
});

test('a wrong or missing token fails with the indonesian message', function () {
    User::factory()->create(['email' => 'agent@example.com']);

    $payload = [
        'email' => 'agent@example.com',
        'token' => 'wrong-token',
        'password' => 'new-password-1',
        'password_confirmation' => 'new-password-1',
    ];

    $this->post('/reset-password', $payload)
        ->assertSessionHasErrors(['email' => 'Token reset password tidak valid atau sudah kadaluarsa.']);

    DB::table('password_reset_tokens')->insert([
        'email' => 'agent@example.com',
        'token' => Hash::make('right-token'),
        'created_at' => now(),
    ]);

    $this->post('/reset-password', $payload)
        ->assertSessionHasErrors(['email' => 'Token reset password tidak valid atau sudah kadaluarsa.']);
});

test('a valid token resets the password and is deleted after use', function () {
    $user = User::factory()->create(['email' => 'agent@example.com']);

    DB::table('password_reset_tokens')->insert([
        'email' => 'agent@example.com',
        'token' => Hash::make('right-token'),
        'created_at' => now(),
    ]);

    $this->post('/reset-password', [
        'email' => 'agent@example.com',
        'token' => 'right-token',
        'password' => 'new-password-1',
        'password_confirmation' => 'new-password-1',
    ])->assertRedirect(route('login.index'))
        ->assertSessionHas('success', 'Password Anda berhasil diperbarui.');

    expect(Hash::check('new-password-1', $user->fresh()->password))->toBeTrue()
        ->and(DB::table('password_reset_tokens')->where('email', 'agent@example.com')->exists())->toBeFalse();
});

test('a token older than 60 minutes is rejected (D10 fixed)', function () {
    $user = User::factory()->create(['email' => 'agent@example.com']);
    $oldPassword = $user->password;

    DB::table('password_reset_tokens')->insert([
        'email' => 'agent@example.com',
        'token' => Hash::make('right-token'),
        'created_at' => now()->subMinutes(61),
    ]);

    $this->post('/reset-password', [
        'email' => 'agent@example.com',
        'token' => 'right-token',
        'password' => 'new-password-1',
        'password_confirmation' => 'new-password-1',
    ])->assertSessionHasErrors(['email' => 'Token reset password tidak valid atau sudah kadaluarsa.']);

    expect($user->fresh()->password)->toBe($oldPassword);
});
