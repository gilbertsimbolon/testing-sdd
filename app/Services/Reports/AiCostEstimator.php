<?php

namespace App\Services\Reports;

class AiCostEstimator
{
    public function estimate(string $modelName, int $promptTokens, int $completionTokens): float
    {
        $rate = $this->rateFor($modelName);

        return round(
            ($promptTokens / 1000) * $rate['prompt'] + ($completionTokens / 1000) * $rate['completion'],
            4,
        );
    }

    /**
     * @return array{prompt: float, completion: float}
     */
    private function rateFor(string $modelName): array
    {
        /** @var array<string, array{prompt: float, completion: float}> $pricing */
        $pricing = config('ai_pricing');
        $name = strtolower($modelName);

        foreach ($pricing as $key => $rate) {
            if ($key !== 'default' && str_contains($name, $key)) {
                return $rate;
            }
        }

        return $pricing['default'];
    }
}
