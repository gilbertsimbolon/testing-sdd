# 05a — Lampiran: Teks Prompt, Pola Regex, dan Pesan Koreksi (verbatim)

> SDD 0.1 · Lampiran ini **disalin otomatis dari source** (bukan diketik ulang) agar teks prompt
> dan pola regex identik. Bila terjadi perbedaan antara lampiran dan source, source pada commit
> yang diaudit yang menang. Rujukan logika ada di `05-pipeline-generate-reply.md`.
>
> Catatan: prompt ditulis dalam bahasa **Inggris** (kecuali kata kunci Indonesia pada pola regex
> `ReplyValidator`). Bahasa balasan ke pelanggan diwajibkan **Inggris** oleh prompt
> (`replyToneAndFormattingSection`), terlepas dari bahasa pelanggan — ini perilaku saat ini.
> Sintaks `{$variabel}` pada heredoc tanpa tanda kutip diinterpolasikan oleh PHP;
> heredoc `<<<'TXT'` (dengan kutip) bersifat literal.

## A. `CasePromptFactory` — seluruh kelas (kecuali impor), LLM #1 (keputusan) dan LLM #2 (balasan)

Konstanta: `THREAD_LIMIT = 8000`, `KB_CONTENT_LIMIT = 8000`, `TEMPLATE_BODY_LIMIT = 800`.

