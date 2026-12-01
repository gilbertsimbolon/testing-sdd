<?php

namespace App\Services\AI;

use App\Enums\AiProvider;
use App\Exceptions\EmbeddingException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class OpenAiEmbeddingClient implements EmbeddingClientInterface
{
    public function __construct(private AiConfigurationService $configuration) {}

    public function isAvailable(): bool
    {
        return $this->configuration->isConfigured()
            && in_array($this->configuration->getProvider(), [AiProvider::OpenAi, AiProvider::OpenRouter], true);
    }

    public function model(): string
    {
        $model = (string) config('ai.embeddings.model');

        if ($this->configuration->getProvider() === AiProvider::OpenRouter && ! str_contains($model, '/')) {
            return 'openai/'.$model;
        }

        return $model;
    }

    public function embedOne(string $text): array
    {
        return $this->embed([$text])[0];
    }

    public function embed(array $texts): array
    {
        if ($texts === []) {
            return [];
        }

        if (! $this->isAvailable()) {
            throw EmbeddingException::notConfigured();
        }

        try {
            $response = Http::withToken((string) $this->configuration->getApiKey())
                ->timeout($this->configuration->getTimeout())
                ->acceptJson()
                ->post(rtrim($this->configuration->getBaseUrl(), '/').'/embeddings', [
                    'model' => $this->model(),
                    'input' => array_values($texts),
                ]);
        } catch (ConnectionException $e) {
            throw EmbeddingException::providerFailure($e->getMessage());
        }

        if ($response->failed()) {
            throw EmbeddingException::providerFailure('HTTP '.$response->status().' '.mb_substr($response->body(), 0, 500));
        }

        $rows = $response->json('data');

        if (! is_array($rows) || $rows === []) {
            throw EmbeddingException::malformedResponse();
        }

        usort($rows, fn (array $a, array $b): int => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));

        $vectors = [];

        foreach ($rows as $row) {
            $embedding = $row['embedding'] ?? null;

            if (! is_array($embedding) || $embedding === []) {
                throw EmbeddingException::malformedResponse();
            }

            $vectors[] = array_map('floatval', array_values($embedding));
        }

        if (count($vectors) !== count($texts)) {
            throw EmbeddingException::malformedResponse();
        }

        return $vectors;
    }
}
