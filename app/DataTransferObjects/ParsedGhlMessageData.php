<?php

namespace App\DataTransferObjects;

use Carbon\CarbonInterface;

final readonly class ParsedGhlMessageData
{
    /**
     * @param  'inbound'|'outbound'|null  $direction
     * @param  array<int, string>  $to
     * @param  array<int, string>  $cc
     * @param  array<int, string>  $bcc
     * @param  array<int, array{url: string, name?: string, type?: string}>  $attachments
     */
    public function __construct(
        public string $ghlMessageId,
        public ?string $direction,
        public ?string $senderName,
        public ?string $senderEmail,
        public ?string $subject,
        public string $body,
        public array $to,
        public array $cc,
        public array $bcc,
        public ?string $threadId,
        public array $attachments,
        public CarbonInterface $sentAt,
        public ?string $emailMessageId,
        public string $messageType = 'email',
    ) {}

    public function isInbound(): bool
    {
        return $this->direction === 'inbound';
    }
}
