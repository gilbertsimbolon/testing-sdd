<?php

namespace App\DataTransferObjects;

use App\Enums\AiConnectionStatus;

final readonly class AiConnectionTestResult
{
    public function __construct(
        public AiConnectionStatus $status,
        public string $message,
    ) {}

    public static function make(AiConnectionStatus $status, ?string $message = null): self
    {
        return new self($status, $message ?? $status->defaultMessage());
    }

    public function isSuccessful(): bool
    {
        return $this->status === AiConnectionStatus::Connected;
    }

    /**
     * @return array{success: bool, status: string, message: string}
     */
    public function toArray(): array
    {
        return [
            'success' => $this->isSuccessful(),
            'status' => $this->status->value,
            'message' => $this->message,
        ];
    }
}
