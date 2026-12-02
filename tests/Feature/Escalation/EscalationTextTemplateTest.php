<?php

use App\Models\Conversation;
use App\Models\Escalation;
use App\Models\User;
use App\Services\Escalation\EscalationCaseService;
use App\Services\Escalation\EscalationTextRenderer;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    configureGhl();
});

function textType(array $configuration = []): Escalation
{
    return Escalation::create([
        'name' => 'Billing', 'key' => 'billing', 'enabled' => true,
        'configuration' => array_merge(['team' => 'billing', 'priority' => 'high'], $configuration),
    ]);
}

function textCase(Escalation $type)
{
    $conversation = Conversation::create(['ghl_conversation_id' => 'c1', 'contact_id' => 'ct_1', 'contact_name' => 'Budi Santoso', 'contact_email' => 'budi@example.com', 'channel' => 'email', 'subject' => 'Refund']);

    return app(EscalationCaseService::class)->open($conversation, $type, ['reason' => 'Refund order A-100', 'problem_details' => 'Belum diproses', 'product' => 'Kelas Laravel'], null);
}

test('both placeholder styles are filled, a missing value becomes a dash and unknown ones stay', function () {
    $text = app(EscalationTextRenderer::class)->render('Hi {customer_name} / [customer_name] / {product_name} / {tidak_dikenal}', ['customer_name' => 'Budi', 'product_name' => null]);

    expect($text)->toBe('Hi Budi / Budi / - / {tidak_dikenal}');
});

test('a type without text templates falls back to the default format', function () {
    $templates = textType()->textTemplates();

    expect($templates)->toHaveCount(1)->and($templates[0]['template'])->toContain('{customer_name}')->toContain('{problem_details}');
});

test('the configured text templates are rendered with the data of the case', function () {
    $type = textType(['templates' => [
        ['name' => 'WhatsApp', 'template' => 'Kasus {case_name}: {reason} untuk tim {team} ({priority})'],
        ['name' => 'Sheet', 'template' => "{customer_email}\t{product_name}"],
        ['name' => 'Kosong', 'template' => ''],
    ]]);
    $case = textCase($type);

    $texts = app(EscalationTextRenderer::class)->texts($type, app(EscalationTextRenderer::class)->dataForCase($case, null));

    expect($texts)->toBe([
        ['name' => 'WhatsApp', 'text' => 'Kasus Billing – Budi Santoso: Refund order A-100 untuk tim Billing (High)'],
        ['name' => 'Sheet', 'text' => "budi@example.com\tKelas Laravel"],
    ]);
});

test('the case page shows the rendered texts with a copy button', function () {
    $case = textCase(textType(['templates' => [['name' => 'WhatsApp', 'template' => 'Halo tim: {reason}']]]));

    $this->actingAs(User::factory()->create()->assignRole('agent'))->get(route('escalations.show', $case))
        ->assertOk()
        ->assertSee('WhatsApp')
        ->assertSee('Halo tim: Refund order A-100')
        ->assertSee('data-copy="Halo tim: Refund order A-100"', false);
});

test('the type form saves text templates and email templates, and drops empty ones', function () {
    $developer = User::factory()->create()->assignRole('developer');

    $this->actingAs($developer)->post(route('escalations.types.store'), [
        'name' => 'Billing', 'team' => 'billing', 'priority' => 'high',
        'template_names' => ['WhatsApp', 'Kosong', ''],
        'template_bodies' => ['Halo {reason}', '', 'Tanpa nama {team}'],
        'approved_email_subject' => 'Disetujui: {reason}',
        'approved_email_body' => 'Hi {customer_name}',
    ])->assertRedirect();

    $type = Escalation::sole();

    expect($type->textTemplates())->toBe([
        ['name' => 'WhatsApp', 'template' => 'Halo {reason}'],
        ['name' => 'Template Teks', 'template' => 'Tanpa nama {team}'],
    ])->and($type->emailTemplate('approved'))->toBe(['subject' => 'Disetujui: {reason}', 'body' => 'Hi {customer_name}'])
        ->and($type->emailTemplate('rejected')['subject'])->toBe(Escalation::DEFAULT_EMAILS['rejected']['subject']);
});

test('an email template is sent through GHL and its step is applied to the case', function (string $kind, string $expectedStatus) {
    $case = textCase(textType(['approved_email_subject' => 'Disetujui: {reason}']));
    $agent = User::factory()->create(['name' => 'Rina Agent'])->assignRole('agent');

    Http::fake([
        'ghl.test/conversations/c1' => Http::response(['conversation' => ['lastMessageType' => 'TYPE_EMAIL']]),
        'ghl.test/conversations/messages' => Http::response(['messageId' => 'm9']),
    ]);

    $this->actingAs($agent)->post(route('escalations.notify', [$case, $kind]))->assertRedirect()->assertSessionHas('success');

    expect($case->fresh()->status->value)->toBe($expectedStatus)
        ->and($case->events()->where('type', 'customer_update')->count())->toBe(1);

    Http::assertSent(fn ($request) => str_contains($request->url(), 'conversations/messages')
        && str_contains((string) json_encode($request->data()), 'Budi Santoso')
        && str_contains((string) json_encode($request->data()), 'Rina Agent'));
})->with([
    'in progress' => ['in_progress', 'in_progress'],
    'approved' => ['approved', 'resolved'],
    'rejected' => ['rejected', 'closed'],
]);

test('a failed email changes nothing and an unknown step is not found', function () {
    $case = textCase(textType());
    $agent = User::factory()->create()->assignRole('agent');

    Http::fake(['ghl.test/*' => Http::response(['message' => 'boom'], 500)]);

    $this->actingAs($agent)->post(route('escalations.notify', [$case, 'approved']))->assertRedirect()->assertSessionHas('error');

    expect($case->fresh()->status->value)->toBe('open')
        ->and($case->events()->where('type', 'customer_update')->count())->toBe(0);

    $this->actingAs($agent)->post('/escalations/'.$case->id.'/notify/ngawur')->assertNotFound();
});

test('the Daftar Eskalasi of the conversations sidebar counts the unfinished cases of each template', function () {
    $type = textType();
    textCase($type);

    $this->actingAs(User::factory()->create()->assignRole('agent'))->get(route('inbox.index'))
        ->assertOk()
        ->assertSee(route('escalations.index', ['type' => 'billing']), false)
        ->assertSeeInOrder(['Billing', 'badge bg-label-danger ms-1">1']);
});
