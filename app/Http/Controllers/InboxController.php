<?php

namespace App\Http\Controllers;

use App\DataTransferObjects\GhlConversationListItem;
use App\Enums\ConversationStatus;
use App\Http\Controllers\Concerns\AuthorizesConversationAccess;
use App\Http\Requests\BulkConversationActionRequest;
use App\Http\Requests\UpdateConversationStatusRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\Ghl\GoHighLevelApiService;
use App\Services\Inbox\GhlInboxListService;
use App\Services\Inbox\InboxConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class InboxController extends Controller
{
    use AuthorizesConversationAccess;

    private const LOAD_ERROR = 'Percakapan tidak dapat dimuat dari GoHighLevel. Server sedang sibuk atau data belum tersedia.';

    public function __construct(
        private GhlInboxListService $list,
        private InboxConversationService $conversations,
        private GoHighLevelApiService $api,
    ) {}

    /**
     * One URL, three answers: the full page, the JSON of one opened
     * conversation (`?conversation=ID`) and the JSON list used by polling.
     */
    public function index(Request $request): View|JsonResponse
    {
        $filter = in_array($request->query('filter'), GhlInboxListService::FILTERS, true) ? (string) $request->query('filter') : 'all';
        $search = trim((string) $request->query('q', ''));
        $conversationId = trim((string) $request->query('conversation', ''));

        if ($request->expectsJson() && $conversationId !== '') {
            return $this->openedConversationJson($conversationId);
        }

        $result = $this->ghlConfigured()
            ? $this->list->list($filter, $search, $request->string('startAfterDate')->toString(), $request->string('startAfter')->toString())
            : ['items' => collect(), 'nextCursor' => null, 'localPaginator' => null, 'error' => false];

        if ($request->expectsJson()) {
            return response()->json([
                'items' => $result['items']->map(fn (GhlConversationListItem $item): array => [
                    'id' => $item->ghlConversationId,
                    'is_read' => $item->isRead,
                    'html' => view('inbox.components.conversation-item', ['item' => $item->toArray()])->render(),
                ])->values(),
                'nextCursor' => $result['nextCursor'],
            ]);
        }

        return view('inbox.index', array_merge($result, [
            'filter' => $filter,
            'search' => $search,
            'ghlConfigured' => $this->ghlConfigured(),
            'ghlError' => $result['error'],
            'tabs' => $this->tabs(),
            'badges' => ['unread' => $this->ghlConfigured() ? $this->list->unreadCount() : 0],
            'active' => $conversationId !== '' ? $this->activeConversationData($conversationId) : null,
        ]));
    }

    /**
     * Old permalinks (`/inbox/{id}`) all end up on the inbox with the conversation opened.
     */
    public function show(string $conversation): RedirectResponse
    {
        return redirect()->route('inbox.index', ['conversation' => $conversation]);
    }

    /**
     * Polling of the open thread: only messages not older than `since`.
     */
    public function messages(Request $request, string $conversation): JsonResponse
    {
        try {
            $anchor = $this->conversations->resolveAnchor($conversation);
        } catch (Throwable) {
            return response()->json(['success' => false, 'message' => 'Unable to load messages from GHL.'], 502);
        }

        $this->authorizeConversation($anchor);

        $since = $request->integer('since') > 0 ? $request->integer('since') : null;

        try {
            $messages = $this->conversations->messages($anchor, $since);
        } catch (Throwable) {
            return response()->json(['success' => false, 'message' => 'Unable to load messages from GHL.'], 502);
        }

        return response()->json([
            'success' => true,
            'messages' => $messages->map(fn (Message $message): array => [
                'id' => $message->ghl_message_id,
                'html' => view('inbox.components.message-bubble', ['message' => $message, 'isLastMessage' => true])->render(),
            ])->values(),
        ]);
    }

    public function updateStatus(UpdateConversationStatusRequest $request, string $conversation): RedirectResponse|JsonResponse
    {
        $anchor = $this->anchorOrFail($conversation);

        $anchor->update(['status' => ConversationStatus::from($request->validated('status'))]);

        if ($request->expectsJson()) {
            return response()->json(['status' => $anchor->status->value]);
        }

        return back()->with('success', 'Status percakapan berhasil diperbarui.');
    }

    /**
     * Select-all actions of the list: mark several conversations read, unread,
     * starred or unstarred in one request.
     */
    public function bulk(BulkConversationActionRequest $request): JsonResponse
    {
        ['anchors' => $anchors, 'failed' => $failed] = $this->conversations->anchorsFor($request->validated('ids'));

        $changes = match ($request->validated('action')) {
            'read' => ['is_read' => true],
            'unread' => ['is_read' => false],
            'star' => ['is_starred' => true],
            'unstar' => ['is_starred' => false],
        };

        foreach ($anchors as $anchor) {
            $this->authorizeConversation($anchor);
            $anchor->update($changes);
        }

        return response()->json(['updated' => $anchors->count(), 'failed' => $failed]);
    }

    /**
     * Results of the search panel of the sidebar: conversations whose contact
     * name, email or phone matches. Fewer than 2 characters give no results.
     */
    public function search(Request $request): JsonResponse
    {
        $query = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        if (mb_strlen($query) < 2) {
            return response()->json(['results' => []]);
        }

        if (! $this->ghlConfigured()) {
            return response()->json(['message' => 'GoHighLevel belum dikonfigurasi.'], 503);
        }

        $result = $this->list->list('all', $query, null, null);

        if ($result['error']) {
            return response()->json(['message' => 'Pencarian tidak dapat dimuat dari GoHighLevel. Coba lagi sebentar lagi.'], 502);
        }

        return response()->json([
            'results' => $result['items']->map(fn (GhlConversationListItem $item): array => [
                'id' => $item->ghlConversationId,
                'name' => $item->contactName ?: ($item->contactEmail ?: ($item->contactPhone ?: 'Tanpa nama')),
                'email' => $item->contactEmail,
                'phone' => $item->contactPhone,
                'preview' => $item->preview,
                'url' => route('inbox.index', ['conversation' => $item->ghlConversationId]),
            ])->values(),
        ]);
    }

    public function toggleStar(string $conversation): JsonResponse
    {
        $anchor = $this->anchorOrFail($conversation);

        $anchor->update(['is_starred' => ! $anchor->is_starred]);

        return response()->json(['is_starred' => $anchor->is_starred]);
    }

    public function toggleRead(string $conversation): JsonResponse
    {
        $anchor = $this->anchorOrFail($conversation);

        $anchor->update(['is_read' => ! $anchor->is_read]);

        return response()->json(['is_read' => $anchor->is_read]);
    }

    private function openedConversationJson(string $conversationId): JsonResponse
    {
        $data = $this->activeConversationData($conversationId);

        if ($data === null || isset($data['error'])) {
            return response()->json(['message' => self::LOAD_ERROR], 502);
        }

        return response()->json([
            'thread_html' => view('inbox.components.thread', $data)->render(),
            'ai_panel_html' => view('inbox.components.info-panel', $data)->render(),
            'conversation_id' => $data['conversation']->ghl_conversation_id,
            'is_read' => $data['conversation']->is_read,
        ]);
    }

    /**
     * Opening a conversation creates its anchor, marks it read and loads the
     * thread, the contact and the payments live from GHL.
     *
     * @return ?array<string, mixed>
     */
    private function activeConversationData(string $conversationId): ?array
    {
        if (! $this->ghlConfigured()) {
            return null;
        }

        $anchor = $this->conversations->open($conversationId);

        if ($anchor === null) {
            return ['error' => true];
        }

        $this->authorizeConversation($anchor);

        if (! $anchor->is_read) {
            $anchor->update(['is_read' => true]);
        }

        return [
            'conversation' => $anchor,
            'messages' => $this->conversations->messages($anchor),
            'contactDetails' => $this->conversations->contactDetails($anchor),
            'paymentHistory' => $this->conversations->paymentHistory($anchor),
            'statuses' => ConversationStatus::cases(),
        ];
    }

    private function anchorOrFail(string $conversation): Conversation
    {
        try {
            $anchor = $this->conversations->resolveAnchor($conversation);
        } catch (Throwable) {
            abort(502, self::LOAD_ERROR);
        }

        $this->authorizeConversation($anchor);

        return $anchor;
    }

    private function ghlConfigured(): bool
    {
        return $this->api->isConfigured();
    }

    /**
     * @return array<string, array{label: string, icon: string}>
     */
    private function tabs(): array
    {
        return [
            'unread' => ['label' => 'Unread', 'icon' => 'bx-envelope'],
            'all' => ['label' => 'All', 'icon' => 'bx-conversation'],
            'recent' => ['label' => 'Recent', 'icon' => 'bx-time-five'],
            'starred' => ['label' => 'Starred', 'icon' => 'bx-star'],
        ];
    }
}
