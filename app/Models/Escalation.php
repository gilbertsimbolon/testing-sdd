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
    /** Handling steps that send an email to the customer. */
    public const EMAIL_KINDS = ['in_progress', 'approved', 'rejected'];

    public const DEFAULT_TEXT_TEMPLATE = "🚨 *{type}* 🚨\n━━━━━━━━━━━━━━━━━━━━\n👤 *Customer:* {customer_name} ({customer_email})\n📦 *Product:* {product_name}\n🏷️ *Reason:* {reason}\n⚠️ *Priority:* {priority}\n👥 *Team:* {team}\n📝 *Problem Details:*\n{problem_details}\n\n📅 *Date:* {date}\n🔗 *Link:* {case_url}\n━━━━━━━━━━━━━━━━━━━━";

    /** @var array<string, array{subject: string, body: string}> */
    public const DEFAULT_EMAILS = [
        'in_progress' => [
            'subject' => '[Update] We are currently processing your request: {reason}',
            'body' => "Hi {customer_name},\n\nWe wanted to let you know that your request regarding {reason} ({product_name}) has been received and is currently being processed by our {team} team.\n\nWe are actively working on this and will follow up with you as soon as there is an update.\n\nThank you for your patience and understanding.\n\nBest regards,\n{agent_name}",
        ],
        'approved' => [
            'subject' => '[Approved] Your request regarding {reason} has been approved',
            'body' => "Hi {customer_name},\n\nGreat news! Your request regarding {reason} ({product_name}) has been approved and processed by our team.\n\nIf you have any further questions or need additional assistance, feel free to reply directly to this email.\n\nThank you for your patience and cooperation.\n\nBest regards,\n{agent_name}",
        ],
        'rejected' => [
            'subject' => '[Update] Regarding your request for {reason}',
            'body' => "Hi {customer_name},\n\nThank you for contacting us regarding {reason} ({product_name}).\n\nAfter reviewing your case details and according to our policies, we regret to inform you that we are unable to approve this request at this time.\n\nIf you have any questions or would like further clarification, please feel free to reply directly to this email.\n\nBest regards,\n{agent_name}",
        ],
    ];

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

    /**
     * The text templates of the type (name + body with {placeholders}), or the default one when none is configured.
     *
     * @return array<int, array{name: string, template: string}>
     */
    public function textTemplates(): array
    {
        $templates = collect((array) data_get($this->configuration, 'templates', []))
            ->filter(fn (mixed $item): bool => is_array($item) && filled($item['template'] ?? null))
            ->map(fn (array $item): array => [
                'name' => filled($item['name'] ?? null) ? (string) $item['name'] : 'Template Teks',
                'template' => (string) $item['template'],
            ])
            ->values()
            ->all();

        return $templates !== [] ? $templates : [['name' => 'Format Teks Eskalasi', 'template' => self::DEFAULT_TEXT_TEMPLATE]];
    }

    /**
     * The email sent to the customer for a handling step (in_progress, approved, rejected); the default text when blank.
     *
     * @return array{subject: string, body: string}
     */
    public function emailTemplate(string $kind): array
    {
        $defaults = self::DEFAULT_EMAILS[$kind] ?? ['subject' => '', 'body' => ''];
        $subject = data_get($this->configuration, "{$kind}_email_subject");
        $body = data_get($this->configuration, "{$kind}_email_body");

        return [
            'subject' => filled($subject) ? (string) $subject : $defaults['subject'],
            'body' => filled($body) ? (string) $body : $defaults['body'],
        ];
    }
}
