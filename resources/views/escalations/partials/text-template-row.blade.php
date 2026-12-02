<div class="border rounded p-2" data-text-template-item>
    <div class="d-flex gap-2 mb-2">
        <input type="text" name="template_names[]" class="form-control form-control-sm" maxlength="255" placeholder="Nama template (mis. WhatsApp)" value="{{ $name }}">
        <button type="button" class="btn btn-outline-danger btn-sm" data-remove-text-template aria-label="Hapus template teks">&times;</button>
    </div>
    <textarea name="template_bodies[]" class="form-control form-control-sm" rows="6" maxlength="5000" placeholder="Isi template">{{ $template }}</textarea>
</div>
