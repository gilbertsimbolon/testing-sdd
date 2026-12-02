<?php

use App\Models\Conversation;
use App\Models\Escalation;
use App\Services\Escalation\EscalationCaseService;
use App\Services\Escalation\EscalationPaymentMatcher;
use App\Services\Escalation\EscalationTextRenderer;
use App\Services\Ghl\GhlPaymentService;

function fakePayments(): void
{
    $service = Mockery::mock(GhlPaymentService::class);
    $service->shouldReceive('getAllPaymentDetails')->with('ct_1')->andReturn([
        ['product' => 'Kelas Laravel Dasar', 'receipt_display' => 'INV-001', 'purchase_date' => '01 Jan 2026', 'formatted_amount' => 'IDR 500.000', 'created_at' => '2026-01-01T00:00:00Z'],
        ['product' => 'Kelas Laravel Lanjutan', 'receipt_display' => 'INV-002', 'purchase_date' => '01 Mar 2026', 'formatted_amount' => 'IDR 900.000', 'created_at' => '2026-03-01T00:00:00Z'],
        ['product' => 'Ebook Docker', 'receipt_display' => 'INV-003', 'purchase_date' => '01 Apr 2026', 'formatted_amount' => 'IDR 100.000', 'created_at' => '2026-04-01T00:00:00Z'],
    ]);
    app()->instance(GhlPaymentService::class, $service);
}

test('the receipt of the product the customer means is picked, not just the latest purchase', function () {
    fakePayments();
    $matcher = app(EscalationPaymentMatcher::class);

    expect($matcher->match('ct_1', 'Kelas Laravel Dasar')['receipt_display'])->toBe('INV-001')
        ->and($matcher->match('ct_1', 'kelas laravel lanjutan')['receipt_display'])->toBe('INV-002')
        ->and($matcher->match('ct_1', 'Docker')['receipt_display'])->toBe('INV-003');
});

test('no product, no contact or an unrelated product gives no receipt instead of a guess', function () {
    fakePayments();
    $matcher = app(EscalationPaymentMatcher::class);

    expect($matcher->match('ct_1', null))->toBeNull()
        ->and($matcher->match(null, 'Kelas Laravel'))->toBeNull()
        ->and($matcher->match('ct_1', 'Konsultasi Kubernetes'))->toBeNull();
});

test('opening a case keeps the receipt of its product and the texts show it', function () {
    fakePayments();
    $type = Escalation::create(['name' => 'Billing', 'key' => 'billing', 'enabled' => true, 'configuration' => [
        'team' => 'billing', 'templates' => [['name' => 'WA', 'template' => '{receipt_number} | {purchase_date} | {payment_amount}']],
    ]]);
    $conversation = Conversation::create(['ghl_conversation_id' => 'c1', 'contact_id' => 'ct_1', 'contact_name' => 'Budi', 'channel' => 'email']);

    $case = app(EscalationCaseService::class)->open($conversation, $type, ['reason' => 'Refund', 'problem_details' => 'x', 'product' => 'Kelas Laravel Lanjutan'], null);
    $renderer = app(EscalationTextRenderer::class);

    expect($case->receipt_number)->toBe('INV-002')
        ->and($renderer->texts($type, $renderer->dataForCase($case, null))[0]['text'])->toBe('INV-002 | 01 Mar 2026 | IDR 900.000');
});
