<?php

namespace App\Services\AI;

interface EmbeddingClientInterface
{
    /**
     * @param  array<int, string>  $texts
     * @return array<int, array<int, float>>
     */
    public function embed(array $texts): array;

    /**
     * @return array<int, float>
     */
    public function embedOne(string $text): array;

    public function isAvailable(): bool;

    public function model(): string;
}
