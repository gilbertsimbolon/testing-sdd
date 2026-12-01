<?php

use App\Services\Reports\AiCostEstimator;

test('the cost is priced per thousand tokens and rounded to four places', function (string $model, int $prompt, int $completion, float $cost) {
    expect((new AiCostEstimator)->estimate($model, $prompt, $completion))->toBe($cost);
})->with([
    'gpt-5.5-mini before gpt-5.5' => ['gpt-5.5-mini', 10000, 10000, 0.0125],
    'gpt-5.5' => ['gpt-5.5', 2000, 1000, 0.025],
    'gpt-4o-mini before gpt-4o' => ['gpt-4o-mini', 10000, 0, 0.0015],
    'gpt-4o' => ['gpt-4o', 1000, 1000, 0.0125],
    'claude contained in name' => ['Claude-Sonnet-4-5', 1000, 1000, 0.018],
    'gemini' => ['gemini-2.0-flash', 4000, 2000, 0.003],
    'prefixed model name' => ['openai/gpt-4o-mini', 10000, 0, 0.0015],
    'unknown model uses default' => ['mystery-model', 1000, 1000, 0.004],
    'no tokens' => ['gpt-4o', 0, 0, 0.0],
]);
