<?php

use App\Enums\AiProvider;
use App\Models\AiModel;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Http::preventStrayRequests();
    useAiApiKey('sk-env-key');
});

function actingAsAiAdministrator(): User
{
    return User::factory()->create()->assignRole('developer');
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function aiModelPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Gemini Flash',
        'provider' => 'gemini',
        'base_url' => '',
        'model' => 'gemini-2.0-flash',
        'temperature' => 0.4,
        'max_tokens' => 3000,
        'response_format' => 'json',
        'timeout' => 45,
    ], $overrides);
}

test('an agent cannot open the ai configuration', function () {
    $agent = User::factory()->create()->assignRole('agent');

    $this->actingAs($agent)->get(route('settings.ai-config.index'))->assertForbidden();
    $this->actingAs($agent)->post(route('settings.ai-config.store'), aiModelPayload())->assertForbidden();
    expect(AiModel::count())->toBe(0);
});

test('the page lists models default first and shows the .env key status without the key', function () {
    useAiApiKey('sk-secret-env');
    config(['ai.providers.gemini.api_key' => null]);
    createDefaultAiModel(['name' => 'Zeta']);
    $other = createDefaultAiModel(['name' => 'Alpha', 'provider' => AiProvider::Gemini, 'is_default' => false]);

    $this->actingAs(actingAsAiAdministrator())
        ->get(route('settings.ai-config.index', ['edit' => $other->id]))
        ->assertOk()
        ->assertSeeInOrder(['Zeta', 'Alpha'])
        ->assertSee('OPENAI_API_KEY')
        ->assertSee('GEMINI_API_KEY')
        ->assertSee('API key belum diisi di .env')
        ->assertDontSee('sk-secret-env')
        ->assertDontSee('name="api_key"', false);
});

test('the first stored configuration becomes the default', function () {
    $this->actingAs(actingAsAiAdministrator())
        ->post(route('settings.ai-config.store'), aiModelPayload())
        ->assertRedirect(route('settings.ai-config.index'))
        ->assertSessionHas('success', 'Konfigurasi AI berhasil ditambahkan.');

    $model = AiModel::firstOrFail();

    expect($model->is_default)->toBeTrue()
        ->and($model->provider)->toBe(AiProvider::Gemini)
        ->and($model->enabled)->toBeTrue();
});

test('a later configuration is only the default when it is ticked', function () {
    $first = createDefaultAiModel();
    $admin = actingAsAiAdministrator();

    $this->actingAs($admin)->post(route('settings.ai-config.store'), aiModelPayload(['name' => 'Second']));

    expect(AiModel::where('name', 'Second')->first()->is_default)->toBeFalse()
        ->and($first->fresh()->is_default)->toBeTrue();

    $this->actingAs($admin)->post(route('settings.ai-config.store'), aiModelPayload(['name' => 'Third', 'is_default' => 1]));

    expect(AiModel::where('name', 'Third')->first()->is_default)->toBeTrue()
        ->and(AiModel::where('is_default', true)->count())->toBe(1);
});

test('invalid configuration values are rejected', function (string $field, mixed $value) {
    $this->actingAs(actingAsAiAdministrator())
        ->post(route('settings.ai-config.store'), aiModelPayload([$field => $value]))
        ->assertSessionHasErrors($field);

    expect(AiModel::count())->toBe(0);
})->with([
    'unknown provider' => ['provider', 'cohere'],
    'temperature too high' => ['temperature', 2.5],
    'top p too high' => ['top_p', 1.5],
    'max tokens zero' => ['max_tokens', 0],
    'timeout too long' => ['timeout', 601],
    'unknown response format' => ['response_format', 'xml'],
    'base url not a url' => ['base_url', 'localhost'],
    'name missing' => ['name', ''],
]);

test('an api key sent with the form is ignored and never stored', function () {
    $model = createDefaultAiModel();

    $this->actingAs(actingAsAiAdministrator())
        ->put(route('settings.ai-config.update', $model), aiModelPayload(['api_key' => 'sk-injected', 'name' => 'Renamed']))
        ->assertRedirect(route('settings.ai-config.index'));

    $model->refresh();

    expect($model->name)->toBe('Renamed')
        ->and($model->provider)->toBe(AiProvider::Gemini)
        ->and($model->getAttributes())->not->toHaveKey('api_key')
        ->and(Schema::hasColumn('ai_models', 'api_key'))->toBeFalse();
});

test('ticking default on update moves the default flag', function () {
    $current = createDefaultAiModel(['name' => 'Current']);
    $other = createDefaultAiModel(['name' => 'Other', 'is_default' => false]);

    $this->actingAs(actingAsAiAdministrator())
        ->put(route('settings.ai-config.update', $other), aiModelPayload(['is_default' => 1]));

    expect($other->fresh()->is_default)->toBeTrue()
        ->and($current->fresh()->is_default)->toBeFalse();
});

