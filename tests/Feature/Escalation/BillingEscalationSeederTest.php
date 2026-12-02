<?php

use App\Models\Escalation;
use Database\Seeders\BillingEscalationSeeder;

test('the billing template is seeded for the billing team and can open a case', function () {
    $this->seed(BillingEscalationSeeder::class);

    $type = Escalation::where('key', 'billing')->sole();

    expect($type->name)->toBe('Billing')
        ->and($type->enabled)->toBeTrue()
        ->and($type->configuredTeam())->toBe('billing')
        ->and($type->defaultPriority())->toBe('high')
        ->and($type->aiInstructions())->toContain('refund')->toContain('cancel');
});

test('seeding twice keeps one template and does not overwrite later edits', function () {
    $this->seed(BillingEscalationSeeder::class);
    Escalation::where('key', 'billing')->update(['name' => 'Billing Khusus', 'enabled' => false]);

    $this->seed(BillingEscalationSeeder::class);

    $type = Escalation::where('key', 'billing')->sole();

    expect(Escalation::count())->toBe(1)
        ->and($type->name)->toBe('Billing Khusus')
        ->and($type->enabled)->toBeFalse();
});
