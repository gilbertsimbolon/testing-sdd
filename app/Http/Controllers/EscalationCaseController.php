<?php

namespace App\Http\Controllers;

use App\Enums\Escalation\EscalationPriority;
use App\Enums\Escalation\EscalationStatus;
use App\Enums\Escalation\EscalationTeam;
use App\Models\EscalationCase;
use App\Services\Escalation\EscalationCaseService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class EscalationCaseController extends Controller
{
    public function __construct(private EscalationCaseService $cases) {}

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

        return view('escalations.index', ['cases' => $cases, 'filters' => $filters]);
    }

    public function show(EscalationCase $escalationCase): View
    {
        return view('escalations.show', [
            'case' => $escalationCase->load(['escalation', 'conversation', 'creator', 'events.user']),
        ]);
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
