@php
    $suffix = $type?->id ?? 'new';
    $placeholders = app(\App\Services\Escalation\EscalationPlaceholderRegistry::class)->keys();
    $placeholders = collect($placeholders)->map(fn (string $key): string => '{'.$key.'}')->implode(' ');
    $texts = old('template_bodies') !== null
        ? collect(old('template_bodies'))->map(fn ($body, $i): array => ['name' => old('template_names.'.$i), 'template' => $body])->all()
        : ($type !== null ? collect((array) data_get($type->configuration, 'templates', []))->all() : []);
    $emailLabels = ['in_progress' => 'Sedang diproses', 'approved' => 'Disetujui / selesai', 'rejected' => 'Ditolak / dibatalkan'];
@endphp
<div class="col-12 col-md-6">
    <label class="form-label mb-1" for="typeName{{ $suffix }}">Nama</label>
    <input type="text" id="typeName{{ $suffix }}" name="name" class="form-control form-control-sm" maxlength="255" required
           value="{{ old('name', $type?->name) }}">
</div>
<div class="col-6 col-md-3">
    <label class="form-label mb-1" for="typeTeam{{ $suffix }}">Tim tujuan</label>
    <select id="typeTeam{{ $suffix }}" name="team" class="form-select form-select-sm" required>
        @foreach (\App\Enums\Escalation\EscalationTeam::cases() as $team)
            <option value="{{ $team->value }}" @selected(old('team', $type?->configuredTeam() ?? 'support') === $team->value)>{{ $team->label() }}</option>
        @endforeach
    </select>
</div>
<div class="col-6 col-md-3">
    <label class="form-label mb-1" for="typePriority{{ $suffix }}">Prioritas</label>
    <select id="typePriority{{ $suffix }}" name="priority" class="form-select form-select-sm" required>
        @foreach (\App\Enums\Escalation\EscalationPriority::cases() as $priority)
            <option value="{{ $priority->value }}" @selected(old('priority', $type?->defaultPriority() ?? 'normal') === $priority->value)>{{ $priority->label() }}</option>
        @endforeach
    </select>
</div>
<div class="col-12">
    <label class="form-label mb-1" for="typeDescription{{ $suffix }}">Deskripsi</label>
    <input type="text" id="typeDescription{{ $suffix }}" name="description" class="form-control form-control-sm" maxlength="2000"
           value="{{ old('description', $type?->description) }}">
</div>
<div class="col-12">
    <label class="form-label mb-1" for="typeInstructions{{ $suffix }}">Petunjuk untuk ringkasan AI (opsional)</label>
    <textarea id="typeInstructions{{ $suffix }}" name="ai_instructions" class="form-control form-control-sm" rows="3" maxlength="5000">{{ old('ai_instructions', $type?->aiInstructions()) }}</textarea>
</div>

<div class="col-12" data-text-templates>
    <div class="d-flex align-items-center justify-content-between mb-1">
        <span class="form-label mb-0">Template teks eskalasi</span>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-add-text-template>Tambah template teks</button>
    </div>
    <p class="text-muted small mb-2">
        Teks siap salin (mis. WhatsApp atau spreadsheet) yang muncul saat eskalasi dan di detail kasus.
        Kosong = format bawaan. Placeholder: <code>{{ $placeholders }}</code> (boleh juga <code>[reason]</code>). Kelola di <a href="{{ route('escalations.types.placeholders.index') }}">Placeholder</a>.
    </p>
    <div class="d-flex flex-column gap-2" data-text-template-list>
        @foreach ($texts as $text)
            @include('escalations.partials.text-template-row', ['name' => $text['name'] ?? '', 'template' => $text['template'] ?? ''])
        @endforeach
    </div>
    <template data-text-template-row>
        @include('escalations.partials.text-template-row', ['name' => '', 'template' => ''])
    </template>
</div>

<div class="col-12">
    <span class="form-label mb-1 d-block">Template email ke customer</span>
    <p class="text-muted small mb-2">Dikirim lewat GHL dari detail kasus. Kosong = teks bawaan. Placeholder sama seperti di atas.</p>
    <div class="d-flex flex-column gap-2">
        @foreach ($emailLabels as $kind => $label)
            <details class="border rounded p-2">
                <summary>{{ $label }}</summary>
                <input type="text" name="{{ $kind }}_email_subject" class="form-control form-control-sm mt-2" maxlength="998" placeholder="Subjek"
                       value="{{ old($kind.'_email_subject', data_get($type?->configuration, $kind.'_email_subject')) }}">
                <textarea name="{{ $kind }}_email_body" class="form-control form-control-sm mt-2" rows="5" maxlength="10000" placeholder="Isi email">{{ old($kind.'_email_body', data_get($type?->configuration, $kind.'_email_body')) }}</textarea>
            </details>
        @endforeach
    </div>
</div>
