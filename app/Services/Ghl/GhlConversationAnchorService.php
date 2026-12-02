<?php

namespace App\Services\Ghl;

use App\DataTransferObjects\ParsedGhlConversationData;
use App\Enums\ConversationStatus;
use App\Models\Conversation;
use Illuminate\Support\Str;

/**
 * The only local row for a GHL conversation. It is created lazily when an
 * agent interacts with a conversation, never by a background job, and it never
 * overwrites the agent's work status (status, is_read, is_starred).
 */
class GhlConversationAnchorService
{
    public function find(string $ghlConversationId): ?Conversation
    {
        return Conversation::query()->where('ghl_conversation_id', $ghlConversationId)->first();
    }

    public function findOrCreate(ParsedGhlConversationData $data): Conversation
    {
        $anchor = Conversation::query()->firstOrCreate(
            ['ghl_conversation_id' => $data->ghlConversationId],
            [
                'ghl_location_id' => $data->ghlLocationId,
                'contact_id' => $data->contactId,
                'contact_name' => $data->contactName,
                'contact_email' => $data->contactEmail,
                'contact_phone' => $data->contactPhone,
                'channel' => $data->channelSlug(),
                'subject' => $data->subject !== null ? Str::limit($data->subject, 100) : null,
                'status' => ConversationStatus::PendingReview,
                'is_read' => ! $data->isUnread(),
            ],
        );

        return $this->syncIdentityFromLiveData($anchor, $data);
    }

    /**
     * The read flag of the anchor follows GHL (unread and not answered), so a flag left by an older version, or by
     * a failed update, never hides a conversation that GHL shows as unread.
     */
    public function syncReadFromLiveData(Conversation $anchor, ParsedGhlConversationData $data): Conversation
    {
        $anchor->is_read = ! $data->needsAttention();

        if ($anchor->isDirty()) {
            $anchor->save();
        }

        return $anchor;
    }

    /**
     * Identity fields follow GHL on every load, but an empty live value never
     * erases a stored one. Status, read and star flags are never touched.
     */
    public function syncIdentityFromLiveData(Conversation $anchor, ParsedGhlConversationData $data): Conversation
    {
        $live = [
            'contact_id' => $data->contactId,
            'ghl_location_id' => $data->ghlLocationId,
            'contact_name' => $data->contactName,
            'contact_email' => $data->contactEmail,
            'contact_phone' => $data->contactPhone,
            'channel' => filled($data->channel) ? $data->channelSlug() : null,
        ];

        foreach ($live as $column => $value) {
            if (filled($value) && $anchor->getAttribute($column) !== $value) {
                $anchor->setAttribute($column, $value);
            }
        }

        if ($anchor->isDirty()) {
            $anchor->save();
        }

        return $anchor;
    }
}
