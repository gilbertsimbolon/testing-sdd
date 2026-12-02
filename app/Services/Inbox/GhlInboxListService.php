<?php

namespace App\Services\Inbox;

use App\DataTransferObjects\GhlConversationListItem;
use App\DataTransferObjects\ParsedGhlConversationData;
use App\Enums\ConversationStatus;
use App\Enums\DraftStatus;
use App\Models\Conversation;
use App\Services\Ghl\GhlParserService;
use App\Services\Ghl\GoHighLevelApiService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The conversation list of the inbox. "all" and "unread" come live from GHL;
 * the other filters only exist locally (work status of the agent) and are read
 * from the anchor table, then refreshed live one by one.
 */
class GhlInboxListService
{
    public const PAGE_SIZE = 20;

    public const LOCAL_PAGE_SIZE = 15;

    public const FILTERS = ['all', 'unread', 'starred', 'recent', 'waiting_agent', 'waiting_customer', 'ai_draft', 'closed'];

    private const LOCAL_ONLY_FILTERS = ['starred', 'waiting_agent', 'waiting_customer', 'ai_draft', 'closed'];

    public const DEFAULT_SORT = 'latest_all';

    /**
     * Sort choices of the list column, mapped to the `sortBy` and `sort`
     * parameters of the GHL conversation search. "Manual" orders by the last
     * message written by a person, "all" by the last message of any kind.
     *
     * @var array<string, array{sortBy: string, sort: string}>
     */
    public const SORTS = [
        'latest_all' => ['sortBy' => 'last_message_date', 'sort' => 'desc'],
        'oldest_all' => ['sortBy' => 'last_message_date', 'sort' => 'asc'],
        'latest_manual' => ['sortBy' => 'last_manual_message_date', 'sort' => 'desc'],
        'oldest_manual' => ['sortBy' => 'last_manual_message_date', 'sort' => 'asc'],
    ];

    /**
     * Only the live GHL lists can be sorted: "recent" is newest-first by
     * definition and the local filters read the anchor table.
     */
    public const SORTABLE_FILTERS = ['all', 'unread'];

    public function __construct(
        private GoHighLevelApiService $api,
        private GhlParserService $parser,
        private InboxConversationService $conversations,
    ) {}

    /**
     * @return array{items: Collection<int, GhlConversationListItem>, nextCursor: ?array{startAfterDate: mixed, startAfter: string}, localPaginator: ?LengthAwarePaginator, error: bool}
     */
    public function list(string $filter, ?string $search, ?string $startAfterDate, ?string $startAfter, string $sort = self::DEFAULT_SORT): array
    {
        $filter = in_array($filter, self::FILTERS, true) ? $filter : 'all';
        $sort = array_key_exists($sort, self::SORTS) ? $sort : self::DEFAULT_SORT;

        if (in_array($filter, self::LOCAL_ONLY_FILTERS, true)) {
            return $this->localList($filter, $search);
        }

        return $this->ghlList($filter, $search, $startAfterDate, $startAfter, $sort);
    }

    /**
     * Number of unread conversations in GHL, cached for 30 seconds. Only the
     * full page uses it; polling and thread navigation never do.
     */
    public function unreadCount(): int
    {
        return (int) Cache::remember('ghl_unread_conversations_total', 30, function (): int {
            try {
                return (int) ($this->api->getConversations(['limit' => 1, 'status' => 'unread'])['total'] ?? 0);
            } catch (Throwable $e) {
                Log::warning('GHL unread count could not be loaded', ['message' => $e->getMessage()]);

                return 0;
            }
        });
    }

