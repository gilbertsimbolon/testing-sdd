<?php

namespace Database\Seeders;

use App\Models\Escalation;
use Illuminate\Database\Seeder;

/**
 * One escalation template for billing problems: refunds, cancellations, double charges and the like.
 * Idempotent: it is found by `key` and never overwrites what an admin edited later.
 */
class BillingEscalationSeeder extends Seeder
{
    public function run(): void
    {
        Escalation::firstOrCreate(
            ['key' => 'billing'],
            [
                'name' => 'Billing',
                'description' => 'Masalah pembayaran: refund, pembatalan (cancel), tagihan ganda, gagal bayar, dan sengketa.',
                'icon' => 'bx-credit-card',
                'enabled' => true,
                'sort_order' => 1,
                'configuration' => [
                    'team' => 'billing',
                    'priority' => 'high',
                    'ai_instructions' => implode("\n", [
                        'This escalation goes to the Billing team. It covers refund requests, cancellations of an order or subscription, double or wrong charges, failed or pending payments, chargebacks and payment disputes.',
                        'In "reason", state the specific request or complaint (for example: refund of order A-100 because the product did not match what was promised; cancellation of a subscription before renewal; charged twice for the same order).',
                        'In "problem_details", include when stated: the product or plan, the amount and currency, the order, receipt or transaction number, the purchase date, the date of the first refund or cancellation request, the payment method, what the agent already told the customer, and whether the customer threatens a chargeback or dispute.',
                        'Do not approve, promise or decide a refund; only report what the customer asks and what is still unresolved.',
                    ]),
                ],
            ],
        );
    }
}
