<?php

namespace App\Exceptions;

use Throwable;

class AiResponseException extends GenerateReplyException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        string $message,
        string $errorCode = 'AI_PROVIDER_ERROR',
        array $details = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $errorCode, $details, $previous);
    }
}
