<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Set the AI configuration (config/ai.php, i.e. .env) to a known baseline plus
 * overrides, so tests do not depend on the developer's real .env. Keys are the
 * `ai.*` config keys without the prefix; enums are accepted for `provider`.
 *
 * @param  array<string, mixed>  $overrides
 */
function configureAi(array $overrides = []): void
{
    $settings = array_merge([
        'enabled' => true,
        'provider' => 'openai',
        'model' => 'gpt-4o',
        'base_url' => null,
        'temperature' => 0.3,
        'max_tokens' => 4000,
        'timeout' => 60,
        'top_p' => null,
        'reasoning_effort' => null,
        'presence_penalty' => null,
        'frequency_penalty' => null,
        'response_format' => 'text',
    ], $overrides);

    foreach ($settings as $key => $value) {
        config(["ai.{$key}" => $value instanceof BackedEnum ? $value->value : $value]);
    }
}

/**
 * Set the .env API key of every AI provider (null = key missing). Keys are
 * read from config/ai.php only; they are never stored in the database.
 */
function useAiApiKey(?string $key = 'sk-test-key'): void
{
    foreach (App\Enums\AiProvider::cases() as $provider) {
        config(["ai.providers.{$provider->value}.api_key" => $key]);
    }
}

/**
 * Set the GHL configuration (config/ghl.php, i.e. .env) to a known baseline so
 * tests never depend on the developer's real .env. Keys are the `ghl.*` config
 * keys without the prefix.
 *
 * @param  array<string, mixed>  $overrides
 */
function configureGhl(array $overrides = []): void
{
    $settings = array_merge([
        'base_url' => 'https://ghl.test',
        'api_key' => 'test-secret-key',
        'location_id' => 'loc_1',
        'conversation_provider_id' => null,
        'version' => '2021-07-28',
        'conversations_version' => '2021-04-15',
        'timeout' => 10,
        'connect_timeout' => 5,
        'retry_times' => 2,
        'retry_delay_ms' => 0,
        'verify_ssl' => true,
    ], $overrides);

    foreach ($settings as $key => $value) {
        config(["ghl.{$key}" => $value]);
    }
}

/**
 * Query string of a recorded HTTP request as an array.
 *
 * @return array<string, mixed>
 */
function ghlQuery(Illuminate\Http\Client\Request $request): array
{
    parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

    return $query;
}