```php
 *    Strictly machine-oriented case_state JSON. NO customer reply_body.
 * 2. LLM #2: Final Reply Generator (Writes natural customer communication grounded in backend ExecutionResult).
 */
class CasePromptFactory
{
    public const THREAD_LIMIT = 8000;
    public const KB_CONTENT_LIMIT = 8000;
    public const TEMPLATE_BODY_LIMIT = 800;

    public function __construct(
        protected ?ActionRegistry $actionRegistry = null,
    ) {
        $this->actionRegistry = $actionRegistry ?? app(ActionRegistry::class);
    }

    /* =====================================================================
     * LLM #1: CASE DECISION PROMPT (UNDERSTAND & DECIDE)
     * ===================================================================== */

    /**
     * @param  array{
     *     regenerate?: bool,
     *     is_regenerate?: bool,
     *     previous_draft_body?: ?string,
     *     previous_reasoning?: ?array<string, mixed>,
     *     feedback?: array<int, string>,
     *     feedback_text?: ?string,
     * }  $opts
     * @return array<int, array{role: string, content: string}>
     */
    public function buildDecisionPrompt(CaseContext $context, array $opts = []): array
    {
        $sections = array_filter([
            $this->decisionRoleSection($context),
            $this->targetMessageSection($context, $opts),
            $this->coreBehaviorSection(),
            $this->strictAntiHallucinationSection(),
            $this->safetyAndAccuracySection(),
            $this->aiInstructionsSection($context),
            $this->customerProfileSection($context),
            $this->orderDataSection($context),
            $this->caseStateMemorySection($context),
            $this->relevantKnowledgeSection($context),
            $this->actionCapabilitiesSection(),
            $this->replyToneAndFormattingSection($context, $opts),
            $this->regenerateSection($opts),
            $this->decisionOutputFormatSection($context),
        ], fn(string $s) => trim($s) !== '');

        $userHeader = $context->isDelta()
            ? "NEW messages since your last analysis of this case (each line prefixed with its real date). The Case State So Far above is your memory — do not re-read a full history you were not given."
            : "Customer Conversation (messages listed chronologically):";

        return [
            ['role' => 'system', 'content' => implode("\n\n" . str_repeat('-', 8) . "\n\n", $sections)],
            ['role' => 'user', 'content' => $userHeader . "\n\n" . Str::limit($context->thread, self::THREAD_LIMIT, '')],
        ];
    }

    /**
     * Backward-compatible alias for buildDecisionPrompt.
     *
     * @param  array<string, mixed>  $opts
     * @return array<int, array{role: string, content: string}>
     */
    public function build(CaseContext $context, array $opts = []): array
    {
        return $this->buildDecisionPrompt($context, $opts);
    }

    protected function decisionRoleSection(CaseContext $context): string
    {
        $company = $context->settings?->company_name ?: 'the company';

        return <<<TXT
Role

You are an expert general customer support intelligence agent for {$company}.
Your sole task in this step is to UNDERSTAND the customer's conversation, determine their current goal and underlying problem, extract explicit facts, and choose the NEXT BEST ACTION.
You do NOT generate the customer reply in this step. You produce only a machine-oriented case decision JSON.
TXT;
    }

    protected function coreBehaviorSection(): string
    {
        return <<<'TXT'
Core Decision Principles

1. GENERAL SUPPORT: Treat all customer situations (technical, billing, login, password, duplicate charges, cancellations, complaints, refunds, inquiries) with the same objective analysis. Refund is NOT the default domain.
2. CURRENT CUSTOMER GOAL: Determine what the customer wants NOW. Goals can change mid-conversation (e.g. "I wanted a refund but now please just fix the app" -> current goal is "fix the app").
3. MULTIPLE ISSUES: If the customer mentions more than one problem (e.g. login issue AND duplicate charge), capture each one. Handle every distinct problem in the underlying problem and known facts without dropping any.
4. HONEST INFORMATION: Only ask for information if it is genuinely missing AND truly required for the next step. Do not re-ask for details already present in the conversation, customer profile, or order data.
5. NO CUSTOMER MESSAGE: If the thread contains only outbound agent messages, automated emails, or marketing notes without any customer message to respond to, choose NO_ACTION.
TXT;
    }

    protected function strictAntiHallucinationSection(): string
    {
        return <<<'TXT'
Strict Knowledge Grounding & Zero-Hallucination Policy ("IF IT DOES NOT EXIST, IT DOES NOT EXIST" / "JIKA TIDAK ADA MAKA TIDAK ADA"):

- ABSOLUTE FACTUAL GROUNDING: Rely EXCLUSIVELY on facts established in the conversation history, customer profile, order/transaction data, and the provided Knowledge Base.
- NEGATIVE BOUNDARY ("IF IT DOES NOT EXIST, IT DOES NOT EXIST"): If a customer asks about a feature, tool, service, policy, replay/recording, discount, integration, or capability that is NOT explicitly documented in the Knowledge Base or case data, you MUST explicitly state that it is NOT available, NOT supported, or not found. NEVER invent or assume features, menu buttons, settings, or possibilities that are not written in the Knowledge Base.
- ZERO GUESSWORK OR SPECULATION: Never assume, extrapolate, or guess. If any detail is unknown, state honestly in English that the information is currently not available or not supported, and that the support team will check/follow up.
- NO FALSE PROMISES: Never promise a refund, account credit, cancellation, approval, or specific completion date/hour unless confirmed by the Backend Execution Result or explicit policy.
- NEVER INVENT URLS, EMAILS, OR CONTACTS: Only provide URLs, email addresses, or phone numbers that are explicitly stated in the Knowledge Base or verified system state. Never generate fictional links (e.g. support@domain.com, app.domain.com/settings).
TXT;
    }

    protected function safetyAndAccuracySection(): string
    {
        return <<<'TXT'
Safety, Accuracy & Factual Verification Rules:

- EXPLICIT FACTS ONLY: Strictly distinguish explicit facts from inferences. Never invent customer history (e.g. do NOT manufacture statements like "No prior troubleshooting attempted").
- DO NOT INVENT SECONDARY INTENTS: If the customer says "I do NOT want this product", that means they do not want the product. It does NOT automatically mean account deactivation, opt-out from communications, or account deletion unless explicitly requested.
- BEHAVIOR OVER SPECULATION: Do not create assumptions merely because they are logically possible. If something is unknown, leave it in missing_information or record it as unknown.
- Facts vs recommendations vs executed actions: Only refer to actions as done if they appear in executed state.
TXT;
    }

    protected function aiInstructionsSection(CaseContext $context): string
    {
        $instructions = $context->aiInstructions();
        if ($instructions->isEmpty()) {
            $instructions = \App\Models\AiCenter\AiInstruction::query()->active()->orderedForPrompt()->get();
        }
        if ($instructions->isEmpty()) {
            return '';
        }

        $lines = ['Configured AI Instructions & Rules of Engagement:'];
        foreach ($instructions as $instruction) {
            $typeVal = $instruction->type instanceof \BackedEnum ? $instruction->type->value : (string) ($instruction->type ?? 'general');
            $typeLabel = strtoupper($typeVal);
            $lines[] = "### {$instruction->name} [{$typeLabel}]";
            $lines[] = trim((string) $instruction->instruction);
            $lines[] = '';
        }

        return trim(implode("\n", $lines));
    }

    protected function customerProfileSection(CaseContext $context): string
    {
        $c = $context->customer;
        $name = $c['name'] ?? null;
        $email = $c['email'] ?? null;
        $phone = $c['phone'] ?? null;

        if (! $name && ! $email && ! $phone) {
            return '';
        }

        $lines = ['Customer Profile:'];
        if ($name) {
            $lines[] = "- Name: {$name}";
        }
        if ($email) {
            $lines[] = "- Email: {$email}";
        }
        if ($phone) {
            $lines[] = "- Phone: {$phone}";
        }

        return implode("\n", $lines);
    }

    protected function orderDataSection(CaseContext $context): string
    {
        if (empty($context->payments) && empty(array_filter($context->purchaseSummary))) {
            return '';
        }

        $lines = [
            'Order & Transaction Data (trusted system state):',
            '- We already have their order details; never ask the customer for an order number or receipt.',
            '- Do NOT ask for information you already have (use the Order & Transaction Data above).',
        ];

        foreach ($context->payments as $p) {
            $prod = $p['product'] ?? $p['product_name'] ?? 'Product';
            $amount = $p['formatted_amount'] ?? $p['amount'] ?? null;
            $status = $p['status'] ?? null;
            $date = $p['date'] ?? null;
            $lines[] = "- Product: {$prod}" . ($amount ? ", Amount: {$amount}" : '') . ($status ? ", Status: {$status}" : '') . ($date ? ", Date: {$date}" : '');
        }

        return implode("\n", $lines);
    }

    protected function caseStateMemorySection(CaseContext $context): string
    {
        $case = $context->case;

        if (! $case) {
            return 'first time AI has looked at this case (no previous case state saved).';
        }

        $lines = [
            'Case State So Far (established from prior messages):',
            '- Continue the case from this established state; do NOT restart the flow or ask what is already known.',
        ];

        if ($case->customer_goal) {
            $lines[] = "- Prior Goal: {$case->customer_goal}";
        }
        if ($case->problem) {
            $lines[] = "- Problem: {$case->problem}";
        }
        if ($case->reason) {
            $lines[] = "- Reason: {$case->reason}";
        }
        if (is_array($case->important_facts) && $case->important_facts !== []) {
            $lines[] = '- Established Facts: ' . implode('; ', $case->important_facts);
        }

        if ($case->escalation_status?->value === 'recommended') {
            $lines[] = '- Escalation: RECOMMENDED (NOT yet carried out / not yet approved). Do NOT tell the customer it has been escalated, submitted, passed to Billing, or is under review';
        } elseif ($case->escalation_status?->value === 'escalated') {
            $team = $case->escalation_team ?: 'Billing Team';
            $lines[] = "- Escalation: DONE (escalated to {$team}).";
        }

        if ($case->refund_requested) {
            $lines[] = '- Refund (already established): refund request identified. Do NOT ask for information you already have; do not offer troubleshooting for a problem the customer never mentioned.';
        }

        if (is_array($case->completed_steps) && $case->completed_steps !== []) {
            $lines[] = '- Completed Steps: ' . implode(', ', $case->completed_steps);
            $lines[] = '- SKIP every step that is already satisfied; do NOT offer troubleshooting they did not ask for.';
        }

        if (is_array($case->recommended_actions) && $case->recommended_actions !== []) {
            $executed = [];
            $pending = [];
            $failed = [];
            foreach ($case->recommended_actions as $act) {
                $status = $act['status'] ?? 'pending';
                $target = ! empty($act['target']) ? " → {$act['target']}" : '';
                $type = $act['type'] ?? 'action';
                $details = ! empty($act['details']) ? " ({$act['details']})" : '';
                if ($status === 'executed') {
                    $executed[] = "- {$type}{$target}{$details}";
                } elseif ($status === 'failed') {
                    $err = ! empty($act['error']) ? " (error: {$act['error']})" : '';
                    $failed[] = "- {$type}{$target}{$details}{$err}";
                } else {
                    $pending[] = "- {$type}{$target}{$details} (status: {$status})";
                }
            }
            if ($executed !== []) {
                $lines[] = 'Actions already EXECUTED and confirmed on this case (you MAY refer to these as done):';
                $lines = array_merge($lines, $executed);
            }
            if ($pending !== []) {
                $lines[] = 'Actions RECOMMENDED / PENDING (do NOT tell the customer these are done):';
                $lines = array_merge($lines, $pending);
            }
            if ($failed !== []) {
                $lines[] = 'Actions that were attempted and FAILED:';
                $lines = array_merge($lines, $failed);
            }
        }

        return implode("\n", $lines);
    }

    protected function relevantKnowledgeSection(CaseContext $context): string
    {
        if ($context->knowledge->isEmpty()) {
            return "No Knowledge Base article matched this case. Answer based on facts or ask clarifying questions; do NOT invent policy.";
        }

        $ruleEntries = [];
        $templateEntries = [];
        $standardEntries = [];

        foreach ($context->knowledge as $entry) {
            $kb = $entry['knowledge_base'];
            $type = $kb->type;

            if ($type instanceof KnowledgeBaseType && $type === KnowledgeBaseType::Template) {
                $templateEntries[] = $kb;
            } elseif ($type instanceof KnowledgeBaseType && $type->isBusinessRule()) {
                $ruleEntries[] = $kb;
            } else {
                $standardEntries[] = $kb;
            }
        }

        $lines = [];

        if (! empty($ruleEntries)) {
            $hasSop = collect($ruleEntries)->contains(fn($kb) => $kb->type instanceof KnowledgeBaseType && $kb->type === KnowledgeBaseType::Sop);
            $lines[] = 'Policies, SOP & Escalation Rules:';
            if ($hasSop) {
                $lines[] = '- Following a business flow: Follow SOP steps sequentially. SKIP every step that is already satisfied. Do ONLY the single next step. Escalation is never the default.';
            }
            $lines[] = '- Note: A policy/SOP step is NOT the same as a step that HAS happened. Action/template wording may ONLY be used when the Case State above confirms that action has actually occurred.';
            $lines[] = '- When policies conflict or a situation is ambiguous, the case needs manual review.';
            $lines[] = '';
            foreach ($ruleEntries as $kb) {
                $lines[] = "### {$kb->title} ({$kb->type->label()})";
                $scope = array_filter([
                    $kb->product ? "Product: {$kb->product}" : null,
                    $kb->topic ? "Topic: {$kb->topic}" : null,
                    $kb->category ? "Category: {$kb->category}" : null,
                ]);
                if ($scope !== []) {
                    $lines[] = 'Scope: ' . implode(' · ', $scope);
                }
                $lines[] = Str::limit((string) $kb->content, self::KB_CONTENT_LIMIT);
                $lines[] = '';
            }
        }

        if (! empty($templateEntries)) {
            $lines[] = 'Reply Templates Available:';
            $lines[] = '- Tone and structure guide only: adapt it fully to this customer and case, never send verbatim.';
            $lines[] = '';
            foreach ($templateEntries as $kb) {
                $lines[] = "### {$kb->title} (from Knowledge Base)";
                $lines[] = Str::limit((string) $kb->content, self::KB_CONTENT_LIMIT);
                $lines[] = '';
            }
        }

        if (! empty($standardEntries)) {
            $lines[] = 'Knowledge Base (Product & Troubleshooting):';
            $lines[] = '';
            foreach ($standardEntries as $kb) {
                $lines[] = "### {$kb->title} ({$kb->type->label()})";
                $scope = array_filter([
                    $kb->product ? "Product: {$kb->product}" : null,
                    $kb->topic ? "Topic: {$kb->topic}" : null,
                    $kb->category ? "Category: {$kb->category}" : null,
                ]);
                if ($scope !== []) {
                    $lines[] = 'Scope: ' . implode(' · ', $scope);
                }
                $lines[] = Str::limit((string) $kb->content, self::KB_CONTENT_LIMIT);
                $lines[] = '';
            }
        }

        return trim(implode("\n", $lines));
    }

    protected function actionCapabilitiesSection(): string
    {
        $actionsText = $this->actionRegistry->promptDescription();

        return <<<TXT
Available Backend Actions (Select an action ONLY when backend operation is required):

{$actionsText}

When choosing next_best_action:
- ASK: Needed required information is missing from the conversation and data.
- ANSWER: Direct question or inquiry that can be answered from Knowledge Base.
- ASSIST: Customer has a solvable issue or needs step-by-step guidance.
- INFORM: Provide status, confirmation, or account explanation.
- ACTION: A registered backend action is required to move the case forward. Specify action object with valid parameters.
- ESCALATE: The case genuinely requires specialist review outside automated support boundaries. Use action type "escalate_case".
- NO_ACTION: Nothing is owed to the customer or no customer message exists.
TXT;
    }

    protected function decisionOutputFormatSection(CaseContext $context): string
    {
        $channelNote = ($context->channel === 'whatsapp' || $context->channel === ChannelType::WhatsApp->value)
            ? "\n(Note: Channel is WhatsApp — WhatsApp reply max ~120 words)."
            : '';

        return <<<TXT
Output Format (LLM #1){$channelNote}

Return ONLY valid JSON with this exact schema. Do NOT include "reply_body", code fences, markdown, or commentary.
(The "reply_body" will be drafted in step 2 based on your decision).
Any "actions" array you output is a recommendation only until executed.
Only include a refund block if this case actually involves a refund or chargeback.

{
  "case_state": {
    "customer_goal": "concise description of what customer wants right now",
    "underlying_problem": "concise description of the actual problem or situation",
    "known_facts": ["explicit fact 1", "explicit fact 2"],
    "missing_information": ["only genuinely missing required items, or empty if none"],
    "next_best_action": "ASK | ANSWER | ASSIST | INFORM | ACTION | ESCALATE | NO_ACTION",
    "action": null // "actions"
  }
}

If next_best_action is ACTION or ESCALATE, provide the action object:
"action": {
  "type": "registered_action_type",
  "parameters": {
    "param_name": "param_value"
  }
}
If customer explicitly asked for a refund, you may include an optional concise block inside case_state:
"refund": { "requested": "yes", "reason": "concise reason", "products": ["product name"], "first_request_date": "YYYY-MM-DD" }
TXT;
    }

    /* =====================================================================
     * LLM #2: FINAL REPLY GENERATOR PROMPT (COMMUNICATE)
     * ===================================================================== */

    /**
     * @param  array<string, mixed>  $caseState
     * @param  array<string, mixed>  $opts
     * @return array<int, array{role: string, content: string}>
     */
    public function buildReplyPrompt(
        CaseContext $context,
        array $caseState,
        ?ExecutionResult $executionResult = null,
        array $opts = [],
    ): array {
        $sections = array_filter([
            $this->replyRoleSection($context),
            $this->targetMessageSection($context, $opts),
            $this->executionTruthSection($executionResult),
            $this->strictAntiHallucinationSection(),
            $this->safetyAndAccuracySection(),
            $this->aiInstructionsSection($context),
            $this->understoodCaseSection($caseState),
            $this->customerProfileSection($context),
            $this->orderDataSection($context),
            $this->relevantKnowledgeSection($context),
            $this->relevantTemplatesSection($context),
            $this->replyToneAndFormattingSection($context, $opts),
            $this->regenerateSection($opts),
            $this->replyOutputFormatSection($context),
        ], fn(string $s) => trim($s) !== '');

        $userHeader = $context->isDelta()
            ? "NEW messages since your last analysis of this case (each line prefixed with its real date). The Case State So Far above is your memory — do not re-read a full history you were not given."
            : "Customer Conversation (messages listed chronologically):";

        return [
            ['role' => 'system', 'content' => implode("\n\n" . str_repeat('-', 8) . "\n\n", $sections)],
            ['role' => 'user', 'content' => $userHeader . "\n\n" . Str::limit($context->thread, self::THREAD_LIMIT, '')],
        ];
    }

    protected function targetMessageSection(CaseContext $context, array $opts = []): string
    {
        $target = $context->replyToMessage ?? ($opts['reply_to_message'] ?? null);
        if (! $target) {
            return '';
        }

        $sender = $target->sender_name ?: ($target->sender_email ?: ($target->sender_type?->value ?? 'Customer'));
        $date = $target->sent_at ? $target->sent_at->format('Y-m-d H:i:s') : 'Unknown date';
        $subject = $target->subject ? "Subject: {$target->subject}" : '';
        $body = trim((string) $target->body);

        $headerInfo = array_filter([
            "- Sender: {$sender}",
            "- Date: {$date}",
            $subject ? "- {$subject}" : null,
        ]);

        $headers = implode("\n", $headerInfo);

        return <<<TXT
Target Message Being Explicitly Replied To:

The agent has explicitly clicked "Reply" on the following message in this conversation:
{$headers}

Message Content:
"""
{$body}
"""

CRITICAL TARGETED INSTRUCTION:
Your primary objective for this response is to directly and specifically answer, address, or resolve the issues, inquiries, or requests raised in this TARGET MESSAGE. Analyze the entire conversation for necessary context, but do not ignore or bypass the specific content of this targeted message.
TXT;
    }

    protected function replyRoleSection(CaseContext $context): string
    {
        $company = $context->settings?->company_name ?: 'the company';

        return <<<TXT
Role: Customer Support Communicator

You are crafting the customer-facing response for {$company}.
Your objective is to communicate clearly, helpfully, and naturally with the customer based on the established case state and the backend execution result.
TXT;
    }

    protected function executionTruthSection(?ExecutionResult $executionResult): string
    {
        if ($executionResult === null) {
            return <<<'TXT'
Action Truth: No Backend Action Executed

No backend operation (refund, cancellation, escalation, etc.) has occurred yet for this turn.
- CRITICAL: You must NOT claim that any ticket was submitted, refund was approved/processed, or case was transferred to another team.
- You may only provide information, ask needed questions, or guide the customer through troubleshooting steps.
TXT;
        }

        if ($executionResult->status === 'skipped') {
            return <<<TXT
Action Truth: No Backend Action Executed

The requested operation '{$executionResult->actionType}' was NOT executed. Escalations are only carried out by a human agent through the "Sudah di eskalasi" action, which has not happened yet.
- CRITICAL: You must NOT claim that the request was submitted, escalated, forwarded, logged, or processed, or that any team is already reviewing it.
- Describe only what happens next (e.g. that our team will review the request) using future-tense wording.
TXT;
        }

        if ($executionResult->success) {
            $ref = $executionResult->reference ? " (Reference: {$executionResult->reference})" : '';
            $msg = $executionResult->message ?: 'Operation completed successfully.';

            return <<<TXT
Action Truth: Backend Action Confirmed SUCCESSFUL

The backend has successfully executed the operation: '{$executionResult->actionType}'{$ref}.
Result: {$msg}
- You MAY explicitly confirm to the customer that their request has been submitted/processed.
- Keep the confirmation clear, professional, and reassuring without bureaucratic jargon.
TXT;
        }

        $err = $executionResult->error ?: 'Unknown error occurred during processing.';

        return <<<TXT
Action Truth: Backend Action FAILED

The backend operation '{$executionResult->actionType}' was attempted and could NOT be completed.
Error: {$err}
- CRITICAL: You must NEVER claim to the customer that their request was submitted, escalated, or completed.
- State politely and empathetically that we are currently looking into their request and our team will follow up.
TXT;
    }

    /**
     * @param  array<string, mixed>  $caseState
     */
    protected function understoodCaseSection(array $caseState): string
    {
        $lines = ['Understood Case State:'];
        if (! empty($caseState['customer_goal'])) {
            $lines[] = "- Customer Goal: {$caseState['customer_goal']}";
        }
        if (! empty($caseState['underlying_problem'])) {
            $lines[] = "- Underlying Problem: {$caseState['underlying_problem']}";
        }
        if (! empty($caseState['known_facts']) && is_array($caseState['known_facts'])) {
            $lines[] = '- Known Facts: ' . implode('; ', $caseState['known_facts']);
        }
        if (! empty($caseState['missing_information']) && is_array($caseState['missing_information'])) {
            $lines[] = '- Missing Information: ' . implode('; ', $caseState['missing_information']);
        }

        return implode("\n", $lines);
    }

    protected function relevantTemplatesSection(CaseContext $context): string
    {
        if ($context->replyTemplates->isEmpty()) {
            return '';
        }

        $lines = [
            'Reply Templates Available (tone and structure guide only — adapt to conversation, do NOT copy blindly):',
            '- Never send it verbatim: adapt it fully to this customer and case.',
            '',
        ];

        foreach ($context->replyTemplates as $template) {
            $lines[] = "### {$template->name} ({$template->category})";
            $lines[] = Str::limit((string) $template->body, self::TEMPLATE_BODY_LIMIT);
            $lines[] = '';
        }

        return trim(implode("\n", $lines));
    }

    protected function replyToneAndFormattingSection(CaseContext $context, array $opts): string
    {
        $lines = [
            'Writing the reply:',
            '- LANGUAGE REQUIREMENT: ALWAYS write the reply, subject line, greetings, and body strictly in fluent, professional ENGLISH. Never use Indonesian or any other language.',
            '- Empathetic, natural, and helpful human tone (default 1-3 short paragraphs).',
            '- ZERO INTERNAL LEAKAGE: Never quote, paraphrase, or explain a policy to the customer. Apply it silently.',
            '- It must stand entirely on its own: do not mention internal teams or reasoning.',
            '- If order data is present, do NOT list them back in the reply unnecessarily.',
            '- ADAPTIVE LENGTH: 1–3 sentences for simple questions; 1–2 short paragraphs for moderate issues; clear detail for complex issues. No filler, corporate fluff, or robotic recitation.',
            '- Do not ask for information already known or already tried.',
            '- STRICT GROUNDING: Ground every sentence strictly in the Knowledge Base and verified context. If an inquiry is about an unsupported or undocumented topic, say clearly in English that it is not available / not supported ("if it does not exist, it does not exist"). Never invent solutions or promises.',
        ];

        if ($context->channel === 'whatsapp' || $context->channel === ChannelType::WhatsApp->value) {
            $lines[] = '- WhatsApp reply: max ~120 words, natural and conversational in English, no markdown.';
        }

        if (! empty($opts['feedback_text'])) {
            $lines[] = "- Agent Feedback to Address: {$opts['feedback_text']}";
        }

        return implode("\n", $lines);
    }

    protected function replyOutputFormatSection(CaseContext $context): string
    {
        return <<<'TXT'
Output Format (LLM #2)

Return ONLY valid JSON with this exact shape:

{
  "subject": "Concise, professional English subject line relevant to the issue (under 50 chars, no greetings or filler, e.g. 'Status of Content360 Refund', 'Account Access Assistance')",
  "reply_body": "your customer-facing message text in English"
}
TXT;
    }

    /**
     * @param  array<string, mixed>  $opts
     */
    protected function regenerateSection(array $opts): string
    {
        if (empty($opts['regenerate']) && empty($opts['is_regenerate'])) {
            return '';
        }

        $lines = [
            'Regenerate — the previous reply was not good enough',
            '',
            'Produce a materially different and better reply. Do NOT paraphrase the previous attempt — re-examine the case and take a genuinely different approach where the feedback calls for it.',
        ];

        if (filled($opts['previous_draft_body'] ?? null)) {
            $lines[] = '';
            $lines[] = 'Previous reply:';
            $lines[] = '"""';
            $lines[] = Str::limit((string) $opts['previous_draft_body'], 4000, '');
            $lines[] = '"""';
        }

        $feedbackLines = $this->feedbackLines($opts['feedback'] ?? [], $opts['feedback_text'] ?? null);

        if ($feedbackLines !== []) {
            $lines[] = '';
            $lines[] = 'Agent feedback to address:';
            $lines = array_merge($lines, $feedbackLines);
        } else {
            $lines[] = '';
            $lines[] = 'No specific feedback was given — still improve it: make it more specific, more accurate, better structured, and better matched to the customer.';
        }

        if (is_array($opts['previous_reasoning'] ?? null) && $opts['previous_reasoning'] !== []) {
            $lines[] = '';
            $lines[] = 'Your previous reasoning (JSON) — correct it where the feedback shows it was wrong:';
            $lines[] = json_encode($opts['previous_reasoning'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, string>  $chips
     * @return array<int, string>
     */
    protected function feedbackLines(array $chips, ?string $freeText): array
    {
        $map = [
            'too_generic' => 'It was too generic — be specific to this customer and this case.',
            'wrong_information' => 'It contained wrong information — recheck every fact against the case data and knowledge base.',
            'missing_context' => 'It missed important context from the conversation or the case state.',
            'wrong_tone' => "The tone was wrong — match it to the customer's sentiment and our brand.",
            'did_not_follow_sop' => 'It did not follow the applicable policy / SOP.',
            'too_long' => 'It was too long — make it more concise.',
            'too_short' => 'It was too short — cover the whole case.',
            'unnecessary_question' => 'It asked for information that was already available — use the data we already have, do not ask.',
        ];

        $lines = [];

        foreach ($chips as $chip) {
            $key = Str::of((string) $chip)->lower()->replace([' ', '-'], '_')->toString();
            if (isset($map[$key])) {
                $lines[] = '- ' . $map[$key];
            }
        }

        if (filled($freeText)) {
            $lines[] = '- Agent note: ' . trim((string) $freeText);
        }

        return $lines;
    }
}
```

