<?php

use App\Models\GmailAccount;
use App\Models\GmailSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('ai api keys are not stored in the database', function () {
    expect(Schema::hasColumn('ai_models', 'api_key'))->toBeFalse()
        ->and(Schema::hasColumn('ai_settings', 'api_key'))->toBeFalse();
});

test('gmail account tokens are stored encrypted', function () {
    $user = User::factory()->create();

    $account = GmailAccount::create([
        'user_id' => $user->id,
        'email' => 'support@example.com',
        'access_token' => 'access-token-value',
        'refresh_token' => 'refresh-token-value',
    ]);

    $raw = DB::table('gmail_accounts')->where('id', $account->id)->first();

    expect($raw->access_token)->not->toContain('access-token-value')
        ->and($raw->refresh_token)->not->toContain('refresh-token-value')
        ->and($account->fresh()->access_token)->toBe('access-token-value')
        ->and($account->fresh()->refresh_token)->toBe('refresh-token-value')
        ->and($account->fresh()->toArray())->not->toHaveKeys(['access_token', 'refresh_token']);
});

test('gmail setting client secret is stored encrypted', function () {
    $setting = GmailSetting::create(['client_id' => 'id', 'client_secret' => 'client-secret-value']);

    $raw = DB::table('gmail_settings')->where('id', $setting->id)->value('client_secret');

    expect($raw)->not->toContain('client-secret-value')
        ->and($setting->fresh()->client_secret)->toBe('client-secret-value')
        ->and($setting->fresh()->toArray())->not->toHaveKey('client_secret');
});