    /**
     * @return array{items: Collection<int, GhlConversationListItem>, nextCursor: ?array{startAfterDate: mixed, startAfter: string}, localPaginator: ?LengthAwarePaginator, error: bool}
     */
    private function ghlList(string $filter, ?string $search, ?string $startAfterDate, ?string $startAfter, string $sort): array
    {
        $params = ['limit' => self::PAGE_SIZE];

        if (filled($search)) {
            $params['query'] = $search;
        }

        $sortBy = null;

        if (in_array($filter, self::SORTABLE_FILTERS, true)) {
            $sortBy = self::SORTS[$sort]['sortBy'];
            $params['sortBy'] = $sortBy;
            $params['sort'] = self::SORTS[$sort]['sort'];
        }

        if ($filter === 'unread') {
            $params['status'] = 'unread';
        }

        if (filled($startAfterDate) && filled($startAfter)) {
            $params['startAfterDate'] = $startAfterDate;
            $params['startAfter'] = $startAfter;
        }

        try {
            $response = $this->api->getConversations($params);
        } catch (Throwable $e) {
            Log::warning('GHL conversation list could not be loaded', ['message' => $e->getMessage()]);

            return ['items' => collect(), 'nextCursor' => null, 'localPaginator' => null, 'error' => true];
        }

        $rows = array_values(array_filter((array) ($response['conversations'] ?? []), 'is_array'));
        $parsed = array_map(fn (array $row): ParsedGhlConversationData => $this->parser->conversationFromSearchApi($row), $rows);

        $anchors = $this->anchorsFor(array_map(fn (ParsedGhlConversationData $data): string => $data->ghlConversationId, $parsed));

        $items = collect($parsed)
            ->map(fn (ParsedGhlConversationData $data): GhlConversationListItem => GhlConversationListItem::fromParsed($data, $anchors->get($data->ghlConversationId)));

        // GHL decides (unread and not answered since); the rows that are read leave the unread list.
        if ($filter === 'unread') {
            $items = $items->reject(fn (GhlConversationListItem $item): bool => $item->isRead);
        }

        // The order must agree with the time each row shows: newest message first (or oldest first), whatever
        // order the search answered in. Rows without a time stay last; equal times keep GHL's order.
        if (in_array($sort, ['latest_all', 'oldest_all'], true)) {
            $descending = $sort === 'latest_all';
            $items = $items->values()->sortBy(
                fn (GhlConversationListItem $item): int => $item->lastActivityAt?->getTimestamp() ?? ($descending ? PHP_INT_MIN : PHP_INT_MAX),
                SORT_REGULAR,
                $descending,
            )->values();
        }

        // "Recent" is the live list limited to the last 24 hours (GHL returns newest first).
        if ($filter === 'recent') {
            $cutoff = now()->subDay();
            $items = $items->filter(fn (GhlConversationListItem $item): bool => $item->lastActivityAt !== null && $item->lastActivityAt->greaterThanOrEqualTo($cutoff));
        }

        $last = $rows !== [] ? end($rows) : null;
        $cursorDate = $sortBy === 'last_manual_message_date'
            ? ($last['lastManualMessageDate'] ?? $last['dateUpdated'] ?? null)
            : ($last['lastMessageDate'] ?? $last['dateUpdated'] ?? null);

        $nextCursor = count($rows) >= self::PAGE_SIZE && is_array($last) && isset($last['id'])
            ? ['startAfterDate' => $cursorDate, 'startAfter' => (string) $last['id']]
            : null;

        return ['items' => $items->values(), 'nextCursor' => $nextCursor, 'localPaginator' => null, 'error' => false];
    }

    /**
     * @return array{items: Collection<int, GhlConversationListItem>, nextCursor: null, localPaginator: LengthAwarePaginator, error: bool}
     */
    private function localList(string $filter, ?string $search): array
    {
        $query = Conversation::query()
            ->whereNotNull('ghl_conversation_id')
            ->withExists(['drafts as has_draft' => fn ($drafts) => $drafts->whereIn('status', [DraftStatus::Active->value, DraftStatus::Regenerated->value])])
            ->orderByDesc('updated_at');

        match ($filter) {
            'starred' => $query->where('is_starred', true),
            'waiting_agent' => $query->where('status', ConversationStatus::PendingReview->value),
            'waiting_customer' => $query->where('status', ConversationStatus::Replied->value),
            'closed' => $query->where('status', ConversationStatus::Closed->value),
            'ai_draft' => $query->whereHas('drafts', fn ($drafts) => $drafts->whereIn('status', [DraftStatus::Active->value, DraftStatus::Regenerated->value])),
        };

        if (filled($search)) {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';

            $query->where(fn ($inner) => $inner
                ->where('contact_name', 'like', $like)
                ->orWhere('contact_email', 'like', $like)
                ->orWhere('contact_phone', 'like', $like));
        }

        $paginator = $query->paginate(self::LOCAL_PAGE_SIZE)->withQueryString();

        $items = $paginator->getCollection()->map(function (Conversation $anchor): GhlConversationListItem {
            return GhlConversationListItem::fromParsed($this->liveOrAnchorData($anchor), $anchor);
        });

        $paginator->setCollection($items->values());

        return ['items' => $items->values(), 'nextCursor' => null, 'localPaginator' => $paginator, 'error' => false];
    }

