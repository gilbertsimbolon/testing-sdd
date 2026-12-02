<?php

namespace App\Http\Controllers;

use App\Enums\Escalation\EscalationPriority;
use App\Enums\Escalation\EscalationStatus;
use App\Enums\Escalation\EscalationTeam;
use App\Models\EscalationCase;
use App\Services\Escalation\EscalationCaseService;
use App\Services\Escalation\EscalationTextRenderer;
use App\Models\Escalation;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class EscalationCaseController extends Controller
{
    public function __construct(
        private EscalationCaseService $cases,
        private EscalationTextRenderer $renderer,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'team' => ['nullable', Rule::enum(EscalationTeam::class)],
            'status' => ['nullable', Rule::enum(EscalationStatus::class)],
            'priority' => ['nullable', Rule::enum(EscalationPriority::class)],
            'type' => ['nullable', 'string', 'max:255'],
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $cases = EscalationCase::query()
            ->with(['escalation', 'conversation'])
            ->when($filters['team'] ?? null, fn ($query, $team) => $query->where('team', $team))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['priority'] ?? null, fn ($query, $priority) => $query->where('priority', $priority))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->whereHas('escalation', fn ($escalation) => $escalation->where('key', $type)))
            ->when($filters['q'] ?? null, function ($query, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';

                $query->where(fn ($inner) => $inner
                    ->where('customer_name', 'like', $like)
                    ->orWhere('customer_email', 'like', $like)
                    ->orWhere('reason', 'like', $like)
                    ->orWhere('product', 'like', $like));
            })
            ->orderByRaw("case when status in ('resolved', 'closed') then 1 else 0 end")
            ->orderByDesc('escalated_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('escalations.index', [
            'cases' => $cases,
            'filters' => $filters,
            'activeType' => filled($filters['type'] ?? null) ? Escalation::query()->where('key', $filters['type'])->first() : null,
        ]);
    }

    public function show(Request $request, EscalationCase $escalationCase): View
    {
        $case = $escalationCase->load(['escalation', 'conversation', 'creator', 'events.user']);
        $data = $this->renderer->dataForCase($case, $request->user());
        $type = $case->escalation ?? new Escalation;

        return view('escalations.show', [
            'case' => $case,
            'texts' => $this->renderer->texts($type, $data),
            'emails' => collect(Escalation::EMAIL_KINDS)->mapWithKeys(fn (string $kind): array => [$kind => $this->renderer->email($type, $kind, $data)])->all(),
        ]);
    }

    public function notify(Request $request, EscalationCase $escalationCase, string $kind): RedirectResponse
    {
        abort_unless(in_array($kind, Escalation::EMAIL_KINDS, true), 404);

        $data = $request->validate([
            'subject' => ['nullable', 'string', 'max:998'],
            'body' => ['nullable', 'string', 'max:10000'],
        ]);

        try {
            $this->cases->notify($escalationCase->loadMissing(['escalation', 'conversation']), $kind, $data['subject'] ?? null, $data['body'] ?? null, $request->user());
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal mengirim email ke customer: '.$e->getMessage());
        }

        return back()->with('success', 'Email terkirim ke customer dan tercatat di timeline.');
    }

    public function updateStatus(Request $request, EscalationCase $escalationCase): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(EscalationStatus::class)],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->cases->changeStatus($escalationCase, EscalationStatus::from($data['status']), $request->user(), $data['note'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Status escalation diperbarui.');
    }

    public function updatePriority(Request $request, EscalationCase $escalationCase): RedirectResponse
    {
        $data = $request->validate(['priority' => ['required', Rule::enum(EscalationPriority::class)]]);

        $this->cases->changePriority($escalationCase, EscalationPriority::from($data['priority']), $request->user());

        return back()->with('success', 'Prioritas escalation diubah.');
    }

    public function addNote(Request $request, EscalationCase $escalationCase): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:5000']]);

        $this->cases->addNote($escalationCase, $data['note'], $request->user());

        return back()->with('success', 'Catatan internal ditambahkan.');
    }

    public function customerUpdate(Request $request, EscalationCase $escalationCase): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['nullable', 'string', 'max:998'],
            'body' => ['required', 'string', 'max:10000'],
        ]);

        try {
            $this->cases->sendCustomerUpdate($escalationCase->loadMissing('conversation'), $data['subject'] ?? null, $data['body'], $request->user());
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal mengirim update ke customer: '.$e->getMessage())->withInput();
        }

        return back()->with('success', 'Update terkirim ke customer dan tercatat di timeline.');
    }

    public function resolve(Request $request, EscalationCase $escalationCase): RedirectResponse
    {
        $data = $request->validate(['resolution' => ['nullable', 'string', 'max:5000']]);

        $this->cases->resolve($escalationCase, $data['resolution'] ?? null, $request->user());

        return back()->with('success', 'Escalation ditandai Resolved.');
    }

    public function close(Request $request, EscalationCase $escalationCase): RedirectResponse
    {
        $this->cases->close($escalationCase, $request->user());

        return back()->with('success', 'Escalation ditutup (Closed).');
    }
}
