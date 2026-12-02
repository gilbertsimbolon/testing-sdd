<?php

namespace App\Http\Controllers;

use App\Enums\Escalation\PlaceholderSource;
use App\Models\EscalationPlaceholder;
use App\Services\Escalation\EscalationPlaceholderRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Placeholders for the text and email templates of escalations (SDD T8): each has a source (AI, system or
 * format text), so the owner can add values such as an agent signature that the AI never writes.
 */
class EscalationPlaceholderController extends Controller
{
    public function __construct(private EscalationPlaceholderRegistry $registry) {}

    public function index(): View
    {
        return view('escalations.placeholders', [
            'placeholders' => $this->registry->all(),
            'sources' => PlaceholderSource::cases(),
            'systemFields' => EscalationPlaceholder::SYSTEM_FIELDS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => [
                'required', 'string', 'max:60', 'regex:/^[a-z][a-z0-9_]*$/',
                Rule::notIn(array_keys(EscalationPlaceholder::builtIns())),
                Rule::unique('escalation_placeholders', 'key'),
            ],
            ...$this->rules(),
        ], ['key.regex' => 'Kunci hanya huruf kecil, angka, dan garis bawah, diawali huruf.', 'key.not_in' => 'Kunci ini sudah dipakai placeholder bawaan.']);

        EscalationPlaceholder::create($this->attributes($data) + [
            'key' => $data['key'],
            'is_system' => false,
            'sort_order' => (int) EscalationPlaceholder::query()->max('sort_order') + 1,
        ]);

        return back()->with('success', 'Placeholder ditambahkan.');
    }

    /**
     * A built-in placeholder that is not stored yet is stored on its first edit; its key and source stay.
     */
    public function update(Request $request, string $key): RedirectResponse
    {
        $current = $this->registry->all()->get($key);
        abort_if($current === null, 404);

        $data = $request->validate($this->rules($current->is_system));

        $attributes = $this->attributes($data, $current->is_system ? $current->source : null);

        if ($current->exists) {
            $current->update($attributes);
        } else {
            EscalationPlaceholder::create($attributes + ['key' => $key, 'is_system' => $current->is_system, 'sort_order' => (int) EscalationPlaceholder::query()->max('sort_order') + 1]);
        }

        return back()->with('success', 'Placeholder disimpan.');
    }

    public function destroy(string $key): RedirectResponse
    {
        $placeholder = EscalationPlaceholder::query()->where('key', $key)->first();
        abort_if($placeholder === null, 404);

        if ($placeholder->is_system) {
            return back()->with('error', 'Placeholder bawaan tidak dapat dihapus.');
        }

        $placeholder->delete();

        return back()->with('success', 'Placeholder dihapus. Template yang masih memakainya akan menampilkan teks aslinya.');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(bool $lockSource = false): array
    {
        return [
            'label' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'source' => [$lockSource ? 'nullable' : 'required', Rule::enum(PlaceholderSource::class)],
            'ai_instruction' => ['nullable', 'string', 'max:5000', Rule::requiredIf(fn (): bool => ! $lockSource && request('source') === PlaceholderSource::Ai->value)],
            'system_field' => ['nullable', Rule::in(array_keys(EscalationPlaceholder::SYSTEM_FIELDS)), Rule::requiredIf(fn (): bool => ! $lockSource && request('source') === PlaceholderSource::System->value)],
            'format' => ['nullable', 'string', 'max:5000', Rule::requiredIf(fn (): bool => ! $lockSource && request('source') === PlaceholderSource::Text->value)],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, ?PlaceholderSource $fixedSource = null): array
    {
        $source = $fixedSource ?? PlaceholderSource::from($data['source']);

        return [
            'label' => trim($data['label']),
            'description' => filled($data['description'] ?? null) ? trim($data['description']) : null,
            'source' => $source,
            'ai_instruction' => $source === PlaceholderSource::Ai ? trim((string) ($data['ai_instruction'] ?? '')) : null,
            'system_field' => $source === PlaceholderSource::System ? ($data['system_field'] ?? null) : null,
            'format' => filled($data['format'] ?? null) ? (string) $data['format'] : null,
        ];
    }
}
