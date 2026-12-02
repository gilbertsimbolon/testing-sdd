@extends('layouts.app')

@section('title', 'Placeholder Eskalasi')
@section('page-title', 'Placeholder Eskalasi')

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger py-2" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span>Placeholder</span>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#placeholderAddModal">
                <i class="bx bx-plus me-1"></i>Tambah placeholder
            </button>
        </div>
        <div class="card-body">
            <p class="text-muted">
                Dipakai di template teks dan email sebagai <code>{kunci}</code> atau <code>[kunci]</code>.
            </p>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kunci</th>
                            <th>Nama</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($placeholders as $key => $placeholder)
                            <tr>
                                <td><code>{{ '{'.$key.'}' }}</code></td>
                                <td>{{ $placeholder->label }}</td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#placeholderView-{{ $key }}">Lihat</button>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#placeholderEdit-{{ $key }}">Edit</button>
                                    @unless ($placeholder->is_system)
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#placeholderDelete-{{ $key }}">Hapus</button>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="placeholderAddModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form method="POST" action="{{ route('escalations.placeholders.store') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Tambah placeholder</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2">
                        <div class="col-12 col-md-6">
                            <label class="form-label mb-1" for="phKeynew">Kunci</label>
                            <input type="text" id="phKeynew" name="key" class="form-control form-control-sm" maxlength="60" required placeholder="mis. signature" value="{{ old('key') }}">
                        </div>
                        @include('escalations.partials.placeholder-fields', ['placeholder' => null, 'useOld' => true])
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    @foreach ($placeholders as $key => $placeholder)
        <div class="modal fade" id="placeholderView-{{ $key }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><code>{{ '{'.$key.'}' }}</code> {{ $placeholder->label }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-3">Sumber</dt>
                            <dd class="col-sm-9">{{ $placeholder->source->label() }}@if ($placeholder->is_system) <span class="badge bg-label-info ms-1">Bawaan</span>@endif</dd>
                            <dt class="col-sm-3">Deskripsi</dt>
                            <dd class="col-sm-9">{{ $placeholder->description ?: '-' }}</dd>
                            @if ($placeholder->source->value === 'ai')
                                <dt class="col-sm-3">AI Instruction</dt>
                                <dd class="col-sm-9" style="white-space: pre-wrap">{{ $placeholder->ai_instruction ?: '-' }}</dd>
                            @endif
                            @if ($placeholder->source->value === 'system')
                                <dt class="col-sm-3">Isian sistem</dt>
                                <dd class="col-sm-9">{{ $systemFields[$placeholder->system_field] ?? '-' }}</dd>
                            @endif
                            <dt class="col-sm-3">Format</dt>
                            <dd class="col-sm-9" style="white-space: pre-wrap">{{ $placeholder->format ?: '-' }}</dd>
                        </dl>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="placeholderEdit-{{ $key }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <form method="POST" action="{{ route('escalations.placeholders.update', $key) }}" class="modal-content">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">Edit <code>{{ '{'.$key.'}' }}</code></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-2">
                            @include('escalations.partials.placeholder-fields', ['placeholder' => $placeholder, 'useOld' => false])
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        @unless ($placeholder->is_system)
            <div class="modal fade" id="placeholderDelete-{{ $key }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <form method="POST" action="{{ route('escalations.placeholders.destroy', $key) }}" class="modal-content">
                        @csrf
                        @method('DELETE')
                        <div class="modal-header">
                            <h5 class="modal-title">Hapus placeholder</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            Hapus <code>{{ '{'.$key.'}' }}</code> ({{ $placeholder->label }})? Template yang masih memakainya akan menampilkan teks aslinya.
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                        </div>
                    </form>
                </div>
            </div>
        @endunless
    @endforeach
@endsection

@if ($errors->any() && old('key') !== null)
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                new bootstrap.Modal(document.getElementById('placeholderAddModal')).show();
            });
        </script>
    @endpush
@endif
