<?php

namespace Database\Seeders;

use App\Enums\Escalation\PlaceholderSource;
use App\Models\EscalationPlaceholder;
use Illuminate\Database\Seeder;

/**
 * The placeholders for the billing escalation (refund, cancel, ...): the receipt number and the purchase date of
 * the product the customer means (taken by the system, not the AI) and the date of the first refund request (written
 * by the AI from the conversation). Safe to run again: a placeholder that exists, edited or not, is left alone.
 */
class EscalationPlaceholderSeeder extends Seeder
{
    public function run(): void
    {
        $builtIns = EscalationPlaceholder::builtIns();

        $placeholders = [
            'receipt_number' => $builtIns['receipt_number'],
            'purchase_date' => $builtIns['purchase_date'],
            'date_first_refund_request' => [
                'label' => 'Tanggal permintaan refund pertama',
                'description' => 'Tanggal customer pertama kali meminta refund atau pembatalan.',
                'source' => PlaceholderSource::Ai,
                'ai_instruction' => 'The date the customer FIRST asked for a refund or cancellation, taken from the timestamp of that message in the conversation. Format "DD Mon YYYY" (for example "05 Mar 2026"). An empty string when the conversation does not show such a request.',
                'system_field' => null,
                'format' => '{value}',
                'is_system' => false,
            ],
        ];

        $order = (int) EscalationPlaceholder::query()->max('sort_order');

        foreach ($placeholders as $key => $definition) {
            EscalationPlaceholder::query()->firstOrCreate(['key' => $key], $definition + ['sort_order' => ++$order]);
        }
    }
}
