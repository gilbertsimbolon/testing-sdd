<?php

namespace App\Http\Controllers;

use App\Enums\Escalation\EscalationPriority;
use App\Enums\Escalation\EscalationTeam;
use App\Models\Escalation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The escalation templates ("Template Eskalasi"): name, team, priority and the extra instructions the AI
 * summary of the thread gets (T7). A type without a known team cannot open cases.
 */
class EscalationTypeController extends Controller
{
    public function index(): View
    {
        return view('escalations.types', ['types' => Escalation::query()->ordered()->withCount('escalationCases')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Escalation::create([
            'name' => $data['name'],
            'key' => $this->uniqueKey($data['name']),
            'description' => $data['description'] ?? null,
            'enabled' => true,
            'sort_order' => (int) Escalation::query()->max('sort_order') + 1,
            'configuration' => $this->configuration($data, []),
        ]);

        return redirect()->route('escalations.types.index')->with('success', "Template eskalasi \"{$data['name']}\" berhasil dibuat.");
    }

    public function update(Request $request, Escalation $type): RedirectResponse
    {
        $data = $this->validated($request);

        $type->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'enabled' => $request->boolean('enabled'),
            'configuration' => $this->configuration($data, (array) $type->configuration),
        ]);

        return redirect()->route('escalations.types.index')->with('success', "Template eskalasi \"{$type->name}\" berhasil diperbarui.");
    }

    public function destroy(Escalation $type): RedirectResponse
    {
        $name = $type->name;
        $type->delete();

        return redirect()->route('escalations.types.index')->with('success', "Template eskalasi \"{$name}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'team' => ['required', Rule::enum(EscalationTeam::class)],
            'priority' => ['required', Rule::enum(EscalationPriority::class)],
            'ai_instructions' => ['nullable', 'string', 'max:5000'],
            'template_names' => ['nullable', 'array', 'max:20'],
            'template_names.*' => ['nullable', 'string', 'max:255'],
            'template_bodies' => ['nullable', 'array', 'max:20'],
            'template_bodies.*' => ['nullable', 'string', 'max:5000'],
            'in_progress_email_subject' => ['nullable', 'string', 'max:998'],
            'in_progress_email_body' => ['nullable', 'string', 'max:10000'],
            'approved_email_subject' => ['nullable', 'string', 'max:998'],
            'approved_email_body' => ['nullable', 'string', 'max:10000'],
            'rejected_email_subject' => ['nullable', 'string', 'max:998'],
            'rejected_email_body' => ['nullable', 'string', 'max:10000'],
        ]);
    }

    /**
     * Merges the form into the stored configuration; keys the form does not own stay as they are.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $existing
     * @return array<string, mixed>
     */
    private function configuration(array $data, array $existing): array
    {
        $templates = [];

        foreach ((array) ($data['template_bodies'] ?? []) as $index => $body) {
            if (trim((string) $body) === '') {
                continue;
            }

            $templates[] = ['name' => trim((string) ($data['template_names'][$index] ?? '')) ?: 'Template Teks', 'template' => (string) $body];
        }

        $configuration = array_merge($existing, [
            'team' => $data['team'],
            'priority' => $data['priority'],
            'ai_instructions' => trim((string) ($data['ai_instructions'] ?? '')),
            'templates' => $templates,
        ]);

        foreach (Escalation::EMAIL_KINDS as $kind) {
            foreach (['subject', 'body'] as $part) {
                $configuration["{$kind}_email_{$part}"] = trim((string) ($data["{$kind}_email_{$part}"] ?? ''));
            }
        }

        return $configuration;
    }

    private function uniqueKey(string $name): string
    {
        $base = Str::slug($name, '_') ?: 'eskalasi';
        $key = $base;
        $suffix = 1;

        while (Escalation::query()->where('key', $key)->exists()) {
            $key = $base.'_'.$suffix++;
        }

        return $key;
    }
}
