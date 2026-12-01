<?php

namespace App\Services\AI\Adapters;

use App\DataTransferObjects\AiSettingsData;
use App\Services\AI\AiProviderAdapterInterface;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

abstract class AbstractAiProviderAdapter implements AiProviderAdapterInterface
{
    protected function client(AiSettingsData $settings): PendingRequest
    {
        return Http::baseUrl(rtrim($settings->baseUrl, '/'))
            ->timeout($settings->timeout)
            ->acceptJson()
            ->contentType('application/json');
    }

    /**
     * Retry connection failures, 429 and 5xx responses only.
     */
    protected function retryTransientOnly(Throwable $exception): bool
    {
        if (! $exception instanceof RequestException) {
            return true;
        }

        $status = $exception->response->status();

        return $status === 429 || $status >= 500;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function withoutNulls(array $payload): array
    {
        return array_filter($payload, fn (mixed $value): bool => $value !== null);
    }
}
