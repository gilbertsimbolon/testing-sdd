@extends('layouts.app')

@section('title', 'Template Eskalasi')
@section('page-title', 'Template Eskalasi')

@php
    $teams = \App\Enums\Escalation\EscalationTeam::cases();
    $priorities = \App\Enums\Escalation\EscalationPriority::cases();
@endphp

@section('content')
    <ul class="nav nav-pills mb-3">
        <li class="nav-item"><a class="nav-link active" href="{{ route('escalations.types.index') }}">Template</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('escalations.types.placeholders.index') }}">Placeholder</a></li>
    </ul>

    <div class="card shadow-sm mb-3">
        <div class="card-header">Tambah template eskalasi</div>
        <div class="card-body">
            <p class="text-muted">
                Template menentukan tim tujuan dan prioritas kasus, petunjuk tambahan untuk ringkasan AI, template teks siap salin, dan template email ke customer. Daftar kasus tiap template ada di Conversations → Daftar Eskalasi.
                Template tanpa tim yang dikenal tidak dapat membuka kasus.
            </p>
            <form method="POST" action="{{ route('escalations.types.store') }}" class="row g-2">
                @csrf
                @include('escalations.partials.type-fields', ['type' => null])
                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm">Simpan template</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header">Template yang ada</div>
        <div class="list-group list-group-flush">
            @forelse ($types as $type)
                <details class="list-group-item" @if ($errors->any() && old('_type') == $type->id) open @endif>
                    <summary class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span>{{ $type->name }} <span class="text-muted small">({{ $type->key }})</span></span>
                        <span class="d-flex gap-1">
                            <span class="badge bg-label-secondary">{{ $type->configuredTeam() ? \App\Enums\Escalation\EscalationTeam::tryFrom($type->configuredTeam())?->label() ?? 'Tim tidak dikenal' : 'Tanpa tim' }}</span>
                            <span class="badge {{ $type->enabled ? 'bg-label-success' : 'bg-label-secondary' }}">{{ $type->enabled ? 'Aktif' : 'Nonaktif' }}</span>
                            <span class="badge bg-label-info">{{ $type->escalation_cases_count }} kasus</span>
                        </span>
                    </summary>
                    <form method="POST" action="{{ route('escalations.types.update', $type) }}" class="row g-2 mt-2">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_type" value="{{ $type->id }}">
                        @include('escalations.partials.type-fields', ['type' => $type])
                        <div class="col-12 form-check ms-2">
                            <input type="checkbox" class="form-check-input" id="enabled{{ $type->id }}" name="enabled" value="1" @checked($type->enabled)>
                            <label class="form-check-label" for="enabled{{ $type->id }}">Aktif (tampil di modal eskalasi)</label>
                        </div>
                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">Perbarui</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('escalations.types.destroy', $type) }}" class="mt-2" onsubmit="return confirm('Hapus template ini? Kasus yang sudah ada tetap tersimpan.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                    </form>
                </details>
            @empty
                <div class="list-group-item">
                    <div class="conversations-empty py-4">
                        <i class="bx bx-file"></i>
                        <p class="mb-0">Belum ada template eskalasi.</p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/escalation-types.js') }}?v={{ filemtime(public_path('js/escalation-types.js')) }}"></script>
@endpush
