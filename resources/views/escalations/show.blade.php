@extends('layouts.app')

@section('title', $case->caseName())
@section('page-title', 'Eskalasi')

@section('content')
    <a href="{{ route('escalations.index', array_filter(['type' => $case->escalation?->key])) }}" class="btn btn-link px-0 mb-2"><i class="bx bx-chevron-left"></i>Kembali ke daftar kasus</a>

    <div class="row g-3">
        <div class="col-12 col-xl-7">
            <div class="card shadow-sm mb-3">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span>{{ $case->caseName() }}</span>
                    <span class="d-flex gap-1">
                        <span class="badge {{ $case->status->badgeClass() }}">{{ $case->status->label() }}</span>
                        <span class="badge {{ $case->priority->badgeClass() }}">{{ $case->priority->label() }}</span>
                        <span class="badge bg-label-secondary">{{ $case->team->label() }}</span>
                    </span>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted">Customer</dt>
                        <dd class="col-sm-8">{{ $case->customerName() ?: '-' }}@if ($case->customer_email) <span class="text-muted">({{ $case->customer_email }})</span>@endif</dd>
                        <dt class="col-sm-4 text-muted">Produk</dt>
                        <dd class="col-sm-8">{{ $case->product ?: '-' }}</dd>
                        <dt class="col-sm-4 text-muted">Dieskalasi</dt>
                        <dd class="col-sm-8">{{ $case->escalated_at?->format('d M Y, H:i') ?? '-' }}@if ($case->creator) oleh {{ $case->creator->name }}@endif</dd>
                        <dt class="col-sm-4 text-muted">Percakapan</dt>
                        <dd class="col-sm-8">
                            @if ($case->conversation?->ghl_conversation_id)
                                <a href="{{ route('inbox.index', ['conversation' => $case->conversation->ghl_conversation_id]) }}">Buka di Inbox</a>
                            @else
                                -
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-header">Alasan dan detail masalah</div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="text-muted small">Alasan</div>
                        <p class="mb-1" style="white-space: pre-wrap">{{ $case->reason ?: '-' }}</p>
                        @if ($case->reason_id)<p class="text-muted small mb-0" style="white-space: pre-wrap">{{ $case->reason_id }}</p>@endif
                    </div>
                    <div>
                        <div class="text-muted small">Detail masalah</div>
                        <p class="mb-1" style="white-space: pre-wrap">{{ $case->problem_details ?: '-' }}</p>
                        @if ($case->problem_details_id)<p class="text-muted small mb-0" style="white-space: pre-wrap">{{ $case->problem_details_id }}</p>@endif
                    </div>
                    @if ($case->resolution)
                        <hr>
                        <div class="text-muted small">Resolusi</div>
                        <p class="mb-0" style="white-space: pre-wrap">{{ $case->resolution }}</p>
                    @endif
                    @if ($case->internal_notes)
                        <hr>
                        <div class="text-muted small">Catatan internal</div>
                        <p class="mb-0" style="white-space: pre-wrap">{{ $case->internal_notes }}</p>
                    @endif
                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-header">Teks eskalasi</div>
                <div class="card-body d-flex flex-column gap-3">
                    @foreach ($texts as $text)
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="text-muted small">{{ $text['name'] }}</span>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-copy="{{ $text['text'] }}">Salin</button>
                            </div>
                            <pre class="mb-0 small border rounded p-2" style="white-space: pre-wrap">{{ $text['text'] }}</pre>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header">Linimasa</div>
                <ul class="list-group list-group-flush">
                    @forelse ($case->events->sortByDesc('id') as $event)
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between gap-2">
                                <span class="badge bg-label-secondary">{{ str_replace('_', ' ', $event->type) }}</span>
                                <span class="text-muted small">{{ $event->created_at?->format('d M Y, H:i') }} · {{ $event->user?->name ?? 'Sistem' }}</span>
                            </div>
                            @if ($event->body)<div class="mt-1" style="white-space: pre-wrap">{{ $event->body }}</div>@endif
                            @if (! empty($event->meta['from']) && ! empty($event->meta['to']))
                                <div class="text-muted small">{{ $event->meta['from'] }} → {{ $event->meta['to'] }}</div>
                            @endif
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Belum ada aktivitas.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="card shadow-sm mb-3">
                <div class="card-header">Status dan prioritas</div>
                <div class="card-body d-flex flex-column gap-3">
                    <form method="POST" action="{{ route('escalations.status', $case) }}" class="d-flex flex-column gap-2">
                        @csrf
                        @method('PUT')
                        <label for="caseStatus" class="form-label mb-0">Status</label>
                        <select id="caseStatus" name="status" class="form-select form-select-sm">
                            @foreach (\App\Enums\Escalation\EscalationStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected($case->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="note" class="form-control form-control-sm" maxlength="2000" placeholder="Catatan perubahan (opsional)">
                        <button type="submit" class="btn btn-primary btn-sm align-self-start">Ubah status</button>
                    </form>
                    <form method="POST" action="{{ route('escalations.priority', $case) }}" class="d-flex flex-column gap-2">
                        @csrf
                        @method('PUT')
                        <label for="casePriority" class="form-label mb-0">Prioritas</label>
                        <select id="casePriority" name="priority" class="form-select form-select-sm">
                            @foreach (\App\Enums\Escalation\EscalationPriority::cases() as $priority)
                                <option value="{{ $priority->value }}" @selected($case->priority === $priority)>{{ $priority->label() }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-outline-primary btn-sm align-self-start">Ubah prioritas</button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-header">Catatan internal</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('escalations.notes', $case) }}" class="d-flex flex-column gap-2">
                        @csrf
                        <textarea name="note" class="form-control form-control-sm" rows="3" maxlength="5000" required placeholder="Tulis catatan untuk tim"></textarea>
                        <button type="submit" class="btn btn-outline-primary btn-sm align-self-start">Tambah catatan</button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-header">Kirim update ke customer</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('escalations.customer-update', $case) }}" class="d-flex flex-column gap-2">
                        @csrf
                        <input type="text" name="subject" value="{{ old('subject') }}" class="form-control form-control-sm" maxlength="998" placeholder="Subjek (opsional, untuk email)">
                        <textarea name="body" class="form-control form-control-sm" rows="4" maxlength="10000" required placeholder="Isi pesan untuk customer">{{ old('body') }}</textarea>
                        <button type="submit" class="btn btn-primary btn-sm align-self-start">Kirim lewat GHL</button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-header">Kirim email template</div>
                <div class="card-body d-flex flex-column gap-2">
                    @foreach (['in_progress' => 'Sedang diproses', 'approved' => 'Disetujui (tandai Resolved)', 'rejected' => 'Ditolak (tutup kasus)'] as $kind => $label)
                        <details class="border rounded p-2">
                            <summary>{{ $label }}</summary>
                            <form method="POST" action="{{ route('escalations.notify', [$case, $kind]) }}" class="d-flex flex-column gap-2 mt-2">
                                @csrf
                                <input type="text" name="subject" class="form-control form-control-sm" maxlength="998" value="{{ $emails[$kind]['subject'] }}">
                                <textarea name="body" class="form-control form-control-sm" rows="8" maxlength="10000">{{ $emails[$kind]['body'] }}</textarea>
                                <button type="submit" class="btn btn-primary btn-sm align-self-start">Kirim lewat GHL</button>
                            </form>
                        </details>
                    @endforeach
                </div>
            </div>

            @if ($case->status->isActive())
                <div class="card shadow-sm">
                    <div class="card-header">Selesaikan kasus</div>
                    <div class="card-body d-flex flex-column gap-3">
                        <form method="POST" action="{{ route('escalations.resolve', $case) }}" class="d-flex flex-column gap-2">
                            @csrf
                            <textarea name="resolution" class="form-control form-control-sm" rows="2" maxlength="5000" placeholder="Resolusi (opsional)"></textarea>
                            <button type="submit" class="btn btn-success btn-sm align-self-start">Tandai Resolved</button>
                        </form>
                        <form method="POST" action="{{ route('escalations.close', $case) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Tutup (Closed)</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/inbox-copy.js') }}?v={{ filemtime(public_path('js/inbox-copy.js')) }}"></script>
@endpush
