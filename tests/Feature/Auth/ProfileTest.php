<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('profile name and email can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/profil/update', ['name' => 'Nama Baru', 'email' => 'baru@example.com'])
        ->assertSessionHas('success', 'Profil berhasil diperbarui.');

    expect($user->fresh())->name->toBe('Nama Baru')->email->toBe('baru@example.com');
});

test('profile email must be unique except for the user themself', function () {
    $other = User::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/profil/update', ['email' => $other->email])
        ->assertSessionHasErrors('email');

    $this->actingAs($user)
        ->post('/profil/update', ['email' => $user->email])
        ->assertSessionHasNoErrors();
});

test('password change requires the correct current password', function () {
    $user = User::factory()->create(['password' => 'old-password']);

    $this->actingAs($user)
        ->post('/profil/password', ['current_password' => 'nope', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
        ->assertSessionHasErrors(['current_password' => 'Password lama tidak sesuai.']);
});

test('new password must differ from the old one', function () {
    $user = User::factory()->create(['password' => 'old-password']);

    $this->actingAs($user)
        ->post('/profil/password', ['current_password' => 'old-password', 'password' => 'old-password', 'password_confirmation' => 'old-password'])
        ->assertSessionHasErrors(['password' => 'Password baru tidak boleh sama dengan password lama.']);
});

test('password is changed with valid input', function () {
    $user = User::factory()->create(['password' => 'old-password']);

    $this->actingAs($user)
        ->post('/profil/password', ['current_password' => 'old-password', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
        ->assertSessionHas('success', 'Password berhasil diubah.');

    expect(Hash::check('new-password-1', $user->fresh()->password))->toBeTrue();
});