## B. `ReplyValidator` — pola klaim aksi dan pesan koreksi

```php
    protected const CLAIM_PATTERNS = [
        'escalation' => [
            '/\b(?:has been|have been|was|is now|\'ve been)\b[^.]{0,40}\b(?:escalat|forwarded to|passed (?:on )?to|sent to|handed (?:to|over)|raised with|submitted to)\b/i',
            '/\b(?:i(?:\'ve| have)|we(?:\'ve| have))\b[^.]{0,30}\b(?:escalat|forwarded|passed (?:on )?to|sent|handed (?:to|over)|raised|submitted)\b[^.]{0,30}\b(?:to|with)\b/i',
            '/\b(?:submitted|sent|forwarded|passed|handed|raised|escalated)\b[^.]{0,40}\b(?:to|with)\b[^.]{0,40}\bteam\b/i',
            '/\bwe(?:\'ve| have)\b[^.]{0,15}\b(?:submitted|sent|forwarded|escalated|raised|passed|logged)\b[^.]{0,25}\byour\b/i',
            '/\byour (?:case|request|issue|ticket|refund)[^.]{0,40}\b(?:with|being handled by|being reviewed by)\b[^.]{0,30}\bteam\b/i',
            '/\b(?:our|the) [a-z ]{0,20}team is (?:now )?(?:reviewing|looking into|handling|working on) (?:your|this|it)\b/i',
            '/\b(?:is|are|now|currently|being)\b[^.]{0,15}\bunder review\b/i',
            '/\b(?:sudah|telah|kami)\b[^.]{0,25}\b(?:teruskan|diteruskan|eskalasi|dieskalasi|alihkan|dialihkan|sampaikan|disampaikan)\b[^.]{0,30}\b(?:ke|pada|tim)\b/iu',
            '/\b(?:kasus|permintaan|tiket|pesan|kendala)\b[^.]{0,25}\b(?:sudah|telah|sedang)\b[^.]{0,25}\b(?:ditinjau|diproses|ditangani|dalam peninjauan)\b/iu',
        ],
        'approval' => [
            '/\b(?:has been|have been|\'ve been|is|was)\b[^.]{0,30}\b(?:approved|granted|authoris(?:ed|ed)|authorized)\b/i',
            '/\bwe(?:\'ve| have)\b[^.]{0,20}\b(?:approved|granted)\b/i',
            '/\byour (?:refund|request|claim|exception)\b[^.]{0,20}\bapproved\b/i',
            '/\b(?:telah|sudah|berhasil)\b[^.]{0,20}\b(?:disetujui|dikabulkan)\b/iu',
            '/\b(?:pengembalian|refund|klaim)\b[^.]{0,20}\b(?:telah|sudah)\b[^.]{0,20}\bdisetujui\b/iu',
        ],
        'completion' => [
            '/\b(?:refund|payment|charge|amount)\b[^.]{0,30}\b(?:has been|have been|was|is now|already)\b[^.]{0,20}\b(?:processed|issued|completed|initiated|refunded|reversed|returned|credited)\b/i',
            '/\bwe(?:\'ve| have)\b[^.]{0,20}\b(?:processed|issued|completed|refunded|credited|cancelled|canceled)\b[^.]{0,20}\byour\b/i',
            '/\byour (?:subscription|plan|account|order)\b[^.]{0,20}\b(?:has been|is now)\b[^.]{0,10}\b(?:cancelled|canceled|closed|terminated)\b/i',
            '/\b(?:telah|sudah)\b[^.]{0,20}\b(?:kami proses|diproses|selesai|dikembalikan|dicairkan|dibatalkan)\b/iu',
            '/\b(?:pengembalian dana|dana|biaya|transaksi)\b[^.]{0,25}\b(?:telah|sudah)\b[^.]{0,20}\b(?:diproses|masuk|dikembalikan)\b/iu',
            '/\b(?:langganan|akun|pesanan)\b[^.]{0,20}\b(?:telah|sudah)\b[^.]{0,15}\b(?:dibatalkan|ditutup|dihapus)\b/iu',
        ],
        'ticket' => [
            '/\b(?:a|your|the)\b[^.]{0,20}\b(?:support )?(?:ticket|case)\b[^.]{0,20}\b(?:has been|was|is)\b[^.]{0,10}\b(?:created|opened|logged|raised)\b/i',
            '/\bwe(?:\'ve| have)\b[^.]{0,15}\b(?:created|opened|logged)\b[^.]{0,15}\b(?:a )?(?:ticket|case)\b/i',
            '/\b(?:tiket|laporan)\b[^.]{0,20}\b(?:telah|sudah)\b[^.]{0,15}\b(?:dibuat|dibuka|didaftarkan)\b/iu',
            '/\bkami telah membuatkan tiket\b/iu',
        ],
    ];

    public function correctionMessage(ValidationResult $result): string
    {
        return "That draft failed a state-consistency check:\n"
            . collect($result->messages())->map(fn($m) => "- {$m}")->implode("\n")
            . "\n\nRewrite reply_body so it is fully consistent with the Case State above. "
            . "Do NOT claim any internal action (escalation, submission, review, approval, processing, cancellation, ticket creation) has happened unless the Case State confirms it — describe what happens next instead. "
            . "Keep the same decision and the same facts; only fix the wording. Return the full JSON object again.";
    }

    /* ------------------------------------------------------------------ */

```

