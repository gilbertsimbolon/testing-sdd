<?php

namespace App\DataTransferObjects;

use App\Enums\ConversationStatus;
use App\Models\Conversation;
use App\Support\ConversationTime;
use Carbon\CarbonInterface;

final readonly class GhlConversationListItem
{
    public function __construct(
        public string $ghlConversationId,
        public ?string $contactName,
        public ?string $contactEmail,
        public ?string $contactPhone,
        public string $channelLabel,
        public ?string $preview,
        public ?CarbonInterface $lastActivityAt,
        public bool $isRead,
        public bool $isStarred,
        public ConversationStatus $status,
        public bool $hasDraft,
        public int $unreadCount,
        public bool $isEmail = false,
    ) {}

    /**
     * What GHL says wins: read in GHL is read here. Unread in GHL stays unread, except when the agent read it
     * after its last activity (GHL may not have taken the update yet); a later message makes it unread again.
     */
    private static function isReadNow(ParsedGhlConversationData $data, ?Conversation $anchor): bool
    {
        if (! $data->isUnread()) {
            return true;
        }

        if ($anchor === null || ! $anchor->is_read) {
            return false;
        }

        return $data->lastActivityAt === null || $anchor->updated_at === null || $data->lastActivityAt->lte($anchor->updated_at);
    }

    /**
     * Local work status of the agent (the anchor) wins over what GHL reports.
     * `has_draft` is an attribute the caller adds to the anchor query.
     */
    public static function fromParsed(ParsedGhlConversationData $data, ?Conversation $anchor = null): self
    {
        return new self(
            ghlConversationId: $data->ghlConversationId,
            contactName: $data->contactName,
            contactEmail: $data->contactEmail,
            contactPhone: $data->contactPhone,
            channelLabel: $data->channelLabel(),
            preview: $data->subject,
            lastActivityAt: $data->lastActivityAt,
            isRead: self::isReadNow($data, $anchor),
            isStarred: $data->starred ?? $anchor?->is_starred ?? false,
            status: $anchor?->status ?? ConversationStatus::PendingReview,
            hasDraft: (bool) $anchor?->getAttribute('has_draft'),
            unreadCount: self::isReadNow($data, $anchor) ? 0 : max(1, $data->unreadCount),
            isEmail: $data->channelSlug() === 'email',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'ghl_conversation_id' => $this->ghlConversationId,
            'contact_name' => $this->contactName,
            'contact_email' => $this->contactEmail,
            'contact_phone' => $this->contactPhone,
            'channel_label' => $this->channelLabel,
            'preview' => $this->preview,
            'last_activity_at' => $this->lastActivityAt?->toIso8601String(),
            'last_activity_human' => $this->lastActivityAt?->diffForHumans(null, true),
            'last_activity_label' => ConversationTime::label($this->lastActivityAt),
            'is_read' => $this->isRead,
            'is_starred' => $this->isStarred,
            'status' => $this->status->value,
            'has_draft' => $this->hasDraft,
            'unread_count' => $this->unreadCount,
            'is_email' => $this->isEmail,
        ];
    }
}
