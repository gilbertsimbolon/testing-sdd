<?php

namespace App\Exceptions;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use RuntimeException;
use Throwable;

class GenerateReplyException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        string $message,
        public readonly string $errorCode,
        public readonly array $details = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function missingConversation(): self
    {
        return new self('Percakapan ini belum memiliki pesan yang dapat dianalisis AI. Tunggu pesan masuk dari pelanggan, atau jawab secara manual.', 'MISSING_CONVERSATION');
    }

    public static function noCustomerMessage(bool $sinceLastReply = false): self
    {
        $message = $sinceLastReply
            ? 'Belum ada pesan baru dari pelanggan sejak balasan terakhir. Tidak ada yang perlu dibalas untuk saat ini.'
            : 'Percakapan ini belum memiliki pesan dari pelanggan untuk dibalas. AI tidak akan membuat balasan tanpa ada permintaan dari pelanggan.';

        return new self($message, 'NO_CUSTOMER_MESSAGE', ['next_best_action' => 'no_action']);
    }

    public static function noKnowledge(): self
    {
        return new self('Knowledge Base belum dikonfigurasi. Tambahkan minimal satu knowledge di AI Knowledge → Knowledge Base sebelum AI dapat membuat balasan yang aman, atau jawab secara manual.', 'NO_KNOWLEDGE');
    }

    public static function providerError(?string $detail = null, ?Throwable $previous = null): self
    {
        return new AiResponseException(
            'Layanan AI sedang tidak tersedia atau mengembalikan respons yang tidak valid. Silakan coba lagi sebentar lagi.',
            'AI_PROVIDER_ERROR',
            $detail === null ? [] : ['detail' => $detail],
            $previous,
        );
    }

    public static function timeout(?Throwable $previous = null): self
    {
        return new AiResponseException('AI membutuhkan waktu terlalu lama untuk merespons. Silakan coba lagi.', 'AI_TIMEOUT', [], $previous);
    }

    public static function responseTruncated(): self
    {
        return new AiResponseException(
            'Balasan AI terpotong sebelum selesai. Naikkan "Max Tokens" pada model di AI Settings → Advanced → AI Models (disarankan 2048 atau lebih), lalu coba Generate lagi.',
            'AI_RESPONSE_TRUNCATED',
            ['fix' => 'increase_max_tokens'],
        );
    }

    public static function authError(?string $providerMessage = null, ?Throwable $previous = null): self
    {
        return new AiResponseException(
            'API key AI ditolak oleh penyedia layanan (mis. "API-key is blocked" / HTTP 401). Perbarui API key yang valid di AI Settings → Advanced → AI Models, lalu coba Generate lagi.',
            'AI_AUTH_ERROR',
            ['fix' => 'update_api_key', 'provider_message' => $providerMessage],
            $previous,
        );
    }

    public static function quotaExceeded(?string $providerMessage = null, ?Throwable $previous = null): self
    {
        return new AiResponseException(
            'Kuota atau saldo penyedia layanan AI sudah habis. Isi ulang saldo/kuota pada akun penyedia, atau ganti API key di AI Settings → Advanced → AI Models.',
            'AI_QUOTA_EXCEEDED',
            ['fix' => 'top_up_or_change_key', 'provider_message' => $providerMessage],
            $previous,
        );
    }

    /**
     * Translate a provider failure into a user-facing error. Check order matters.
     */
    public static function fromProviderFailure(Throwable $e): self
    {
        $message = $e->getMessage();

        if (preg_match('/timed out|timeout|time-out|operation timed out/i', $message) === 1) {
            return self::timeout($e);
        }

        if ($e instanceof ConnectionException) {
            return self::providerError('connection', $e);
        }

        $status = self::statusFrom($e);
        $detail = self::providerDetail($e);

        if (in_array($status, [401, 403], true)
            || preg_match('/api-key is blocked|api key is blocked|invalid_api_key|invalid api key|incorrect api key|invalid x-api-key|unauthorized|authentication/i', $message) === 1) {
            return self::authError($detail, $e);
        }

        if ($status === 402
            || preg_match('/insufficient_quota|insufficient quota|exceeded your current quota|billing|payment required/i', $message) === 1) {
            return self::quotaExceeded($detail, $e);
        }

        return self::providerError($detail, $e);
    }

    private static function statusFrom(Throwable $e): ?int
    {
        if ($e instanceof RequestException) {
            return $e->response->status();
        }

        if (preg_match('/status code (\d{3})/', $e->getMessage(), $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    private static function providerDetail(Throwable $e): string
    {
        if ($e instanceof RequestException) {
            $detail = $e->response->json('error.message') ?? $e->response->json('message');

            if (is_string($detail) && $detail !== '') {
                return $detail;
            }
        }

        return $e->getMessage();
    }
}