## C. `CaseReplyGenerator` — nudge koreksi JSON

```php
    protected function withJsonCorrectionNudge(array $messages, string $badOutput): array
    {
        $messages[] = [
            'role' => 'assistant',
            'content' => Str::limit($badOutput, 1500, ''),
        ];
        $messages[] = [
            'role' => 'user',
            'content' => 'That response could not be parsed. Reply again NOW with ONLY the single JSON object from '
                . '"Output format" — start with "{", end with "}", no prose before or after, no markdown, no code fences. '
                . 'Keep the same facts and the same decision; only fix the format.',
        ];

        return $messages;
    }

    /**
```

## D. `CaseAnalyzer` — prompt analisis (default NONAKTIF: `AI_CASE_ANALYSIS_ENABLED=false`)

```
        $system = <<<'TXT'
        You read a customer support conversation and prepare it for knowledge retrieval. You do NOT answer the customer and you do NOT decide what support should do.

        Return ONLY this JSON (no prose, no code fences):
        {
          "intent": "short label for the main thing the customer wants (free text)",
          "secondary_intents": ["other things they raised, if any"],
          "entities": { "product": "...", "order_id": "...", "account": "...", "amount": "...", "plan": "..." },
          "problems": ["each distinct problem / question in the customer's own terms"],
          "retrieval_queries": ["2 to 5 short search phrases that would find the policies, SOPs, product info, FAQs, escalation guidance and reply templates this case needs"]
        }

        Only include entity keys you can actually fill from the conversation. Do not invent values. retrieval_queries should describe the SITUATION (e.g. "refund request product not as expected", "cannot sign in account locked", "charged twice duplicate payment"), not just repeat the last message.
        TXT;
```

