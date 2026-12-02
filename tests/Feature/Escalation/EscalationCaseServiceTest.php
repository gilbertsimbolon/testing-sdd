<?php

use App\Enums\Escalation\EscalationPriority;
use App\Enums\Escalation\EscalationStatus;
use App\Enums\Escalation\EscalationTeam;
use App\Exceptions\UnfinishedEscalationExists;
use App\Models\Conversation;
use App\Models\Escalation;
use App\Models\EscalationCase;
use App\Models\User;
use App\Services\Escalation\EscalationCaseService;

function billingType(array $configuration = []): Escalation
{
    return Escalation::create([
        'name' => 'Refund', 'key' => 'refund'.fake()->unique()->numberBetween(1, 99999), 'enabled' => true,
        'configuration' => array_merge(['team' => 'billing', 'priority' => 'high'], $configuration),
    ]);
}

function escalatedConversation(): Conversation
{
    return Conversation::create(['ghl_conversation_id' => 'c1', 'contact_name' => 'Budi Santoso', 'contact_email' => 'budi@example.com']);
}

test('opening a case takes team and priority from the type and records the created event', function () {
    $actor = User::factory()->create();

    $case = app(EscalationCaseService::class)->open(escalatedConversation(), billingType(), [
        'reason' => 'Refund order A-100', 'problem_details' => 'Not processed', 'team' => 'other',
    ], $actor);

    expect($case->team)->toBe(EscalationTeam::Billing)
        ->and($case->priority)->toBe(EscalationPriority::High)
        ->and($case->status)->toBe(EscalationStatus::Open)
        ->and($case->customer_name)->toBe('Budi Santoso')
        ->and($case->created_by)->toBe($actor->id)
        ->and($case->events()->pluck('type')->all())->toBe(['created']);
});

test('a type without a known team cannot open a case', function () {
    $type = billingType(['team' => '']);

    expect(fn () => app(EscalationCaseService::class)->open(escalatedConversation(), $type, ['reason' => 'x'], null))
        ->toThrow(InvalidArgumentException::class);

    expect(EscalationCase::count())->toBe(0);
});

test('only one unfinished case per conversation and team', function () {
    $service = app(EscalationCaseService::class);
    $conversation = escalatedConversation();
    $billing = billingType();

    $first = $service->open($conversation, $billing, ['reason' => 'one'], null);

    expect(fn () => $service->open($conversation, $billing, ['reason' => 'two'], null))
        ->toThrow(UnfinishedEscalationExists::class);

    // another team is allowed
    $service->open($conversation, billingType(['team' => 'technical']), ['reason' => 'three'], null);

    // a finished case no longer blocks, and stays untouched
    $service->resolve($first, 'done', null);
    $again = $service->open($conversation, $billing, ['reason' => 'four'], null);

    expect($again->id)->not->toBe($first->id)
        ->and($first->fresh()->status)->toBe(EscalationStatus::Resolved)
        ->and(EscalationCase::count())->toBe(3);
});

test('a finished case cannot be reopened and every change adds an event', function () {
    $service = app(EscalationCaseService::class);
    $case = $service->open(escalatedConversation(), billingType(), ['reason' => 'x'], null);

    $service->changeStatus($case, EscalationStatus::InProgress, null, 'dikerjakan');
    $service->changePriority($case, EscalationPriority::Urgent, null);
    $service->addNote($case, 'catatan', null);
    $service->close($case, null);

    expect($case->events()->pluck('type')->all())->toBe(['created', 'status_changed', 'priority_changed', 'note_added', 'closed'])
        ->and($case->fresh()->closed_at)->not->toBeNull()
        ->and($case->fresh()->internal_notes)->toContain('catatan');

    expect(fn () => $service->changeStatus($case->fresh(), EscalationStatus::Open, null))
        ->toThrow(DomainException::class, 'tidak dapat dibuka kembali');
});

test('changing to the same status or priority changes nothing', function () {
    $service = app(EscalationCaseService::class);
    $case = $service->open(escalatedConversation(), billingType(), ['reason' => 'x'], null);

    $service->changeStatus($case, EscalationStatus::Open, null);
    $service->changePriority($case, EscalationPriority::High, null);

    expect($case->events()->count())->toBe(1);
});
