<?php

namespace App\Services\Escalation;

use App\Enums\DraftStatus;
use App\Enums\Escalation\EscalationEventType;
use App\Enums\Escalation\EscalationPriority;
use App\Enums\Escalation\EscalationStatus;
use App\Enums\Escalation\EscalationTeam;
use App\Exceptions\UnfinishedEscalationExists;
use App\Models\Conversation;
use App\Models\Draft;
use App\Models\Escalation;
use App\Models\EscalationCase;
use App\Models\User;
use App\Services\Ghl\GhlSendService;
use App\Support\ReplySubjectFormatter;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only writer of escalation cases; every change adds an event to the timeline.
 */
class EscalationCaseService
{
    public function __construct(
        private GhlSendService $sender,
        private EscalationTextRenderer $renderer,
        private EscalationPaymentMatcher $matcher,
    ) {}

    /**
     * The newest unfinished case of the conversation for the team.
     */
    public function findUnfinished(Conversation $conversation, EscalationTeam $team): ?EscalationCase
    {
        return EscalationCase::query()
            ->active()
            ->where('conversation_id', $conversation->id)
            ->where('team', $team->value)
            ->latest('id')
            ->first();
    }

    /**
     * Opens a case. One unfinished case per (conversation, team): the conversation row is locked first and the
     * check is repeated inside the transaction (there is no unique index to rely on).
     *
     * @param  array{reason?: ?string, reason_id?: ?string, problem_details?: ?string, problem_details_id?: ?string, customer_name?: ?string, customer_email?: ?string, product?: ?string}  $data
     *
     * @throws InvalidArgumentException when the type has no known team
     * @throws UnfinishedEscalationExists
     */
    public function open(Conversation $conversation, Escalation $type, array $data, ?User $actor): EscalationCase
    {
        $team = EscalationTeam::strict($type->configuredTeam());
        $priority = EscalationPriority::tryFrom($type->defaultPriority()) ?? EscalationPriority::Normal;

        return DB::transaction(function () use ($conversation, $type, $data, $actor, $team, $priority): EscalationCase {
            Conversation::query()->whereKey($conversation->id)->lockForUpdate()->first();

            $existing = $this->findUnfinished($conversation, $team);

            if ($existing !== null) {
                throw new UnfinishedEscalationExists($existing);
            }

            $reason = trim((string) ($data['reason'] ?? '')) ?: $type->name;
            $product = $this->nullable($data['product'] ?? null);
            $payment = $this->matcher->match($conversation->contact_id, $product);
            $extra = array_filter([
                'purchase_date' => $payment['purchase_date'] ?? null,
                'payment_amount' => $payment['formatted_amount'] ?? null,
            ] + (array) ($data['placeholder_values'] ?? []), fn (mixed $value): bool => filled($value));

            $case = EscalationCase::create([
                'conversation_id' => $conversation->id,
                'escalation_id' => $type->id,
                'customer_name' => $this->nullable($data['customer_name'] ?? null) ?? $conversation->contact_name,
                'customer_email' => $this->nullable($data['customer_email'] ?? null) ?? $conversation->contact_email,
                'product' => $product,
                'receipt_number' => $payment['receipt_display'] ?? null,
                'placeholder_values' => $extra ?: null,
                'team' => $team,
                'reason' => $reason,
                'reason_id' => $this->nullable($data['reason_id'] ?? null),
                'priority' => $priority,
                'status' => EscalationStatus::Open,
                'problem_details' => $this->nullable($data['problem_details'] ?? null),
                'problem_details_id' => $this->nullable($data['problem_details_id'] ?? null),
                'created_by' => $actor?->id,
                'escalated_at' => now(),
            ]);

            $this->recordEvent($case, EscalationEventType::Created, $actor, "Escalated to {$team->label()} — {$reason}", ['team' => $team->value, 'priority' => $priority->value]);

            return $case;
        });
    }

    /**
     * @throws DomainException when a finished case would be reopened
     */
    public function changeStatus(EscalationCase $case, EscalationStatus $status, ?User $actor, ?string $note = null): void
    {
        $from = $case->status;

        if ($from === $status) {
            return;
        }

        if ($from->isFinal() && ! $status->isFinal()) {
            throw new DomainException('Kasus yang sudah selesai tidak dapat dibuka kembali.');
        }

        $case->status = $status;

        if ($status === EscalationStatus::Resolved && $case->resolved_at === null) {
            $case->resolved_at = now();
        }

        if ($status === EscalationStatus::Closed && $case->closed_at === null) {
            $case->closed_at = now();
        }

        $case->save();

        $this->recordEvent($case, EscalationEventType::StatusChanged, $actor, $note, ['from' => $from->value, 'to' => $status->value]);
    }

