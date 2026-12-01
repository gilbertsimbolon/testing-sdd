<?php

use App\Services\Ghl\GoHighLevelApiService;

/**
 * @return array<string, string>
 */
function ghlEnvExample(): array
{
    preg_match_all('/^(GHL_[A-Z_]+)=(.*)$/m', file_get_contents(base_path('.env.example')), $matches, PREG_SET_ORDER);

    $values = [];

    foreach ($matches as $match) {
        $values[$match[1]] = trim($match[2], " \t\r\n\"'");
    }

    return $values;
}

test('every GHL variable of .env.example is read by config/ghl.php', function () {
    $config = file_get_contents(config_path('ghl.php'));

    foreach (array_keys(ghlEnvExample()) as $key) {
        expect($config)->toContain("env('{$key}'");
    }
});

test('the defaults in config/ghl.php match the values of .env.example', function () {
    $config = file_get_contents(config_path('ghl.php'));

    foreach (ghlEnvExample() as $key => $value) {
        if ($value === '') {
            continue;
        }

        expect($config)->toMatch('/env\(\''.$key.'\',\s*\'?'.preg_quote($value, '/').'\'?\)/');
    }
});

test('config/ghl.php only reads GHL variables that .env.example lists or that are documented as optional', function () {
    preg_match_all("/env\('(GHL_[A-Z_]+)'/", file_get_contents(config_path('ghl.php')), $matches);

    $optional = ['GHL_RETRY_DELAY_MS', 'GHL_VERIFY_SSL'];

    expect(array_values(array_diff($matches[1], array_keys(ghlEnvExample()), $optional)))->toBe([]);
});

test('the conversations api version follows .env.example while the other endpoints keep their own', function () {
    $example = ghlEnvExample();

    expect($example['GHL_CONVERSATIONS_API_VERSION'])->toBe('2021-04-15')
        ->and($example['GHL_API_VERSION'])->toBe('2021-07-28');
});

test('ghl counts as configured only with an api key and a location id', function (?string $key, ?string $location, bool $configured) {
    configureGhl(['api_key' => $key, 'location_id' => $location]);

    expect(app(GoHighLevelApiService::class)->isConfigured())->toBe($configured);
})->with([
    'both set' => ['key', 'loc', true],
    'no key' => [null, 'loc', false],
    'empty key' => ['', 'loc', false],
    'no location' => ['key', null, false],
]);
