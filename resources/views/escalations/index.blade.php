@extends('layouts.app')

@section('title', 'Eskalasi')
@section('page-title', 'Eskalasi')

@section('content')
    <div class="card shadow-sm">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span>Kasus Eskalasi@if ($activeType): {{ $activeType->name }}@endif</span>
            <span class="d-flex gap-2">
                <a href="{{ route('inbox.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bx bx-chevron-left me-1"></i>Conversations</a>
            @can('manage ai center')
                <a href="{{ route('escalations.types.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="bx bx-cog me-1"></i>Template Eskalasi
                </a>
            @endcan
            </span>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('escalations.index') }}" class="row g-2 mb-3" id="escalationFilter">
                <div class="col-12 col-md-4">
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Cari customer, email, alasan, produk">
                </div>
                <div class="col-6 col-md-2">
                    <select name="status" class="form-select form-select-sm" aria-label="Status">
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\Escalation\EscalationStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="team" class="form-select form-select-sm" aria-label="Tim">
                        <option value="">Semua tim</option>
                        @foreach (\App\Enums\Escalation\EscalationTeam::cases() as $team)
                            <option value="{{ $team->value }}" @selected(($filters['team'] ?? '') === $team->value)>{{ $team->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="priority" class="form-select form-select-sm" aria-label="Prioritas">
                        <option value="">Semua prioritas</option>
                        @foreach (\App\Enums\Escalation\EscalationPriority::cases() as $priority)
                            <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? '') === $priority->value)>{{ $priority->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                    <a href="{{ route('escalations.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
                @if (! empty($filters['type']))
                    <input type="hidden" name="type" value="{{ $filters['type'] }}">
                @endif
            </form>

            @if ($cases->isEmpty())
                <div class="conversations-empty py-5">
                    <i class="bx bx-error-circle"></i>
                    <p class="mb-0">Belum ada kasus eskalasi.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Kasus</th>
                                <th>Tim</th>
                                <th>Prioritas</th>
                                <th>Status</th>
                                <th>Dieskalasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cases as $case)
                                <tr>
                                    <td>
                                        <a href="{{ route('escalations.show', $case) }}">{{ $case->caseName() }}</a>
                                        <div class="text-muted small text-truncate" style="max-width: 28rem">{{ $case->reason }}</div>
                                    </td>
                                    <td>{{ $case->team->label() }}</td>
                                    <td><span class="badge {{ $case->priority->badgeClass() }}">{{ $case->priority->label() }}</span></td>
                                    <td><span class="badge {{ $case->status->badgeClass() }}">{{ $case->status->label() }}</span></td>
                                    <td class="text-nowrap">{{ $case->escalated_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $cases->links() }}</div>
            @endif
        </div>
    </div>
@endsection
