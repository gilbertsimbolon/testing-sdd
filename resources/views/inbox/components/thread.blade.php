@php
    $name = $conversation->contact_name ?: ($conversation->contact_email ?: ($conversation->contact_phone ?: 'Tanpa nama'));
    $statusLabels = [
        'pending_review' => 'Menunggu review',
        'replied' => 'Dibalas',
        'closed' => 'Selesai',
    ];
@endphp
<div class="conversations-panel-header thread-header" data-ghl-conversation-id="{{ $conversation->ghl_conversation_id }}">
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-icon d-xl-none" data-inbox-back="list" aria-label="Kembali ke daftar">
            <i class="bx bx-chevron-left"></i>
        </button>
        <span class="avatar avatar-sm"><span class="avatar-initial">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span></span>
        <div class="min-w-0 flex-grow-1">
            <h2 class="h6 mb-0 text-truncate">{{ $name }}</h2>
            <small class="text-muted text-truncate d-block">{{ $conversation->contact_email ?: $conversation->contact_phone }}</small>
        </div>
        <button type="button" class="btn btn-icon" data-action="toggle-star" aria-label="Beri bintang"
                aria-pressed="{{ $conversation->is_starred ? 'true' : 'false' }}">
            <i class="bx {{ $conversation->is_starred ? 'bxs-star text-warning' : 'bx-star' }}"></i>
        </button>
        <button type="button" class="btn btn-icon" data-action="toggle-read" aria-label="Tandai belum dibaca">
            <i class="bx bx-envelope"></i>
        </button>
        <button type="button" class="btn btn-icon d-xl-none" data-inbox-show="info" aria-label="Lihat detail profil">
            <i class="bx bx-id-card"></i>
        </button>
    </div>
    <select class="form-select form-select-sm" data-status-select aria-label="Status percakapan"
            data-url="{{ route('inbox.status', $conversation->ghl_conversation_id) }}">
        @foreach ($statuses as $status)
            <option value="{{ $status->value }}" @selected($conversation->status === $status)>{{ $statusLabels[$status->value] ?? $status->value }}</option>
        @endforeach
    </select>
</div>

<div class="conversations-panel-body thread-messages" id="threadMessages">
    @forelse ($messages as $message)
        @include('inbox.components.message-bubble', ['message' => $message, 'isLastMessage' => $loop->last])
    @empty
        <div class="conversations-empty">
            <i class="bx bx-message-x"></i>
            <p class="mb-0">Belum ada pesan pada percakapan ini.</p>
        </div>
    @endforelse
</div>

@include('inbox.components.composer')
