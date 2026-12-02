<?php

namespace App\Models;

use App\Enums\Escalation\PlaceholderSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A value that text and email templates of an escalation can use as `{key}` or `[key]`.
 */
#[Fillable([
    'key', 'label', 'description', 'source', 'ai_instruction', 'system_field', 'format', 'is_system', 'sort_order',
])]
class EscalationPlaceholder extends Model
{
    /**
     * What the system can give a placeholder of the source "Sistem".
     *
     * @var array<string, string>
     */
    public const SYSTEM_FIELDS = [
        'type' => 'Nama template eskalasi',
        'case_name' => 'Nama kasus',
        'customer_name' => 'Nama customer',
        'customer_email' => 'Email customer',
        'team' => 'Tim tujuan',
        'priority' => 'Prioritas',
        'agent_name' => 'Nama agent yang mengeskalasi',
        'date' => 'Tanggal dan jam eskalasi (WIB)',
        'case_url' => 'Tautan kasus (atau percakapan sebelum kasus dibuat)',
        'receipt_number' => 'Nomor receipt dari pembayaran produk yang dimaksud customer',
        'purchase_date' => 'Tanggal pembelian produk yang dimaksud customer',
        'payment_amount' => 'Nominal pembayaran produk yang dimaksud customer',
    ];

    /** The AI placeholders that fill columns of the case; they cannot be removed. */
    public const CORE_AI_KEYS = ['reason', 'reason_id', 'problem_details', 'problem_details_id', 'product_name'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'source' => PlaceholderSource::class,
            'is_system' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * The placeholders the system ships with. They exist even when nothing is stored yet; the owner may edit
     * their description, instruction and format, not their key or source.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function builtIns(): array
    {
        $ai = fn (string $label, string $description, string $instruction): array => [
            'label' => $label, 'description' => $description, 'source' => PlaceholderSource::Ai, 'ai_instruction' => $instruction, 'system_field' => null, 'format' => '{value}', 'is_system' => true,
        ];
        $system = fn (string $field): array => [
            'label' => self::SYSTEM_FIELDS[$field], 'description' => self::SYSTEM_FIELDS[$field], 'source' => PlaceholderSource::System, 'ai_instruction' => null, 'system_field' => $field, 'format' => '{value}', 'is_system' => true,
        ];

        $definitions = [
            'reason' => $ai('Alasan eskalasi', 'Mengapa percakapan ini perlu dieskalasi.', 'English, one or two sentences: why this conversation needs the escalation named below.'),
            'reason_id' => $ai('Alasan eskalasi (Indonesia)', 'Terjemahan Indonesia dari alasan eskalasi.', 'The Indonesian translation of "reason".'),
            'problem_details' => $ai('Detail masalah', 'Fakta konkret dari percakapan.', 'English, the concrete facts: what the customer asks or reports, the product or order, amounts, dates, identifiers, what the agent already did or promised, and what is still unresolved.'),
            'problem_details_id' => $ai('Detail masalah (Indonesia)', 'Terjemahan Indonesia dari detail masalah.', 'The Indonesian translation of "problem_details".'),
            'product_name' => $ai('Produk', 'Produk, paket, atau pesanan yang dibicarakan customer. Dipakai sistem untuk mencocokkan receipt.', 'The specific product, plan or order the customer is talking about, named as in the conversation (the shortest clear name, no sentence); an empty string when the conversation does not say.'),
        ];

        foreach (array_keys(self::SYSTEM_FIELDS) as $field) {
            $definitions[$field] = $system($field);
        }

        return $definitions;
    }

    /**
     * Writes the built-in placeholders that are not stored yet (never touches what the owner edited).
     */
    public static function ensureBuiltIns(): void
    {
        $order = 0;

        foreach (self::builtIns() as $key => $definition) {
            self::query()->firstOrCreate(['key' => $key], $definition + ['sort_order' => $order]);
            $order++;
        }
    }
}
