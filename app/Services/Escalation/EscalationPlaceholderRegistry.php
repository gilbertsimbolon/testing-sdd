<?php

namespace App\Services\Escalation;

use App\Enums\Escalation\PlaceholderSource;
use App\Models\EscalationPlaceholder;
use Illuminate\Support\Collection;

/**
 * The placeholders in use: the stored ones, plus the built-in ones that have not been stored yet.
 */
class EscalationPlaceholderRegistry
{
    /**
     * @return Collection<string, EscalationPlaceholder> keyed by key, built-ins first
     */
    public function all(): Collection
    {
        $stored = EscalationPlaceholder::query()->orderBy('sort_order')->orderBy('id')->get()->keyBy('key');
        $all = collect();

        foreach (EscalationPlaceholder::builtIns() as $key => $definition) {
            $all[$key] = $stored[$key] ?? new EscalationPlaceholder($definition + ['key' => $key]);
        }

        foreach ($stored as $key => $placeholder) {
            $all[$key] ??= $placeholder;
        }

        return $all;
    }

    /**
     * @return Collection<string, EscalationPlaceholder>
     */
    public function ai(): Collection
    {
        return $this->all()->filter(fn (EscalationPlaceholder $placeholder): bool => $placeholder->source === PlaceholderSource::Ai);
    }

    /**
     * @return array<int, string>
     */
    public function keys(): array
    {
        return $this->all()->keys()->all();
    }
}
