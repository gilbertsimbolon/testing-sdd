<?php

namespace App\Services\Ghl;

use App\DataTransferObjects\ParsedGhlConversationData;
use App\Enums\ConversationStatus;
use App\Enums\DraftStatus;
use App\Models\Conversation;
use App\Models\Draft;
use App\Support\ReplySubjectFormatter;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * The only caller of GoHighLevelApiService::sendMessage().
 */
class GhlSendService
{
    private const RECOGNIZED_FRAGMENTS = ['EMAIL', 'WHATSAPP', 'SMS', 'FACEBOOK', 'GMB', 'INSTAGRAM', 'LIVE_CHAT'];

    public function __construct(private GoHighLevelApiService $api) {}

    /**
     * Send the draft to the customer and return the id of the sent message (or null).
     *
     * @throws RuntimeException
     */
    public function sendDraft(Draft $draft, Conversation $anchor): ?string
    {
        if (blank($anchor->ghl_conversation_id)) {
            throw new RuntimeException('Percakapan ini belum terhubung dengan GoHighLevel, tidak bisa mengirim balasan.');
        }

        $content = (array) $draft->content;
        $body = (string) ($content['body'] ?? '');
        $snippet = data_get($content, 'quoted.snippet');

        if (filled($snippet)) {
            $sender = data_get($content, 'quoted.sender');
            $body = '> '.(filled($sender) ? $sender : 'pesan sebelumnya').': '.$snippet."\n\n".$body;
        }

        $live = $this->liveConversationData($anchor->ghl_conversation_id);
        $channel = $this->resolveChannel($live['channel'], $anchor->channelValue());

        $payload = [
            'conversationId' => $anchor->ghl_conversation_id,
            'contactId' => $anchor->contact_id,
            'message' => $body,
        ] + $this->channelPayload($channel, $live['conversationProviderId'], $draft, $anchor, $body);

        $response = $this->api->sendMessage($payload);

        $draft->status = DraftStatus::Sent;
        $draft->save();

        $anchor->status = ConversationStatus::Replied;
        $anchor->save();

        $messageId = $response['messageId'] ?? data_get($response, 'msg.id') ?? ($response['emailMessageId'] ?? null);

        return is_string($messageId) && $messageId !== '' ? $messageId : null;
    }

    /**
     * The channel is checked with GHL right before sending: lastMessageType
     * follows the latest activity and would otherwise misroute an Email thread.
     *
     * @return array{channel: ?string, conversationProviderId: ?string}
     */
    private function liveConversationData(string $ghlConversationId): array
    {
        try {
            $response = $this->api->getConversation($ghlConversationId);
        } catch (Throwable $e) {
            Log::warning('GHL channel check failed; using the stored channel', ['message' => $e->getMessage()]);

            return ['channel' => null, 'conversationProviderId' => null];
        }

        $conversation = is_array($response['conversation'] ?? null) ? $response['conversation'] : $response;
        $channel = ParsedGhlConversationData::normalizeChannel(
            filled($conversation['lastMessageType'] ?? null) ? $conversation['lastMessageType'] : ($conversation['type'] ?? null),
        );
        $provider = $conversation['conversationProviderId'] ?? ($conversation['provider'] ?? null);

        return [
            'channel' => $channel,
            'conversationProviderId' => is_string($provider) && $provider !== '' ? $provider : null,
        ];
    }

    /**
     * Use the live channel only when it is recognized, otherwise the stored
     * one when recognized, otherwise whatever we have.
     */
    private function resolveChannel(?string $live, ?string $stored): ?string
    {
        if ($this->isRecognized($live)) {
            return $live;
        }

        if ($this->isRecognized($stored)) {
            return $stored;
        }

        return $live ?? $stored;
    }

    private function isRecognized(?string $channel): bool
    {
        $channel = strtoupper((string) $channel);

        if ($channel === '') {
            return false;
        }

        if (in_array($channel, ['TYPE_FB', 'TYPE_IG'], true)) {
            return true;
        }

        foreach (self::RECOGNIZED_FRAGMENTS as $fragment) {
            if (str_contains($channel, $fragment)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function channelPayload(?string $channel, ?string $liveProviderId, Draft $draft, Conversation $anchor, string $body): array
    {
        $upper = strtoupper((string) $channel);

        return match (true) {
            str_contains($upper, 'EMAIL') => [
                'type' => 'Email',
                'subject' => data_get($draft->content, 'subject') ?? ReplySubjectFormatter::build($anchor->subject, $anchor),
                'html' => nl2br(e($body)),
            ],
            str_contains($upper, 'WHATSAPP') => ['type' => 'WhatsApp'],
            str_contains($upper, 'SMS') => ['type' => 'SMS'],
            str_contains($upper, 'FACEBOOK'), $upper === 'TYPE_FB' => ['type' => 'FB'],
            str_contains($upper, 'INSTAGRAM'), $upper === 'TYPE_IG' => ['type' => 'IG'],
            str_contains($upper, 'GMB') => ['type' => 'GMB'],
            str_contains($upper, 'LIVE_CHAT') => ['type' => 'Live_Chat'],
            default => $this->customPayload($channel, $liveProviderId, $anchor),
        };
    }

    /**
     * @return array<string, string>
     */
    private function customPayload(?string $detected, ?string $liveProviderId, Conversation $anchor): array
    {
        $providerId = $liveProviderId ?: config('ghl.conversation_provider_id');

        if (blank($providerId)) {
            $stored = (string) $anchor->channelValue();

            Log::error('GHL send blocked: unknown channel and no conversation provider id', [
                'detected_channel' => $detected,
                'stored_channel' => $stored,
            ]);

            throw new RuntimeException(
                'Balasan tidak dapat dikirim: kanal percakapan ini tidak dikenali (terdeteksi: '.($detected ?: '-').', tersimpan: '.($stored ?: '-').') '
                .'dan GHL_CONVERSATION_PROVIDER_ID belum diatur. Atur GHL_CONVERSATION_PROVIDER_ID di file .env server, lalu coba lagi.',
            );
        }

        return ['type' => 'Custom', 'conversationProviderId' => (string) $providerId];
    }
}
