<?php

namespace App\Services\Escalation;

use App\Services\Ghl\GhlPaymentService;
use Throwable;

/**
 * Finds the payment of a contact that belongs to the product the customer talks about, so the receipt number
 * (and purchase date and amount) of an escalation are the ones of that product and not of another purchase.
 */
class EscalationPaymentMatcher
{
    /** Share of the words of the product name that a payment must contain to count as the same product. */
    public const MIN_SCORE = 0.5;

    public function __construct(private GhlPaymentService $payments) {}

    /**
     * The best matching payment (newest when equally good), or null: no product, no payments, or no payment
     * resembles the product. A receipt is never guessed.
     *
     * @return array<string, mixed>|null
     */
    public function match(?string $contactId, ?string $productName): ?array
    {
        $wanted = $this->words((string) $productName);

        if (blank($contactId) || $wanted === []) {
            return null;
        }

        try {
            $payments = $this->payments->getAllPaymentDetails($contactId);
        } catch (Throwable) {
            return null;
        }

        $best = null;
        $bestScore = 0.0;

        foreach ($payments as $payment) {
            $score = count(array_intersect($wanted, $this->words((string) ($payment['product'] ?? '')))) / count($wanted);

            if ($score < self::MIN_SCORE) {
                continue;
            }

            if ($score > $bestScore || ($score === $bestScore && (string) ($payment['created_at'] ?? '') > (string) ($best['created_at'] ?? ''))) {
                $best = $payment;
                $bestScore = $score;
            }
        }

        return $best;
    }

    /**
     * @return array<int, string>
     */
    private function words(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter($words, fn (string $word): bool => mb_strlen($word) >= 3)));
    }
}