    /**
     * Refresh one anchor from GHL; when GHL fails the item uses the stored data.
     * The single-conversation response of GHL carries no contact name, email or
     * phone, so a value it lacks comes from the anchor, and an anchor that has
     * none yet is filled from the contact once.
     */
    private function liveOrAnchorData(Conversation $anchor): ParsedGhlConversationData
    {
        try {
            $response = $this->api->getConversation((string) $anchor->ghl_conversation_id);
            $raw = is_array($response['conversation'] ?? null) ? $response['conversation'] : $response;
            $raw['id'] = $raw['id'] ?? $anchor->ghl_conversation_id;

            $live = $this->parser->conversationFromSearchApi($raw);

            if (blank($live->contactName) && blank($anchor->contact_name) && blank($live->contactEmail) && blank($anchor->contact_email) && filled($anchor->contact_id)) {
                $this->conversations->contactDetails($anchor);
            }

            return $this->withStoredIdentity($live, $anchor);
        } catch (Throwable $e) {
            Log::warning('GHL conversation refresh failed; using the stored data', [
                'conversation_id' => $anchor->ghl_conversation_id,
                'message' => $e->getMessage(),
            ]);

            return new ParsedGhlConversationData(
                ghlConversationId: (string) $anchor->ghl_conversation_id,
                ghlLocationId: $anchor->ghl_location_id,
                contactId: $anchor->contact_id,
                contactName: $anchor->contact_name,
                contactEmail: $anchor->contact_email,
                contactPhone: $anchor->contact_phone,
                subject: $anchor->subject,
                channel: $anchor->channel,
                unreadCount: $anchor->is_read ? 0 : 1,
                lastActivityAt: $anchor->updated_at,
            );
        }
    }

    /**
     * The live data of a conversation, with every value GHL left empty taken
     * from the anchor.
     */
    private function withStoredIdentity(ParsedGhlConversationData $live, Conversation $anchor): ParsedGhlConversationData
    {
        return new ParsedGhlConversationData(
            ghlConversationId: $live->ghlConversationId,
            ghlLocationId: $live->ghlLocationId ?: $anchor->ghl_location_id,
            contactId: $live->contactId ?: $anchor->contact_id,
            contactName: $live->contactName ?: $anchor->contact_name,
            contactEmail: $live->contactEmail ?: $anchor->contact_email,
            contactPhone: $live->contactPhone ?: $anchor->contact_phone,
            subject: $live->subject ?: $anchor->subject,
            channel: $live->channel ?: $anchor->channel,
            unreadCount: $live->unreadCount,
            lastActivityAt: $live->lastActivityAt ?? $anchor->updated_at,
            starred: $live->starred,
            lastMessageDirection: $live->lastMessageDirection,
        );
    }

    /**
     * @param  array<int, string>  $ids
     * @return Collection<string, Conversation>
     */
    private function anchorsFor(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }

        return Conversation::query()
            ->whereIn('ghl_conversation_id', $ids)
            ->withExists(['drafts as has_draft' => fn ($drafts) => $drafts->whereIn('status', [DraftStatus::Active->value, DraftStatus::Regenerated->value])])
            ->get()
            ->keyBy('ghl_conversation_id');
    }
}
