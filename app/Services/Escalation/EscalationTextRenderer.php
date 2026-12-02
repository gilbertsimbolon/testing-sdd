<?php

namespace App\Services\Escalation;

use App\Enums\Escalation\EscalationTeam;
use App\Enums\Escalation\PlaceholderSource;
use App\Models\Conversation;
use App\Models\Escalation;
use App\Models\EscalationCase;
use App\Models\User;

/**
 * Fills the text and email templates of an escalation type. A template holds placeholders written
 * `{key}` or `[key]`; the placeholders in use are the dynamic ones of EscalationPlaceholderRegistry.
 * A value that is missing becomes `-` and an unknown placeholder stays as written.
 */
class EscalationTextRenderer
{
    public function __construct(
        private EscalationPlaceholderRegistry $registry,
        private EscalationPaymentMatcher $matcher,
    ) {}

    /**
     * @param  array<string, ?string>  $values
     */
    public function render(string $template, array $values): string
    {
        $pairs = [];

        foreach ($values as $key => $value) {
            $text = filled($value) ? (string) $value : '-';
            $pairs['{'.$key.'}'] = $text;
            $pairs['['.$key.']'] = $text;
        }

        return strtr($template, $pairs);
    }

    /**
     * The final value of every placeholder: the raw value (AI or system) wrapped in its format, and the
     * "Teks / format" ones built from the other values.
     *
     * @param  array<string, ?string>  $raw
     * @return array<string, ?string>
     */
    public function values(array $raw): array
    {
        $values = [];
        $texts = [];

        foreach ($this->registry->all() as $key => $placeholder) {
            if ($placeholder->source === PlaceholderSource::Text) {
                $texts[$key] = (string) $placeholder->format;

                continue;
            }

            $value = $raw[$placeholder->source === PlaceholderSource::System && filled($placeholder->system_field) ? $placeholder->system_field : $key] ?? null;
            $format = (string) $placeholder->format;

            $values[$key] = ! filled($value) || trim($format) === '' || $format === '{value}'
                ? $value
                : strtr($format, ['{value}' => (string) $value, '[value]' => (string) $value]);
        }

        foreach ($texts as $key => $format) {
            $values[$key] = $this->render($format, $values);
        }

        return $values;
    }

    /**
     * Every text template of the type, rendered.
     *
     * @param  array<string, ?string>  $raw
     * @return array<int, array{name: string, text: string}>
     */
    public function texts(Escalation $type, array $raw): array
    {
        $values = $this->values($raw);

        return array_map(
            fn (array $item): array => ['name' => $item['name'], 'text' => $this->render($item['template'], $values)],
            $type->textTemplates(),
        );
    }

    /**
     * @param  array<string, ?string>  $raw
     * @return array{subject: string, body: string}
     */
    public function email(Escalation $type, string $kind, array $raw): array
    {
        $values = $this->values($raw);
        $template = $type->emailTemplate($kind);

        return ['subject' => $this->render($template['subject'], $values), 'body' => $this->render($template['body'], $values)];
    }

    /**
     * @return array<string, ?string>
     */
    public function dataForCase(EscalationCase $case, ?User $agent): array
    {
        $case->loadMissing(['escalation', 'conversation']);

        return array_merge((array) $case->placeholder_values, [
            'type' => $case->escalation?->name ?? 'Eskalasi',
            'case_name' => $case->caseName(),
            'customer_name' => $case->customerName(),
            'customer_email' => $case->customer_email ?: $case->conversation?->contact_email,
            'product_name' => $case->product,
            'receipt_number' => $case->receipt_number,
            'reason' => $case->reason,
            'reason_id' => $case->reason_id,
            'problem_details' => $case->problem_details,
            'problem_details_id' => $case->problem_details_id,
            'team' => $case->team->label(),
            'priority' => $case->priority->label(),
            'agent_name' => $agent?->name ?? 'Support Agent',
            'date' => $this->now(),
            'case_url' => route('escalations.show', $case),
        ]);
    }

    /**
     * The data before a case exists: the AI summary of the thread plus the conversation.
     *
     * @param  array<string, mixed>  $summary
     * @return array<string, ?string>
     */
    public function dataForSummary(Conversation $conversation, Escalation $type, array $summary, ?User $agent): array
    {
        $team = $type->configuredTeam();
        $customer = $conversation->contact_name ?: $conversation->contact_email;
        $payment = $this->matcher->match($conversation->contact_id, $summary['product_name'] ?? null);

        return array_merge((array) ($summary['extra'] ?? []), [
            'type' => $type->name,
            'case_name' => EscalationCase::composeCaseName($type->name, $customer),
            'customer_name' => $customer,
            'customer_email' => $conversation->contact_email,
            'product_name' => $summary['product_name'] ?? null,
            'receipt_number' => $payment['receipt_display'] ?? null,
            'purchase_date' => $payment['purchase_date'] ?? null,
            'payment_amount' => $payment['formatted_amount'] ?? null,
            'reason' => $summary['reason'] ?? null,
            'reason_id' => $summary['reason_id'] ?? null,
            'problem_details' => $summary['problem_details'] ?? null,
            'problem_details_id' => $summary['problem_details_id'] ?? null,
            'team' => $team !== null ? EscalationTeam::tryFrom($team)?->label() : null,
            'priority' => ucfirst($type->defaultPriority()),
            'agent_name' => $agent?->name ?? 'Support Agent',
            'date' => $this->now(),
            'case_url' => filled($conversation->ghl_conversation_id) ? route('inbox.index', ['conversation' => $conversation->ghl_conversation_id]) : null,
        ]);
    }

    private function now(): string
    {
        return now('Asia/Jakarta')->format('d M Y, H:i').' WIB';
    }
}
