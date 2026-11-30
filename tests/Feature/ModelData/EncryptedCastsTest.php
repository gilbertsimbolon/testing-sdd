<?php

use App\Models\AiModel;
use App\Models\AiSetting;
use App\Models\GmailAccount;
use App\Models\GmailSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

test('ai model api key is stored encrypted and read back in plain text', function () {
    $model = AiModel::create(['name' => 'Primary', 'api_key' => 'sk-secret-value']);

    $raw = DB::table('ai_models')->where('id', $model->id)->value('api_key');

    expect($raw)->not->toBe('sk-secret-value')
        ->and($raw)->not->toContain('sk-secret-value')
        ->and($model->fresh()->api_key)->toBe('sk-secret-value')
        ->and($model->fresh()->toArray())->not->toHaveKey('api_key');
});

test('ai setting api key is stored encrypted', function () {
    $setting = AiSetting::create(['api_key' => 'legacy-secret']);

    $raw = DB::table('ai_settings')->where('id', $setting->id)->value('api_key');

    expect($raw)->not->toContain('legacy-secret')
        ->and($setting->fresh()->api_key)->toBe('legacy-secret');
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
