<?php

use App\Models\Escalation;
use App\Models\EscalationPlaceholder;
use App\Models\User;
use App\Services\AI\AiClientInterface;
use App\Services\Escalation\EscalationPlaceholderRegistry;
use App\Services\Escalation\EscalationTextRenderer;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function placeholderOwner(): User
{
    return User::factory()->create()->assignRole('developer');
}

test('the built-in placeholders exist before anything is stored', function () {
    $keys = app(EscalationPlaceholderRegistry::class)->keys();

    expect($keys)->toContain('reason', 'problem_details', 'agent_name', 'customer_name', 'date')
        ->and(app(EscalationPlaceholderRegistry::class)->ai()->keys()->all())->toContain('reason', 'product_name')->not->toContain('agent_name');
});

test('only the owner with the AI center permission manages placeholders', function () {
    $this->actingAs(User::factory()->create()->assignRole('agent'))->get(route('escalations.placeholders.index'))->assertForbidden();
    $this->actingAs(placeholderOwner())->get(route('escalations.placeholders.index'))->assertOk()->assertSee('{agent_name}')->assertSee('Sistem (bukan AI)');
});

test('a system placeholder is not written by the AI and a text placeholder builds a signature from other values', function () {
    $this->actingAs(placeholderOwner())->post(route('escalations.placeholders.store'), [
        'key' => 'signature', 'label' => 'Signature', 'source' => 'text', 'format' => "Salam hangat,\n{agent_name}\nTim {team}",
    ])->assertRedirect();
    $this->actingAs(placeholderOwner())->post(route('escalations.placeholders.store'), [
        'key' => 'pic', 'label' => 'PIC', 'source' => 'system', 'system_field' => 'agent_name', 'format' => 'PIC: {value}',
    ])->assertRedirect();

    $renderer = app(EscalationTextRenderer::class);
    $raw = ['agent_name' => 'Rina', 'team' => 'Billing', 'reason' => 'Refund'];

    expect($renderer->render("{reason}\n{signature}\n[pic]", $renderer->values($raw)))->toBe("Refund\nSalam hangat,\nRina\nTim Billing\nPIC: Rina");
});

test('a custom AI placeholder is asked from the AI and kept on the case', function () {
    $this->actingAs(placeholderOwner())->post(route('escalations.placeholders.store'), [
        'key' => 'refund_amount', 'label' => 'Nominal', 'source' => 'ai', 'ai_instruction' => 'The refund amount with currency.',
    ])->assertRedirect();

    $prompt = null;
    $this->mock(AiClientInterface::class, function ($ai) use (&$prompt) {
        $ai->shouldReceive('json')->once()->andReturnUsing(function (array $messages) use (&$prompt) {
            $prompt = $messages[0]['content'];

            return ['reason' => 'r', 'problem_details' => 'p', 'refund_amount' => 'IDR 500.000'];
        });
    });

    $type = Escalation::create(['name' => 'Billing', 'key' => 'billing', 'enabled' => true, 'configuration' => ['team' => 'billing']]);
    $conversation = App\Models\Conversation::create(['ghl_conversation_id' => 'c9', 'contact_id' => 'x', 'contact_name' => 'Budi', 'channel' => 'email']);
    $thread = Mockery::mock(App\Services\Inbox\InboxConversationService::class);
    $thread->shouldReceive('fullThread')->andReturn(collect([new App\Models\Message(['direction' => 'inbound', 'body' => 'Mau refund 500.000'])]));
    $thread->shouldReceive('threadStatus')->andReturn([]);
    $this->app->instance(App\Services\Inbox\InboxConversationService::class, $thread);

    $summary = app(App\Services\Escalation\EscalationSummaryService::class)->summarize($conversation, $type);

    expect($prompt)->toContain('"refund_amount": The refund amount with currency.')
        ->and($summary['extra'])->toBe(['refund_amount' => 'IDR 500.000']);
});

test('built-in placeholders can be edited but not deleted, and keep their source', function () {
    $owner = placeholderOwner();

    $this->actingAs($owner)->put(route('escalations.placeholders.update', 'reason'), ['label' => 'Alasan', 'source' => 'text', 'ai_instruction' => 'Short reason.'])->assertRedirect();

    $stored = EscalationPlaceholder::where('key', 'reason')->sole();
    expect($stored->source->value)->toBe('ai')->and($stored->ai_instruction)->toBe('Short reason.');

    $this->actingAs($owner)->delete(route('escalations.placeholders.destroy', 'reason'))->assertSessionHas('error');
    expect(EscalationPlaceholder::where('key', 'reason')->exists())->toBeTrue();
});

test('a key must be new, well formed and complete for its source', function () {
    $owner = placeholderOwner();

    $this->actingAs($owner)->post(route('escalations.placeholders.store'), ['key' => 'reason', 'label' => 'x', 'source' => 'ai', 'ai_instruction' => 'x'])->assertSessionHasErrors('key');
    $this->actingAs($owner)->post(route('escalations.placeholders.store'), ['key' => 'Bad Key', 'label' => 'x', 'source' => 'ai', 'ai_instruction' => 'x'])->assertSessionHasErrors('key');
    $this->actingAs($owner)->post(route('escalations.placeholders.store'), ['key' => 'tanpa_isi', 'label' => 'x', 'source' => 'ai'])->assertSessionHasErrors('ai_instruction');
    $this->actingAs($owner)->post(route('escalations.placeholders.store'), ['key' => 'tanpa_field', 'label' => 'x', 'source' => 'system'])->assertSessionHasErrors('system_field');
});

test('a custom placeholder can be deleted', function () {
    $owner = placeholderOwner();
    $this->actingAs($owner)->post(route('escalations.placeholders.store'), ['key' => 'sementara', 'label' => 'x', 'source' => 'text', 'format' => 'x']);

    $this->actingAs($owner)->delete(route('escalations.placeholders.destroy', 'sementara'))->assertSessionHas('success');

    expect(EscalationPlaceholder::where('key', 'sementara')->exists())->toBeFalse();
});

test('the placeholder page is a table of key and name with view, edit and delete in modals', function () {
    $owner = placeholderOwner();
    $this->actingAs($owner)->post(route('escalations.placeholders.store'), ['key' => 'signature', 'label' => 'Tanda tangan', 'source' => 'text', 'format' => 'Salam']);

    $this->actingAs($owner)->get(route('escalations.placeholders.index'))
        ->assertOk()
        ->assertSee('Tanda tangan')
        ->assertSee('id="placeholderAddModal"', false)
        ->assertSee('id="placeholderView-signature"', false)
        ->assertSee('id="placeholderEdit-signature"', false)
        ->assertSee('id="placeholderDelete-signature"', false)
        ->assertSee('id="placeholderView-reason"', false)
        ->assertDontSee('id="placeholderDelete-reason"', false);
});
