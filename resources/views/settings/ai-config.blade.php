<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>AI Configuration - {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar bg-white border-bottom">
        <div class="container">
            <a class="navbar-brand" href="{{ route('dashboard') }}">
                <img src="{{ asset('img/logo.png') }}" alt="{{ config('app.name') }}" height="36">
            </a>
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
        </div>
    </nav>

    <main class="container py-4">
        <h4 class="mb-3">Settings &rarr; AI Configuration</h4>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-header">{{ $editing->exists ? 'Ubah Konfigurasi' : 'Tambah Konfigurasi' }}</div>
                    <div class="card-body">
                        <form id="ai-config-form" method="POST"
                              action="{{ $editing->exists ? route('settings.ai-config.update', $editing) : route('settings.ai-config.store') }}">
                            @csrf
                            @if ($editing->exists)
                                @method('PUT')
                            @endif
                            <input type="hidden" name="ai_model_id" value="{{ $editing->id }}">

                            <div class="mb-3">
                                <label class="form-label" for="name">Nama</label>
                                <input class="form-control" id="name" name="name" value="{{ old('name', $editing->name) }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="provider">Provider</label>
                                <select class="form-select" id="provider" name="provider" required>
                                    @foreach ($providers as $provider)
                                        <option value="{{ $provider->value }}" @selected(old('provider', $editing->provider?->value ?? 'openai') === $provider->value)>{{ $provider->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">API Key</label>
                                <div class="form-text mt-0 mb-2">
                                    API key tidak disimpan di database dan tidak bisa diubah dari halaman ini. Isi lewat file <code>.env</code> server, lalu muat ulang konfigurasi.
                                </div>
                                <ul class="list-unstyled small mb-0">
                                    @foreach ($providers as $provider)
                                        <li>
                                            <code>{{ $provider->apiKeyEnvVariable() }}</code>
                                            @if ($keyStatus[$provider->value])
                                                <span class="badge text-bg-success">Terisi</span>
                                            @else
                                                <span class="badge text-bg-warning">Belum diisi</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="base_url">Base URL</label>
                                <input class="form-control" id="base_url" name="base_url" value="{{ old('base_url', $editing->base_url) }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="model">Model</label>
                                <input class="form-control" id="model" name="model" value="{{ old('model', $editing->model) }}">
                            </div>
                            <div class="row">
                                <div class="col-6 mb-3">
                                    <label class="form-label" for="temperature">Temperature</label>
                                    <input class="form-control" type="number" step="0.01" min="0" max="2" id="temperature" name="temperature" value="{{ old('temperature', $editing->temperature ?? 0.3) }}" required>
                                </div>
                                <div class="col-6 mb-3">
                                    <label class="form-label" for="top_p">Top P</label>
                                    <input class="form-control" type="number" step="0.01" min="0" max="1" id="top_p" name="top_p" value="{{ old('top_p', $editing->top_p) }}">
                                </div>
                                <div class="col-6 mb-3">
                                    <label class="form-label" for="max_tokens">Max Tokens</label>
                                    <input class="form-control" type="number" min="1" max="1000000" id="max_tokens" name="max_tokens" value="{{ old('max_tokens', $editing->max_tokens ?? 2048) }}" required>
                                </div>
                                <div class="col-6 mb-3">
                                    <label class="form-label" for="timeout">Timeout (detik)</label>
                                    <input class="form-control" type="number" min="1" max="600" id="timeout" name="timeout" value="{{ old('timeout', $editing->timeout ?? 60) }}" required>
                                </div>
                                <div class="col-6 mb-3">
                                    <label class="form-label" for="presence_penalty">Presence Penalty</label>
                                    <input class="form-control" type="number" step="0.01" min="-2" max="2" id="presence_penalty" name="presence_penalty" value="{{ old('presence_penalty', $editing->presence_penalty) }}">
                                </div>
                                <div class="col-6 mb-3">
                                    <label class="form-label" for="frequency_penalty">Frequency Penalty</label>
                                    <input class="form-control" type="number" step="0.01" min="-2" max="2" id="frequency_penalty" name="frequency_penalty" value="{{ old('frequency_penalty', $editing->frequency_penalty) }}">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="reasoning_effort">Reasoning Effort</label>
                                <input class="form-control" id="reasoning_effort" name="reasoning_effort" value="{{ old('reasoning_effort', $editing->reasoning_effort) }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="response_format">Response Format</label>
                                <select class="form-select" id="response_format" name="response_format" required>
                                    @foreach ($responseFormats as $format)
                                        <option value="{{ $format->value }}" @selected(old('response_format', $editing->response_format?->value ?? 'text') === $format->value)>{{ $format->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-check mb-2">
                                <input type="hidden" name="enabled" value="0">
                                <input class="form-check-input" type="checkbox" id="enabled" name="enabled" value="1" @checked(old('enabled', $editing->exists ? $editing->enabled : true))>
                                <label class="form-check-label" for="enabled">Aktif</label>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="is_default" name="is_default" value="1" @checked(old('is_default', $editing->is_default))>
                                <label class="form-check-label" for="is_default">Jadikan konfigurasi utama</label>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">Simpan</button>
                                <button type="button" class="btn btn-outline-secondary" id="test-connection">Test Connection</button>
                                @if ($editing->exists)
                                    <a href="{{ route('settings.ai-config.index') }}" class="btn btn-link">Batal</a>
                                @endif
                            </div>
                            <div id="test-result" class="mt-3"></div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card shadow-sm">
                    <div class="card-header">Daftar Konfigurasi</div>
                    <ul class="list-group list-group-flush">
                        @forelse ($models as $item)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>{{ $item->name }}</strong>
                                    @if ($item->is_default)
                                        <span class="badge text-bg-success">Aktif</span>
                                    @endif
                                    @unless ($keyStatus[$item->provider->value])
                                        <span class="badge text-bg-warning">API key belum diisi di .env</span>
                                    @endunless
                                    @unless ($item->enabled)
                                        <span class="badge text-bg-secondary">Nonaktif</span>
                                    @endunless
                                    <div class="small text-muted">{{ $item->provider->label() }} &middot; {{ $item->model ?: $item->provider->defaultModel() }}</div>
                                </div>
                                <div class="d-flex gap-1">
                                    @unless ($item->is_default)
                                        <form method="POST" action="{{ route('settings.ai-config.activate', $item) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-success">Activate</button>
                                        </form>
                                    @endunless
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('settings.ai-config.index', ['edit' => $item->id]) }}">Edit</a>
                                    <form method="POST" action="{{ route('settings.ai-config.destroy', $item) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </div>
                            </li>
                        @empty
                            <li class="list-group-item text-muted">Belum ada konfigurasi AI.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </main>

    <script>
        document.getElementById('test-connection').addEventListener('click', async () => {
            const form = document.getElementById('ai-config-form');
            const output = document.getElementById('test-result');
            const body = new FormData(form);
            body.delete('_method');

            const response = await fetch(@json(route('settings.ai-config.test')), {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body,
            });
            const result = await response.json().catch(() => ({ success: false, message: 'Respons tidak valid.' }));

            output.className = 'mt-3 alert ' + (result.success ? 'alert-success' : 'alert-danger');
            output.textContent = result.message;
        });
    </script>
</body>
</html>
