<?php

namespace App\Http\Controllers;

use App\Exceptions\EscalationSummaryException;
use App\Http\Controllers\Concerns\AuthorizesConversationAccess;
use App\Models\Escalation;
use App\Services\Escalation\EscalationSummaryService;
use App\Services\Escalation\EscalationTextRenderer;
use App\Services\Inbox\InboxConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * The AI summary (reason and problem details) of a whole conversation for the
 * escalation type an agent picked in the escalation modal of the thread header.
 */
class EscalationSummaryController extends Controller
{
    use AuthorizesConversationAccess;

    public function __construct(
        private InboxConversationService $conversations,
        private EscalationSummaryService $summaries,
        private EscalationTextRenderer $renderer,
    ) {}

    public function __invoke(Request $request, string $conversation): JsonResponse
    {
        $validated = $request->validate(['escalation' => ['required', 'string']]);

        $escalation = Escalation::query()->where('enabled', true)->where('key', $validated['escalation'])->first();

        if ($escalation === null) {
            return response()->json(['success' => false, 'message' => 'Template eskalasi tidak ditemukan atau nonaktif.'], 404);
        }

        try {
            $anchor = $this->conversations->resolveAnchor($conversation);
        } catch (Throwable) {
            return response()->json(['success' => false, 'message' => 'Percakapan tidak dapat dimuat dari GoHighLevel.'], 502);
        }

        $this->authorizeConversation($anchor);

        // A long conversation takes several GHL pages and then one AI call.
        set_time_limit(180);

        try {
            $summary = $this->summaries->summarize($anchor, $escalation);
            $texts = $this->renderer->texts($escalation, $this->renderer->dataForSummary($anchor, $escalation, $summary, $request->user()));

            return response()->json(['success' => true] + $summary + ['texts' => $texts]);
        } catch (EscalationSummaryException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->status);
        }
    }
}
