@extends('layouts.app')

@section('title', 'Placeholder Eskalasi')
@section('page-title', 'Eskalasi')

@section('content')
    <ul class="nav nav-pills mb-3">
        <li class="nav-item"><a class="nav-link" href="{{ route('escalations.types.index') }}">Template</a></li>
        <li class="nav-item"><a class="nav-link active" href="{{ route('escalations.types.placeholders.index') }}">Placeholder</a></li>
    </ul>

    <div class="card shadow-sm mb-3">
        <div class="card-header">Tambah placeholder</div>
        <div class="card-body">
            <p class="text-muted">
                Placeholder dipakai di template teks dan email sebagai <code>{kunci}</code> atau <code>[kunci]</code>.
                Sumbernya: <strong>AI</strong> (AI menulis nilainya dari percakapan sesuai AI Instruction), <strong>Sistem</strong> (diisi sistem, bukan AI, mis. nama agent) atau <strong>Teks / format</strong> (mis. signature).
            </p>
            <form method="POST" action="{{ route('escalations.types.placeholders.store') }}" class="row g-2">
                @csrf
                <div class="col-12 col-md-4">
                    <label class="form-label mb-1" for="phKeynew">Kunci</label>
                    <input type="text" id="phKeynew" name="key" class="form-control form-control-sm" maxlength="60" required placeholder="mis. signature" value="{{ old('key') }}">
                </div>
                @include('escalations.partials.placeholder-fields', ['placeholder' => null])
                <div class="col-12"><button type="submit" class="btn btn-primary btn-sm">Simpan placeholder</button></div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header">Placeholder yang ada</div>
        <div class="card-body d-flex flex-column gap-2">
            @foreach ($placeholders as $key => $placeholder)
                <details class="border rounded p-2">
                    <summary>
                        <code>{{ '{'.$key.'}' }}</code> {{ $placeholder->label }}
                        <span class="badge bg-label-secondary ms-1">{{ $placeholder->source->label() }}</span>
                        @if ($placeholder->is_system)<span class="badge bg-label-info ms-1">Bawaan</span>@endif
                    </summary>
                    <form method="POST" action="{{ route('escalations.types.placeholders.update', $key) }}" class="row g-2 mt-1">
                        @csrf
                        @method('PUT')
                        @include('escalations.partials.placeholder-fields', ['placeholder' => $placeholder])
                        <div class="col-12"><button type="submit" class="btn btn-primary btn-sm">Simpan</button></div>
                    </form>
                    @unless ($placeholder->is_system)
                        <form method="POST" action="{{ route('escalations.types.placeholders.destroy', $key) }}" class="mt-2" onsubmit="return confirm('Hapus placeholder ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                        </form>
                    @endunless
                </details>
            @endforeach
        </div>
    </div>
@endsection
