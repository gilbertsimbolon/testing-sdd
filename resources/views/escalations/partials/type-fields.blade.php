@php($suffix = $type?->id ?? 'new')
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
