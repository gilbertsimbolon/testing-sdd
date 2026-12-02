<?php

namespace App\DataTransferObjects;

use Carbon\CarbonInterface;

final readonly class ParsedGhlConversationData
{
    public const TYPE_SMS = 'TYPE_SMS';

    public const TYPE_EMAIL = 'TYPE_EMAIL';

    public const TYPE_FACEBOOK = 'TYPE_FACEBOOK';

    public const TYPE_GMB = 'TYPE_GMB';

    public const TYPE_INSTAGRAM = 'TYPE_INSTAGRAM';

    public const TYPE_WHATSAPP = 'TYPE_WHATSAPP';

    public const TYPE_LIVE_CHAT = 'TYPE_LIVE_CHAT';

    private const NUMERIC_TYPES = [
        2 => self::TYPE_SMS,
        3 => self::TYPE_EMAIL,
        11 => self::TYPE_FACEBOOK,
        14 => self::TYPE_GMB,
        16 => self::TYPE_INSTAGRAM,
        17 => self::TYPE_WHATSAPP,
        29 => self::TYPE_LIVE_CHAT,
    ];

    public function __construct(
        public string $ghlConversationId,
        public ?string $ghlLocationId,
        public ?string $contactId,
        public ?string $contactName,
        public ?string $contactEmail,
        public ?string $contactPhone,
        public ?string $subject,
        public ?string $channel,
        public int $unreadCount,
        public ?CarbonInterface $lastActivityAt,
        public ?bool $starred = null,
        public ?string $lastMessageDirection = null,
    ) {}

    /**
     * Numeric GHL type codes become their TYPE_* string; other values are kept.
     */
    public static function normalizeChannel(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value) && isset(self::NUMERIC_TYPES[(int) $value])) {
            return self::NUMERIC_TYPES[(int) $value];
        }

        return (string) $value;
    }

    public function isUnread(): bool
    {
        return $this->unreadCount > 0;
    }

    /**
     * The last message was written by the agent side: the conversation has been answered.
     */
    public function isReplied(): bool
    {
        return strtolower((string) $this->lastMessageDirection) === 'outbound';
    }

    /**
     * Unread for the agent: GHL says unread and nobody has answered since.
     */
    public function needsAttention(): bool
    {
        return $this->isUnread() && ! $this->isReplied();
    }

    public function channelLabel(): string
    {
        $channel = (string) $this->channel;

        if ($channel === '') {
            return 'Conversation';
        }

        $label = trim(ucwords(strtolower(str_replace('_', ' ', preg_replace('/^TYPE_/', '', $channel)))));

        return $label === '' ? 'Conversation' : $label;
    }

    public function channelSlug(): string
    {
        $channel = strtoupper((string) $this->channel);

        if (str_contains($channel, 'EMAIL')) {
            return 'email';
        }

        if (str_contains($channel, 'WHATSAPP')) {
            return 'whatsapp';
        }

        return strtolower(str_replace(' ', '_', $this->channelLabel()));
    }
}