    public function changePriority(EscalationCase $case, EscalationPriority $priority, ?User $actor): void
    {
        $from = $case->priority;

        if ($from === $priority) {
            return;
        }

        $case->priority = $priority;
        $case->save();

        $this->recordEvent($case, EscalationEventType::PriorityChanged, $actor, null, ['from' => $from->value, 'to' => $priority->value]);
    }

    public function addNote(EscalationCase $case, string $note, ?User $actor): void
    {
        $stamp = now()->format('d M Y H:i').($actor !== null ? ' · '.$actor->name : '');
        $case->internal_notes = trim(($case->internal_notes ? $case->internal_notes."\n\n" : '')."[{$stamp}] {$note}");
        $case->save();

        $this->recordEvent($case, EscalationEventType::NoteAdded, $actor, $note);
    }

    public function resolve(EscalationCase $case, ?string $resolution, ?User $actor): void
    {
        $case->status = EscalationStatus::Resolved;
        $case->resolution = $this->nullable($resolution) ?? $case->resolution;
        $case->resolved_at ??= now();
        $case->save();

        $this->recordEvent($case, EscalationEventType::Resolved, $actor, $resolution);
    }

    public function close(EscalationCase $case, ?User $actor): void
    {
        $case->status = EscalationStatus::Closed;
        $case->closed_at ??= now();
        $case->resolved_at ??= now();
        $case->save();

        $this->recordEvent($case, EscalationEventType::Closed, $actor, null);
    }

    /**
     * Sends a message to the customer on the channel of the conversation (GHL) and records it.
     *
     * @throws \RuntimeException when GHL refuses or the conversation is not linked to GHL
     */
    public function sendCustomerUpdate(EscalationCase $case, ?string $subject, string $body, ?User $actor): void
    {
        $conversation = $case->conversation;
        $subject = filled($subject) ? $subject : ReplySubjectFormatter::build(null, $conversation);

        $draft = Draft::create([
            'conversation_id' => $conversation->id,
            'type' => 'reply',
            'provider' => 'escalation',
            'content' => ['subject' => $subject, 'body' => $body],
            'version' => 1,
            'status' => DraftStatus::Active,
        ]);

        $this->sender->sendDraft($draft, $conversation);

        $case->last_notified_at = now();
        $case->save();

        $this->recordEvent($case, EscalationEventType::CustomerUpdate, $actor, $body, ['subject' => $subject]);
    }

    /**
     * Sends the email of a handling step, rendered from the template of the type (the agent may have edited
     * `$subject`/`$body`), then applies its effect: in_progress moves an open case on, approved resolves it,
     * rejected closes it. A failed send changes nothing.
     *
     * @param  string  $kind  one of Escalation::EMAIL_KINDS
     *
     * @throws \RuntimeException when GHL refuses
     */
    public function notify(EscalationCase $case, string $kind, ?string $subject, ?string $body, ?User $actor): void
    {
        $type = $case->escalation ?? new Escalation;
        $rendered = $this->renderer->email($type, $kind, $this->renderer->dataForCase($case, $actor));
        $subject = filled($subject) ? $subject : $rendered['subject'];
        $body = filled($body) ? $body : $rendered['body'];

        $this->sendCustomerUpdate($case, $subject, $body, $actor);

        match ($kind) {
            'in_progress' => $case->status === EscalationStatus::Open
                ? $this->changeStatus($case, EscalationStatus::InProgress, $actor, 'Pemberitahuan dikirim ke customer: Sedang Diproses.')
                : null,
            'approved' => $this->resolve($case, $body, $actor),
            'rejected' => $this->close($case, $actor),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function recordEvent(EscalationCase $case, EscalationEventType $type, ?User $actor, ?string $body, array $meta = []): void
    {
        $case->events()->create([
            'user_id' => $actor?->id,
            'type' => $type->value,
            'body' => $body,
            'meta' => $meta ?: null,
        ]);
    }

    private function nullable(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value === '' ? null : $value;
    }
}
