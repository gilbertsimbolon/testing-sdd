<?php

use App\Models\Conversation;
use App\Models\Escalation;
use App\Models\EscalationCase;
use App\Models\User;
use App\Services\Escalation\EscalationCaseService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    configureGhl();
});

function pageAgent(): User
{
    return User::factory()->create()->assignRole('agent');
}

function pageDeveloper(): User
{
    return User::factory()->create()->assignRole('developer');
}

function pageCase(array $overrides = []): EscalationCase
{
    $type = Escalation::create(['name' => 'Refund', 'key' => 'refund', 'enabled' => true, 'configuration' => ['team' => 'billing', 'priority' => 'normal']]);
    $conversation = Conversation::create(['ghl_conversation_id' => 'c1', 'contact_id' => 'ct_1', 'contact_name' => 'Budi Santoso', 'contact_email' => 'budi@example.com', 'channel' => 'email', 'subject' => 'Mohon refund']);

    $case = app(EscalationCaseService::class)->open($conversation, $type, ['reason' => 'Refund order A-100', 'problem_details' => 'Belum diproses'], null);

    return $overrides ? tap($case)->update($overrides) : $case;
}

test('the list shows cases, unfinished first, and filters by status and search', function () {
    $open = pageCase();
    $done = EscalationCase::create(['conversation_id' => $open->conversation_id, 'team' => 'technical', 'status' => 'resolved', 'reason' => 'Selesai sudah', 'escalated_at' => now()->addDay()]);

    $this->actingAs(pageAgent())->get(route('escalations.index'))
        ->assertOk()
        ->assertSeeInOrder(['Refund – Budi Santoso', 'Selesai sudah']);

    $this->actingAs(pageAgent())->get(route('escalations.index', ['status' => 'resolved']))
        ->assertOk()->assertSee('Selesai sudah')->assertDontSee('Refund order A-100');

    $this->actingAs(pageAgent())->get(route('escalations.index', ['q' => 'A-100']))
        ->assertOk()->assertSee('Refund order A-100')->assertDontSee('Selesai sudah');

    $this->actingAs(pageAgent())->get(route('escalations.index', ['status' => 'bukan-status']))->assertSessionHasErrors('status');
});

test('the list says so when there are no cases', function () {
    $this->actingAs(pageAgent())->get(route('escalations.index'))->assertOk()->assertSee('Belum ada kasus eskalasi.');
});

test('the detail shows the reason, the problem details and the timeline', function () {
    $case = pageCase();

    $this->actingAs(pageAgent())->get(route('escalations.show', $case))
        ->assertOk()
        ->assertSee('Refund order A-100')
        ->assertSee('Belum diproses')
        ->assertSee('created');
});

test('status, priority, note, resolve and close change the case and the timeline', function () {
    $case = pageCase();
    $agent = pageAgent();

    $this->actingAs($agent)->put(route('escalations.status', $case), ['status' => 'in_progress', 'note' => 'mulai'])->assertRedirect();
    $this->actingAs($agent)->put(route('escalations.priority', $case), ['priority' => 'urgent'])->assertRedirect();
    $this->actingAs($agent)->post(route('escalations.notes', $case), ['note' => 'hubungi billing'])->assertRedirect();
    $this->actingAs($agent)->post(route('escalations.resolve', $case), ['resolution' => 'Refund dikirim'])->assertRedirect();

    $case->refresh();

    expect($case->status->value)->toBe('resolved')
        ->and($case->priority->value)->toBe('urgent')
        ->and($case->resolution)->toBe('Refund dikirim')
        ->and($case->events()->count())->toBe(5);

    $this->actingAs($agent)->put(route('escalations.status', $case), ['status' => 'open'])
        ->assertRedirect()->assertSessionHas('error');
    expect($case->fresh()->status->value)->toBe('resolved');
});

test('a customer update is sent through GHL and recorded', function () {
    $case = pageCase();

    Http::fake([
        'ghl.test/conversations/c1' => Http::response(['conversation' => ['lastMessageType' => 'TYPE_EMAIL']]),
        'ghl.test/conversations/messages' => Http::response(['messageId' => 'm9']),
    ]);

    $this->actingAs(pageAgent())->post(route('escalations.customer-update', $case), ['subject' => 'Update', 'body' => 'Kami sedang memproses.'])
        ->assertRedirect()->assertSessionHas('success');

    expect($case->events()->where('type', 'customer_update')->count())->toBe(1)
        ->and($case->fresh()->last_notified_at)->not->toBeNull();
});

test('a customer update that GHL refuses is reported and not recorded', function () {
    $case = pageCase();

    Http::fake(['ghl.test/*' => Http::response(['message' => 'boom'], 500)]);

    $this->actingAs(pageAgent())->post(route('escalations.customer-update', $case), ['body' => 'Halo'])
        ->assertRedirect()->assertSessionHas('error');

    expect($case->events()->where('type', 'customer_update')->count())->toBe(0);
});

test('everything under escalations needs the escalation permission', function () {
    $case = pageCase();
    $user = User::factory()->create()->givePermissionTo('inbox');

    $this->actingAs($user)->get(route('escalations.index'))->assertForbidden();
    $this->actingAs($user)->get(route('escalations.show', $case))->assertForbidden();
    $this->actingAs($user)->post(route('escalations.close', $case))->assertForbidden();
});