test('activating a configuration enables it and makes it the only default', function () {
    $current = createDefaultAiModel(['name' => 'Current']);
    $other = createDefaultAiModel(['name' => 'Other', 'is_default' => false, 'enabled' => false]);

    $this->actingAs(actingAsAiAdministrator())
        ->post(route('settings.ai-config.activate', $other))
        ->assertSessionHas('success', '"Other" kini menjadi provider AI yang aktif.');

    expect($other->fresh()->is_default)->toBeTrue()
        ->and($other->fresh()->enabled)->toBeTrue()
        ->and($current->fresh()->is_default)->toBeFalse();
});

test('the default configuration cannot be deleted while others exist', function () {
    $default = createDefaultAiModel();
    createDefaultAiModel(['name' => 'Other', 'is_default' => false]);

    $this->actingAs(actingAsAiAdministrator())
        ->delete(route('settings.ai-config.destroy', $default))
        ->assertSessionHas('error', 'Aktifkan konfigurasi lain terlebih dahulu sebelum menghapus yang sedang aktif.');

    expect(AiModel::count())->toBe(2);
});

test('the only configuration and non default configurations can be deleted', function () {
    $default = createDefaultAiModel();
    $other = createDefaultAiModel(['name' => 'Other', 'is_default' => false]);
    $admin = actingAsAiAdministrator();

    $this->actingAs($admin)->delete(route('settings.ai-config.destroy', $other))
        ->assertSessionHas('success', 'Konfigurasi AI dihapus.');
    $this->actingAs($admin)->delete(route('settings.ai-config.destroy', $default))
        ->assertSessionHas('success', 'Konfigurasi AI dihapus.');

    expect(AiModel::count())->toBe(0);
});

test('test connection needs the provider key in .env', function () {
    useAiApiKey(null);

    $this->actingAs(actingAsAiAdministrator())
        ->postJson(route('settings.ai-config.test'), ['provider' => 'anthropic'])
        ->assertStatus(422)
        ->assertExactJson(['success' => false, 'message' => 'API Key belum diisi di file .env (ANTHROPIC_API_KEY).']);

    Http::assertNothingSent();
});

test('test connection uses the .env key without echoing it', function () {
    Http::fake(['api.openai.com/v1/models' => Http::response(['data' => []])]);
    useAiApiKey('sk-env-secret');
    $model = createDefaultAiModel();

    $response = $this->actingAs(actingAsAiAdministrator())
        ->postJson(route('settings.ai-config.test'), ['provider' => 'openai', 'ai_model_id' => $model->id])
        ->assertOk()
        ->assertExactJson(['success' => true, 'status' => 'connected', 'message' => 'Connected.']);

    expect($response->getContent())->not->toContain('sk-env-secret');
    Http::assertSent(fn (Request $request) => $request->header('Authorization') === ['Bearer sk-env-secret']);
});

test('test connection uses the provider specific probe', function (string $provider, string $url) {
    Http::fake([$url => Http::response([])]);

    $this->actingAs(actingAsAiAdministrator())
        ->postJson(route('settings.ai-config.test'), ['provider' => $provider])
        ->assertOk();

    Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === $url);
})->with([
    'openai' => ['openai', 'https://api.openai.com/v1/models'],
    'ollama' => ['ollama', 'http://localhost:11434/v1/models'],
    'openrouter' => ['openrouter', 'https://openrouter.ai/api/v1/auth/key'],
    'anthropic' => ['anthropic', 'https://api.anthropic.com/v1/models'],
    'gemini' => ['gemini', 'https://generativelanguage.googleapis.com/v1beta/models'],
]);

test('test connection reports the failure status with the http code', function (int $http, string $status, string $message) {
    Http::fake(['api.openai.com/*' => Http::response([], $http)]);

    $this->actingAs(actingAsAiAdministrator())
        ->postJson(route('settings.ai-config.test'), ['provider' => 'openai'])
        ->assertStatus(422)
        ->assertExactJson(['success' => false, 'status' => $status, 'message' => $message]);
})->with([
    '401' => [401, 'invalid_api_key', 'Invalid API Key. (HTTP 401)'],
    '403' => [403, 'authentication_failed', 'Authentication Failed. (HTTP 403)'],
    '404' => [404, 'invalid_base_url', 'Invalid Base URL. (HTTP 404)'],
    '500' => [500, 'error', 'An unexpected error occurred. (HTTP 500)'],
]);

test('test connection classifies connection errors', function (string $error, string $status) {
    Http::fake(['api.openai.com/*' => fn () => throw new Illuminate\Http\Client\ConnectionException($error)]);

    $this->actingAs(actingAsAiAdministrator())
        ->postJson(route('settings.ai-config.test'), ['provider' => 'openai'])
        ->assertStatus(422)
        ->assertJsonPath('status', $status);
})->with([
    'timeout' => ['cURL error 28: Operation timed out after 5000 milliseconds', 'timeout'],
    'unreachable' => ['cURL error 6: Could not resolve host', 'provider_unreachable'],
]);
