<?php

namespace App\Http\Controllers;

use App\Exceptions\UnfinishedEscalationExists;
use App\Http\Controllers\Concerns\AuthorizesConversationAccess;
use App\Models\Escalation;
use App\Models\EscalationPlaceholder;
use App\Services\Escalation\EscalationCaseService;
use App\Services\Escalation\EscalationPlaceholderRegistry;
use App\Services\Inbox\InboxConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

/**
 * Opens an escalation case from the thread: the agent confirms the reason and the problem details
 * (usually the AI summary of T7, edited or not). The only place a case is created.
 */
class EscalationConfirmController extends Controller
{
    use AuthorizesConversationAccess;

    public const UNKNOWN_TEAM_MESSAGE = 'Tim pada template eskalasi ini tidak dikenal. Perbaiki tim template tersebut di "Template Eskalasi".';

    public function __construct(
        private InboxConversationService $conversations,
        private EscalationCaseService $cases,
        private EscalationPlaceholderRegistry $placeholders,
    ) {}

    public function __invoke(Request $request, string $conversation): JsonResponse
    {
        $data = $request->validate([
            'escalation' => ['required', 'string'],
            'reason' => ['required', 'string', 'max:5000'],
            'reason_id' => ['nullable', 'string', 'max:5000'],
            'problem_details' => ['required', 'string', 'max:10000'],
            'problem_details_id' => ['nullable', 'string', 'max:10000'],
            'product' => ['nullable', 'string', 'max:255'],
            'placeholder_values' => ['nullable', 'array', 'max:30'],
            'placeholder_values.*' => ['nullable', 'string', 'max:5000'],
        ]);

        $type = Escalation::query()->enabled()->where('key', $data['escalation'])->first();

        if ($type === null) {
            return response()->json(['success' => false, 'message' => 'Template eskalasi tidak ditemukan atau nonaktif.'], 404);
        }

        $data['placeholder_values'] = array_intersect_key(
            (array) ($data['placeholder_values'] ?? []),
            $this->placeholders->ai()->except(EscalationPlaceholder::CORE_AI_KEYS)->all(),
        );

        try {
            $anchor = $this->conversations->resolveAnchor($conversation);
        } catch (Throwable) {
            return response()->json(['success' => false, 'message' => 'Percakapan tidak dapat dimuat dari GoHighLevel.'], 502);
        }

        $this->authorizeConversation($anchor);

        try {
            $case = $this->cases->open($anchor, $type, $data, $request->user());
        } catch (UnfinishedEscalationExists $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'case_id' => $e->existing->id,
                'escalation_url' => route('escalations.show', $e->existing),
            ], 409);
        } catch (InvalidArgumentException) {
            return response()->json(['success' => false, 'message' => self::UNKNOWN_TEAM_MESSAGE], 422);
        }

        return response()->json(['success' => true, 'case_id' => $case->id, 'escalation_url' => route('escalations.show', $case)]);
    }
}
