<?php

use App\Models\Escalation;
use App\Models\User;
use App\Services\AI\AiClientInterface;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Mockery\MockInterface;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    configureGhl();
    Sleep::fake();
    Http::preventStrayRequests();

    Escalation::create(['name' => 'Refund', 'key' => 'refund', 'enabled' => true, 'sort_order' => 1, 'configuration' => ['ai_instructions' => 'Focus on the refund amount.']]);
    Escalation::create(['name' => 'Nonaktif', 'key' => 'nonaktif', 'enabled' => false, 'sort_order' => 2]);
});

function fakeSummaryGhl(array $messages = []): void
{
    $messages = $messages ?: [
        ['id' => 'm1', 'direction' => 'inbound', 'body' => 'Saya minta refund order A-100 sebesar Rp 250.000', 'dateAdded' => '2026-08-16T09:00:00Z'],
        ['id' => 'm2', 'direction' => 'outbound', 'body' => 'Baik, kami cek dulu', 'dateAdded' => '2026-08-16T09:30:00Z'],
    ];

    Http::fake([
        'ghl.test/conversations/c1/messages*' => Http::response(['messages' => ['lastMessageId' => null, 'nextPage' => false, 'messages' => $messages]]),
        'ghl.test/conversations/c1' => Http::response(['id' => 'c1', 'locationId' => 'loc_1', 'contactId' => 'ct_1', 'contactName' => 'Budi Santoso', 'type' => 'TYPE_EMAIL']),
    ]);
}

function summaryAgent(): User
{
    return User::factory()->create()->assignRole('agent');
}

function summaryAnswer(): array
{
    return [
        'reason' => 'Customer asks for a refund of order A-100.',
        'reason_id' => 'Customer meminta refund order A-100.',
        'problem_details' => 'Refund of Rp 250.000 for order A-100 is not processed yet.',
        'problem_details_id' => 'Refund Rp 250.000 untuk order A-100 belum diproses.',
    ];
}

test('the whole conversation is summarized into a reason and problem details for the chosen escalation', function () {
    fakeSummaryGhl();

    $this->mock(AiClientInterface::class, function (MockInterface $ai) {
        $ai->shouldReceive('json')->once()->withArgs(function (array $messages): bool {
            $text = collect($messages)->pluck('content')->implode("\n");

            return str_contains($text, 'Escalation type: Refund')
                && str_contains($text, 'Focus on the refund amount.')
                && str_contains($text, 'Customer: Saya minta refund order A-100')
                && str_contains($text, 'Agent: Baik, kami cek dulu');
        })->andReturn(summaryAnswer());
    });

    $this->actingAs(summaryAgent())
        ->postJson(route('inbox.escalation-summary', 'c1'), ['escalation' => 'refund'])
        ->assertOk()
        ->assertJson(['success' => true] + summaryAnswer() + ['incomplete' => false, 'truncated' => false]);
});

test('a missing indonesian translation falls back to the english text', function () {
    fakeSummaryGhl();

    $this->mock(AiClientInterface::class, fn (MockInterface $ai) => $ai->shouldReceive('json')->once()->andReturn(['reason' => 'Refund needed', 'problem_details' => 'Order A-100']));

    $this->actingAs(summaryAgent())
        ->postJson(route('inbox.escalation-summary', 'c1'), ['escalation' => 'refund'])
        ->assertOk()
        ->assertJson(['reason_id' => 'Refund needed', 'problem_details_id' => 'Order A-100']);
});

test('a summary without a reason or problem details is an error', function () {
    fakeSummaryGhl();

    $this->mock(AiClientInterface::class, fn (MockInterface $ai) => $ai->shouldReceive('json')->once()->andReturn(['reason' => 'Refund needed']));

    $this->actingAs(summaryAgent())
        ->postJson(route('inbox.escalation-summary', 'c1'), ['escalation' => 'refund'])
        ->assertStatus(502)
        ->assertJson(['success' => false]);
});

test('an AI that is not configured answers 503 and names the variable, never a key', function () {
    fakeSummaryGhl();
    useAiApiKey(null);
    configureAi(['enabled' => true, 'provider' => 'gemini']);

    $response = $this->actingAs(summaryAgent())->postJson(route('inbox.escalation-summary', 'c1'), ['escalation' => 'refund']);

    $response->assertStatus(503);
    expect($response->json('message'))->toContain('AI_API_KEY');
});

test('a conversation without messages is not sent to the AI', function () {
    fakeSummaryGhl([['id' => 'm1', 'direction' => 'inbound', 'body' => '', 'dateAdded' => '2026-08-16T09:00:00Z']]);

    $this->mock(AiClientInterface::class, fn (MockInterface $ai) => $ai->shouldNotReceive('json'));

    $this->actingAs(summaryAgent())
        ->postJson(route('inbox.escalation-summary', 'c1'), ['escalation' => 'refund'])
        ->assertStatus(422);
});

