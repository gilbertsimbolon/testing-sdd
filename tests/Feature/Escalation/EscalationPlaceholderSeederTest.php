<?php

use App\Enums\Escalation\PlaceholderSource;
use App\Models\EscalationPlaceholder;
use App\Services\Escalation\EscalationPlaceholderRegistry;
use Database\Seeders\EscalationPlaceholderSeeder;

test('the receipt number and purchase date come from the system and the first refund date from the AI', function () {
    $this->seed(EscalationPlaceholderSeeder::class);

    expect(EscalationPlaceholder::where('key', 'receipt_number')->sole()->source)->toBe(PlaceholderSource::System)
        ->and(EscalationPlaceholder::where('key', 'receipt_number')->sole()->system_field)->toBe('receipt_number')
        ->and(EscalationPlaceholder::where('key', 'purchase_date')->sole()->source)->toBe(PlaceholderSource::System);

    $refund = EscalationPlaceholder::where('key', 'date_first_refund_request')->sole();

    expect($refund->source)->toBe(PlaceholderSource::Ai)
        ->and($refund->ai_instruction)->toContain('FIRST')
        ->and(app(EscalationPlaceholderRegistry::class)->ai()->keys()->all())->toContain('date_first_refund_request');
});

test('seeding twice keeps one of each and does not overwrite later edits', function () {
    $this->seed(EscalationPlaceholderSeeder::class);
    EscalationPlaceholder::where('key', 'date_first_refund_request')->update(['label' => 'Tgl refund pertama']);

    $this->seed(EscalationPlaceholderSeeder::class);

    expect(EscalationPlaceholder::whereIn('key', ['receipt_number', 'purchase_date', 'date_first_refund_request'])->count())->toBe(3)
        ->and(EscalationPlaceholder::where('key', 'date_first_refund_request')->sole()->label)->toBe('Tgl refund pertama');
});
