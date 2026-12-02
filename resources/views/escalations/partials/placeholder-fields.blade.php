@php
    $old = fn (string $field, mixed $default = null): mixed => ($useOld ?? false) ? old($field, $default) : $default;
    $locked = $placeholder?->is_system ?? false;
    $current = $old('source', $placeholder?->source?->value ?? 'ai');
    $suffix = $placeholder?->key ?? 'new';
@endphp
<div class="col-12 col-md-6">
    <label class="form-label mb-1" for="phLabel{{ $suffix }}">Nama</label>
    <input type="text" id="phLabel{{ $suffix }}" name="label" class="form-control form-control-sm" maxlength="255" required value="{{ $old('label', $placeholder?->label) }}">
</div>
<div class="col-12 col-md-6">
    <label class="form-label mb-1" for="phSource{{ $suffix }}">Sumber nilai</label>
    @if ($locked)
        <input type="text" class="form-control form-control-sm" value="{{ $placeholder->source->label() }}" disabled>
    @else
        <select id="phSource{{ $suffix }}" name="source" class="form-select form-select-sm" required>
            @foreach ($sources as $source)
                <option value="{{ $source->value }}" @selected($current === $source->value)>{{ $source->label() }}</option>
            @endforeach
        </select>
    @endif
</div>
<div class="col-12">
    <label class="form-label mb-1" for="phDescription{{ $suffix }}">Deskripsi</label>
    <input type="text" id="phDescription{{ $suffix }}" name="description" class="form-control form-control-sm" maxlength="2000" value="{{ $old('description', $placeholder?->description) }}">
</div>
@if (! $locked || $placeholder->source->value === 'ai')
    <div class="col-12">
        <label class="form-label mb-1" for="phAi{{ $suffix }}">AI Instruction <span class="text-muted">(sumber AI)</span></label>
        <textarea id="phAi{{ $suffix }}" name="ai_instruction" class="form-control form-control-sm" rows="3" maxlength="5000">{{ $old('ai_instruction', $placeholder?->ai_instruction) }}</textarea>
    </div>
@endif
@if (! $locked)
    <div class="col-12 col-md-6">
        <label class="form-label mb-1" for="phField{{ $suffix }}">Isian sistem <span class="text-muted">(sumber Sistem)</span></label>
        <select id="phField{{ $suffix }}" name="system_field" class="form-select form-select-sm">
            <option value="">-</option>
            @foreach ($systemFields as $field => $label)
                <option value="{{ $field }}" @selected($old('system_field', $placeholder?->system_field) === $field)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
@endif
<div class="col-12">
    <label class="form-label mb-1" for="phFormat{{ $suffix }}">Format</label>
    <textarea id="phFormat{{ $suffix }}" name="format" class="form-control form-control-sm" rows="3" maxlength="5000">{{ $old('format', $placeholder?->format) }}</textarea>
    <div class="form-text">Sumber AI/Sistem: <code>{value}</code> diganti nilainya (mis. <code>Salam, {value}</code>). Sumber Teks/format: isi teksnya, boleh memakai placeholder lain (mis. <code>Salam hangat,&#10;{agent_name}</code>).</div>
</div>
