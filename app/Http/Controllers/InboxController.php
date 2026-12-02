<?php

namespace App\Http\Controllers;

use App\DataTransferObjects\GhlConversationListItem;
use App\Enums\ConversationStatus;
use App\Http\Controllers\Concerns\AuthorizesConversationAccess;
use App\Http\Requests\BulkConversationActionRequest;
use App\Http\Requests\UpdateConversationStatusRequest;
use App\Models\Conversation;
use App\Models\Escalation;
use App\Models\Message;
use App\Services\Ghl\GoHighLevelApiService;
use App\Services\Inbox\GhlInboxListService;
use App\Services\Inbox\InboxConversationService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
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
        $sort = array_key_exists((string) $request->query('sort'), GhlInboxListService::SORTS) ? (string) $request->query('sort') : GhlInboxListService::DEFAULT_SORT;
        $search = trim((string) $request->query('q', ''));
        $conversationId = trim((string) $request->query('conversation', ''));

        if ($request->expectsJson() && $conversationId !== '') {
            return $this->openedConversationJson($conversationId);
        }

        $result = $this->ghlConfigured()
            ? $this->list->list($filter, $search, $request->string('startAfterDate')->toString(), $request->string('startAfter')->toString(), $sort)
            : ['items' => collect(), 'nextCursor' => null, 'localPaginator' => null, 'error' => false];

        if ($request->expectsJson()) {
            return response()->json($this->listPayload($result));
        }

        return view('inbox.index', array_merge($result, [
            'filter' => $filter,
            'sort' => $sort,
            'search' => $search,
            'ghlConfigured' => $this->ghlConfigured(),
            'ghlError' => $result['error'],
            'tabs' => $this->tabs(),
            'escalationTypes' => $this->escalationTypesFor($request),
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
     * The profile panel of a conversation: the contact and the payments, which
     * take several GHL calls, so the page asks for them after the thread shows.
     */
    public function profile(string $conversation): JsonResponse
    {
        $anchor = $this->anchorOrFail($conversation);

        return response()->json([
            'conversation_id' => $anchor->ghl_conversation_id,
            'ai_panel_html' => view('inbox.components.info-panel', [
                'conversation' => $anchor,
                'contactDetails' => $this->conversations->contactDetails($anchor),
                'paymentHistory' => $this->conversations->paymentHistory($anchor),
            ])->render(),
        ]);
    }

    /**
     * The next older page of the thread, asked for while the agent scrolls up: a few bubbles (with their day
     * separators) and the cursor of the page after it.
     */
    public function older(Request $request, string $conversation): JsonResponse
    {
        $before = trim((string) $request->query('before', ''));

        if ($before === '') {
            return response()->json(['success' => false, 'message' => 'Cursor pesan tidak ada.'], 422);
        }

        try {
            $anchor = $this->conversations->resolveAnchor($conversation);
        } catch (Throwable) {
            return response()->json(['success' => false, 'message' => self::LOAD_ERROR], 502);
        }

        $this->authorizeConversation($anchor);

        $messages = $this->conversations->messagesPage($anchor, $before);
        $status = $this->conversations->threadStatus();

        if ($status['failed_page']) {
            return response()->json(['success' => false, 'message' => 'Pesan yang lebih lama belum berhasil dimuat. Coba lagi.'], 502);
        }

        return response()->json([
            'html' => view('inbox.components.thread-messages', ['messages' => $messages, 'markLast' => false, 'conversation' => $anchor])->render(),
            'next_cursor' => $status['next_cursor'],
            'count' => $messages->count(),
        ]);
    }

    /**
     * Server-Sent Events: pushes the list ("list") and the new messages of the open conversation ("messages")
     * whenever they change, for about `inbox.stream_seconds`, then asks the browser to reconnect ("reconnect").
     * GHL has no push for this page, so the server checks GHL every few seconds on behalf of the browser, which
     * replaces the requests the browser made every few seconds.
     */
    public function stream(Request $request): StreamedResponse|Response
    {
        if (! $this->ghlConfigured()) {
            return response()->noContent();
        }

        $filter = in_array($request->query('filter'), GhlInboxListService::FILTERS, true) ? (string) $request->query('filter') : 'all';
        $sort = array_key_exists((string) $request->query('sort'), GhlInboxListService::SORTS) ? (string) $request->query('sort') : GhlInboxListService::DEFAULT_SORT;
        $search = trim((string) $request->query('q', ''));
        $conversationId = trim((string) $request->query('conversation', ''));
        $since = $request->integer('since') > 0 ? $request->integer('since') : null;
        $anchor = null;

        if ($conversationId !== '') {
            try {
                $anchor = $this->conversations->resolveAnchor($conversationId);
            } catch (Throwable) {
                $anchor = null;
            }

            if ($anchor !== null) {
                $this->authorizeConversation($anchor);
            }
        }

        // The session is only needed to know who asks; do not hold it while the stream stays open.
        $request->session()->save();

        return response()->stream(function () use ($filter, $sort, $search, $anchor, $since): void {
            ignore_user_abort(false);
            set_time_limit(0);

            // Output buffering (php.ini `output_buffering`) would hold the events back; the test runner keeps its own buffer.
            while (! app()->runningUnitTests() && ob_get_level() > 0) {
                ob_end_flush();
            }

            echo "retry: 2000\n\n";
            flush();

            $started = time();
            $listHash = null;
            $sent = [];

            while (time() - $started < (int) config('inbox.stream_seconds') && ! connection_aborted()) {
                try {
                    $result = $this->list->list($filter, $search, null, null, $sort);
                    $payload = $this->listPayload($result);
                    $hash = md5((string) json_encode($payload['items']));

                    if (! $result['error'] && $hash !== $listHash) {
                        $listHash = $hash;
                        $this->sendEvent('list', $payload);
                    }

                    if ($anchor !== null) {
                        $messages = $this->conversations->messages($anchor, $since, 1)
                            ->reject(fn (Message $message): bool => isset($sent[$message->ghl_message_id]));

                        if ($messages->isNotEmpty()) {
                            foreach ($messages as $message) {
                                $sent[$message->ghl_message_id] = true;
                                $since = max((int) $since, (int) $message->sent_at?->getTimestamp());
                            }

                            $this->sendEvent('messages', [
                                'conversation' => $anchor->ghl_conversation_id,
                                'messages' => $this->messagesPayload($anchor, $messages),
                            ]);
                        }
                    }
                } catch (Throwable $e) {
                    Log::warning('Inbox stream tick failed', ['message' => $e->getMessage()]);
                }

                echo ": ping\n\n";
                flush();
                sleep(max(1, (int) config('inbox.stream_tick_seconds')));
            }

            $this->sendEvent('reconnect', []);
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-store',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'keep-alive',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function sendEvent(string $event, array $data): void
    {
        echo "event: {$event}\ndata: ".json_encode($data)."\n\n";
        flush();
    }

    /**
     * The rows of a list result in the shape polling and the stream both send.
     *
     * @param  array<string, mixed>  $result
     * @return array{items: array<int, array<string, mixed>>, nextCursor: mixed}
     */
    private function listPayload(array $result): array
    {
        return [
            'items' => $result['items']->map(fn (GhlConversationListItem $item): array => [
                'id' => $item->ghlConversationId,
                'is_read' => $item->isRead,
                'html' => view('inbox.components.conversation-item', ['item' => $item->toArray()])->render(),
            ])->values()->all(),
            'nextCursor' => $result['nextCursor'],
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Message>  $messages
     * @return array<int, array{id: string, html: string}>
     */
    private function messagesPayload(Conversation $anchor, $messages): array
    {
        return $messages->map(fn (Message $message): array => [
            'id' => $message->ghl_message_id,
            'html' => view('inbox.components.message-bubble', ['message' => $message, 'isLastMessage' => true, 'conversation' => $anchor])->render(),
        ])->values()->all();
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
            $messages = $this->conversations->messages($anchor, $since, 1);
        } catch (Throwable) {
            return response()->json(['success' => false, 'message' => 'Unable to load messages from GHL.'], 502);
        }

        return response()->json([
            'success' => true,
            'messages' => $this->messagesPayload($anchor, $messages),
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
     * starred or unstarred, or delete them, in one request.
     */
    public function bulk(BulkConversationActionRequest $request): JsonResponse
    {
        if ($request->validated('action') === 'delete') {
            return response()->json($this->deleteConversations($request->validated('ids')));
        }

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

            if (array_key_exists('is_read', $changes)) {
                $this->syncReadToGhl($anchor, $changes['is_read']);
            }

            if (array_key_exists('is_starred', $changes)) {
                $this->syncToGhl($anchor, ['starred' => $changes['is_starred']]);
            }
        }

        return response()->json(['updated' => $anchors->count(), 'failed' => $failed]);
    }

    /**
     * Deletes the conversations in GHL and then their local anchor (which
     * removes the local messages, drafts, analysis, case and escalations with
     * it). A conversation GHL no longer has (404) counts as deleted; any other
     * failure leaves both sides untouched and counts as failed.
     *
     * @param  array<int, string>  $ids
     * @return array{updated: int, failed: int}
     */
    private function deleteConversations(array $ids): array
    {
        $deleted = 0;
        $failed = 0;

        foreach ($ids as $id) {
            $anchor = Conversation::query()->where('ghl_conversation_id', $id)->first();

            if ($anchor !== null) {
                $this->authorizeConversation($anchor);
            }

            try {
                $this->api->deleteConversation($id);
            } catch (Throwable $e) {
                if (! ($e instanceof RequestException && $e->response->status() === 404)) {
                    Log::warning('GHL conversation could not be deleted', ['conversation_id' => $id, 'message' => $e->getMessage()]);
                    $failed++;

                    continue;
                }
            }

            $anchor?->delete();
            $deleted++;
        }

        return ['updated' => $deleted, 'failed' => $failed];
    }

    /**
     * Tells GHL the read state the agent set, as GHL itself does when a
     * conversation is opened (`unreadCount` 0 = read, 1 = unread). GHL being
     * unreachable never blocks the agent: the local flag stays and the failure
     * is logged. The cached unread total is dropped so the tab badge follows.
     */
    private function syncReadToGhl(Conversation $anchor, bool $isRead): void
    {
        $this->syncToGhl($anchor, ['unreadCount' => $isRead ? 0 : 1]);
    }

    /**
     * Sends a state the agent set (read or star) to GHL so both show the same; failures never block the agent.
     *
     * @param  array<string, mixed>  $payload
     */
    private function syncToGhl(Conversation $anchor, array $payload): void
    {
        if (! $this->ghlConfigured() || blank($anchor->ghl_conversation_id)) {
            return;
        }

        try {
            $this->api->updateConversation((string) $anchor->ghl_conversation_id, $payload);

            if (array_key_exists('unreadCount', $payload)) {
                Cache::forget('ghl_unread_conversations_total');
            }
        } catch (Throwable $e) {
            Log::warning('GHL conversation could not be updated', ['conversation_id' => $anchor->ghl_conversation_id, 'message' => $e->getMessage()]);
        }
    }

    public function toggleStar(string $conversation): JsonResponse
    {
        $anchor = $this->anchorOrFail($conversation);

        $anchor->update(['is_starred' => ! $anchor->is_starred]);
        $this->syncToGhl($anchor, ['starred' => $anchor->is_starred]);

        return response()->json(['is_starred' => $anchor->is_starred]);
    }

    public function toggleRead(string $conversation): JsonResponse
    {
        $anchor = $this->anchorOrFail($conversation);

        $anchor->update(['is_read' => ! $anchor->is_read]);
        $this->syncReadToGhl($anchor, $anchor->is_read);

        return response()->json(['is_read' => $anchor->is_read]);
    }

    /**
     * Enabled escalation templates the user may open from the inbox.
     *
     * @return Collection<int, Escalation>
     */
    private function escalationTypesFor(Request $request): Collection
    {
        return $request->user()?->can('manage escalations')
            ? Escalation::query()->enabled()->ordered()->withCount(['escalationCases as active_cases_count' => fn ($query) => $query->active()])->get()
            : collect();
    }

    private function openedConversationJson(string $conversationId): JsonResponse
    {
        $data = $this->activeConversationData($conversationId);

        if ($data === null || isset($data['error'])) {
            return response()->json(['message' => self::LOAD_ERROR], 502);
        }

        return response()->json([
            'thread_html' => view('inbox.components.thread', $data)->render(),
            'ai_panel_html' => view('inbox.components.info-panel-loading', $data)->render(),
            'conversation_id' => $data['conversation']->ghl_conversation_id,
            'is_read' => $data['conversation']->is_read,
        ]);
    }

    /**
     * Opening a conversation creates its anchor (it does NOT mark it read: only a
     * reply or the read mark of the agent does) and loads the newest messages live from GHL. The
     * contact and the payments are slow and not needed to read the thread, so
     * the profile panel loads them afterwards through `profile()`.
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

        // GHL's single-conversation answer has no contact name: take it once from the contact (it is stored on the anchor).
        if (blank($anchor->contact_name) && filled($anchor->contact_id)) {
            $this->conversations->contactDetails($anchor);
        }

        return [
            'conversation' => $anchor,
            'messages' => $this->conversations->messagesPage($anchor),
            'threadStatus' => $this->conversations->threadStatus(),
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
