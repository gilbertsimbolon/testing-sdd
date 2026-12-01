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
 * Create an `ai_models` row that is the active default.
 *
 * @param  array<string, mixed>  $overrides
 */
function createDefaultAiModel(array $overrides = []): App\Models\AiModel
{
    return App\Models\AiModel::create(array_merge([
        'name' => 'Primary',
        'provider' => App\Enums\AiProvider::OpenAi,
        'model' => 'gpt-4o',
        'max_tokens' => 4000,
        'is_default' => true,
        'enabled' => true,
    ], $overrides));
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
