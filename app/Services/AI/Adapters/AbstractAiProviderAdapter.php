<?php

namespace App\Services\AI\Adapters;

use App\DataTransferObjects\AiConnectionTestResult;
use App\DataTransferObjects\AiSettingsData;
use App\Enums\AiConnectionStatus;
use App\Services\AI\AiProviderAdapterInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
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
     * @param  callable(): Response  $request
     */
    protected function probe(callable $request): AiConnectionTestResult
    {
        try {
            $response = $request();
        } catch (ConnectionException $e) {
            return AiConnectionTestResult::make($this->classifyConnectionException($e));
        }

        if ($response->successful()) {
            return AiConnectionTestResult::make(AiConnectionStatus::Connected);
        }

        $status = $this->classifyHttpStatus($response->status());

        return AiConnectionTestResult::make($status, $status->defaultMessage().' (HTTP '.$response->status().')');
    }

    protected function classifyConnectionException(ConnectionException $e): AiConnectionStatus
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'timed out') || str_contains($message, 'timeout')
            ? AiConnectionStatus::Timeout
            : AiConnectionStatus::ProviderUnreachable;
    }

    protected function classifyHttpStatus(int $status): AiConnectionStatus
    {
        return match ($status) {
            401 => AiConnectionStatus::InvalidApiKey,
            403 => AiConnectionStatus::AuthenticationFailed,
            404 => AiConnectionStatus::InvalidBaseUrl,
            default => AiConnectionStatus::Error,
        };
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