test('a disabled or unknown escalation type is not found', function () {
    fakeSummaryGhl();

    $this->mock(AiClientInterface::class, fn (MockInterface $ai) => $ai->shouldNotReceive('json'));

    $agent = summaryAgent();

    $this->actingAs($agent)->postJson(route('inbox.escalation-summary', 'c1'), ['escalation' => 'nonaktif'])->assertNotFound();
    $this->actingAs($agent)->postJson(route('inbox.escalation-summary', 'c1'), ['escalation' => 'tidak-ada'])->assertNotFound();
    $this->actingAs($agent)->postJson(route('inbox.escalation-summary', 'c1'), [])->assertUnprocessable();
});

test('only users with the escalation permission may ask for a summary', function () {
    fakeSummaryGhl();

    $this->mock(AiClientInterface::class, fn (MockInterface $ai) => $ai->shouldNotReceive('json'));

    $user = User::factory()->create()->givePermissionTo('inbox');

    $this->actingAs($user)->postJson(route('inbox.escalation-summary', 'c1'), ['escalation' => 'refund'])->assertForbidden();
});

test('confirming opens a case with the team of the type and answers 409 while one is unfinished', function () {
    fakeSummaryGhl();
    Escalation::where('key', 'refund')->update(['configuration' => ['team' => 'billing', 'priority' => 'high']]);

    $agent = summaryAgent();
    $payload = ['escalation' => 'refund', 'reason' => 'Refund A-100', 'problem_details' => 'Belum diproses', 'reason_id' => 'Refund A-100 (id)', 'team' => 'other'];

    $first = $this->actingAs($agent)->postJson(route('inbox.escalation-confirm', 'c1'), $payload)->assertOk();
    $case = App\Models\EscalationCase::sole();

    expect($first->json('escalation_url'))->toBe(route('escalations.show', $case))
        ->and($case->team->value)->toBe('billing')
        ->and($case->priority->value)->toBe('high')
        ->and($case->created_by)->toBe($agent->id);

    $this->actingAs($agent)->postJson(route('inbox.escalation-confirm', 'c1'), $payload)
        ->assertStatus(409)
        ->assertJson(['success' => false, 'case_id' => $case->id]);

    expect(App\Models\EscalationCase::count())->toBe(1);
});

test('confirming with a template that has no team is refused', function () {
    fakeSummaryGhl();

    $this->actingAs(summaryAgent())
        ->postJson(route('inbox.escalation-confirm', 'c1'), ['escalation' => 'refund', 'reason' => 'x', 'problem_details' => 'y'])
        ->assertStatus(422);

    expect(App\Models\EscalationCase::count())->toBe(0);
});

test('confirming needs a reason, problem details and the escalation permission', function () {
    fakeSummaryGhl();

    $this->actingAs(summaryAgent())->postJson(route('inbox.escalation-confirm', 'c1'), ['escalation' => 'refund'])->assertUnprocessable();

    $user = User::factory()->create()->givePermissionTo('inbox');
    $this->actingAs($user)->postJson(route('inbox.escalation-confirm', 'c1'), ['escalation' => 'refund', 'reason' => 'x', 'problem_details' => 'y'])->assertForbidden();
});

test('the summary comes with the text templates of the chosen escalation, filled in', function () {
    fakeSummaryGhl();
    Escalation::where('key', 'refund')->update(['configuration' => ['team' => 'billing', 'ai_instructions' => 'x', 'templates' => [['name' => 'WhatsApp', 'template' => 'Refund {customer_name}: {reason} -> {team}']]]]);

    $this->mock(AiClientInterface::class, fn (MockInterface $ai) => $ai->shouldReceive('json')->once()->andReturn(summaryAnswer()));

    $this->actingAs(summaryAgent())
        ->postJson(route('inbox.escalation-summary', 'c1'), ['escalation' => 'refund'])
        ->assertOk()
        ->assertJsonPath('texts.0.name', 'WhatsApp')
        ->assertJsonPath('texts.0.text', 'Refund Budi Santoso: Customer asks for a refund of order A-100. -> Billing');
});

test('a model the provider does not know is reported with what to check, not as a generic failure', function () {
    fakeSummaryGhl();

    $this->mock(AiClientInterface::class, fn (MockInterface $ai) => $ai->shouldReceive('json')->once()->andThrow(
        new Illuminate\Http\Client\RequestException(new Illuminate\Http\Client\Response(new GuzzleHttp\Psr7\Response(404, [], '{"error":{"message":"Model not exist."}}')))
    ));

    $this->actingAs(summaryAgent())
        ->postJson(route('inbox.escalation-summary', 'c1'), ['escalation' => 'refund'])
        ->assertStatus(502)
        ->assertJsonPath('message', 'Model AI tidak dikenal oleh penyedia (404). Periksa AI_MODEL dan AI_BASE_URL di .env.');
});