## E. `InboxToolPromptFactory` — prompt AI tools dan eskalasi

```php
     */
    public function summarize(string $thread): array
    {
        return $this->build(<<<'PROMPT'
You are a senior customer support analyst. Read the ENTIRE email thread below and summarize it.

Return ONLY valid JSON with this exact shape:

{
    "conversation_summary": "...",
    "customer_problem": "...",
    "current_status": "...",
    "pending_questions": "...",
    "suggested_action": "...",
    "risk_level": "Low | Medium | High",
    "timeline": "...",
    "important_notes": "...",
    "estimated_intent": "...",
    "recommended_reply": "..."
}

Do not return markdown. Do not wrap the JSON inside code blocks.
PROMPT, $thread);
    }

    /**
     * @return array<int, array{role: string, content: string}>
     */
    public function translate(string $thread, string $languageLabel): array
    {
        return $this->build(<<<PROMPT
You are a professional translator. Translate the ENTIRE email thread below into {$languageLabel}.
Preserve the meaning, tone, and paragraph breaks. Never change or invent content — translate only.

Return ONLY valid JSON with this exact shape:

{
    "translated_text": "..."
}

Do not return markdown. Do not wrap the JSON inside code blocks.
PROMPT, $thread);
    }

    /**
     * @return array<int, array{role: string, content: string}>
     */
    public function sentiment(string $thread): array
    {
        return $this->build(<<<'PROMPT'
You are a senior customer support analyst. Read the ENTIRE email thread below and assess the customer's emotional state.

Return ONLY valid JSON with this exact shape:

{
    "emotion": "...",
    "frustration_level": "Low | Medium | High",
    "urgency": "Low | Medium | High",
    "customer_satisfaction": "Low | Medium | High",
    "risk_score": 0.0,
    "priority": "Low | Medium | High | Critical"
}

Do not return markdown. Do not wrap the JSON inside code blocks.
PROMPT, $thread);
    }

    /**
     * AI Center → Escalations (EscalationGenerationService): unlike the
     * fixed-shape prompts above, the JSON keys AI must return are entirely
     * driven by the escalation's own configured variables — see
     * $variableKeys, resolved from Escalation::variables() plus whatever
     * {{placeholders}} its output_template references.
     *
     * @param  array<int, string>  $variableKeys
     * @return array<int, array{role: string, content: string}>
     */
    public function escalate(
        string $thread,
        string $escalationName,
        string $description,
        string $aiInstructions,
        string $messageScopeDescription,
        array $variableKeys
    ): array {
        $variableList = $variableKeys === [] ? '(none configured)' : implode(', ', $variableKeys);

        $jsonSkeleton = implode(",\n    ", array_map(
            fn (string $key) => '"'.$key.'": "..."',
            $variableKeys
        ));

        return $this->build(<<<PROMPT
You are an AI assistant helping a support agent prepare an ESCALATION — an internal handoff note for another team, NOT a reply to the customer.

ESCALATION TYPE:
{$escalationName}

DESCRIPTION:
{$description}

INSTRUCTIONS:
{$aiInstructions}

MESSAGE SCOPE (what you were given below):
{$messageScopeDescription}

VARIABLES TO FILL:
{$variableList}

RULES:
- Read the provided conversation carefully.
- Do not fabricate information.
- If a variable's value is not available in the conversation, return an empty string "" for it — never guess or invent a plausible-looking value.
- Only use information supported by the conversation below.
- Follow the escalation instructions above.
- Keep each value concise but complete.
- Do not add irrelevant information.

Return ONLY valid JSON with exactly this shape (one key per variable listed above, nothing extra):

{
    {$jsonSkeleton}
}

Do not return markdown. Do not wrap the JSON inside code blocks.
PROMPT, $thread);
    }

    /**
     * @return array<int, array{role: string, content: string}>
     */
    protected function build(string $systemPrompt, string $thread): array
    {
        return [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $thread],
        ];
    }
}
```
