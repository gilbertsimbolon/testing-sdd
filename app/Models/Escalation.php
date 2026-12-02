<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name', 'key', 'description', 'icon', 'enabled', 'sort_order', 'configuration',
])]
class Escalation extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'sort_order' => 'integer',
            'configuration' => 'array',
        ];
    }

    public function escalationCases(): HasMany
    {
        return $this->hasMany(EscalationCase::class);
    }

    /**
     * @param  Builder<Escalation>  $query
     */
    public function scopeEnabled(Builder $query): void
    {
        $query->where('enabled', true);
    }

    /**
     * @param  Builder<Escalation>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * The team the type escalates to; null when the type has none (the
     * escalation is then refused, never guessed).
     */
    public function configuredTeam(): ?string
    {
        $team = data_get($this->configuration, 'team');

        return filled($team) ? (string) $team : null;
    }

    public function defaultPriority(): string
    {
        $priority = data_get($this->configuration, 'priority');

        return filled($priority) ? (string) $priority : 'normal';
    }

    public function aiInstructions(): string
    {
        return trim((string) data_get($this->configuration, 'ai_instructions', ''));
    }
}
