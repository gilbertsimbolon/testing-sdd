@php
    $name = $conversation->contact_name ?: ($conversation->contact_email ?: ($conversation->contact_phone ?: 'Tanpa nama'));
    $nameWords = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    $initials = mb_strtoupper(mb_substr($nameWords[0], 0, 1).(count($nameWords) > 1 ? mb_substr(end($nameWords), 0, 1) : ''));
@endphp
<div class="conversations-panel-header thread-header" data-ghl-conversation-id="{{ $conversation->ghl_conversation_id }}">
    <div class="thread-header-row">
        <button type="button" class="btn btn-icon d-xl-none" data-inbox-back="list" aria-label="Kembali ke daftar">
            <i class="bx bx-chevron-left"></i>
        </button>
        <span class="avatar avatar-sm"><span class="avatar-initial conversation-avatar-tone-{{ crc32($name) % 4 }}">{{ $initials }}</span></span>
        <div class="min-w-0 flex-grow-1">
            <h2 class="thread-header-name text-truncate">{{ $name }}</h2>
        </div>
        <button type="button" class="btn btn-icon" data-action="toggle-star" aria-label="Beri bintang"
                aria-pressed="{{ $conversation->is_starred ? 'true' : 'false' }}">
            <i class="bx {{ $conversation->is_starred ? 'bxs-star text-warning' : 'bx-star' }}"></i>
        </button>
        <button type="button" class="btn btn-icon" data-action="delete-conversation" aria-label="Hapus percakapan" title="Hapus percakapan">
            <i class="bx bx-trash"></i>
        </button>
        <button type="button" class="btn btn-icon" data-action="toggle-read" aria-pressed="{{ $conversation->is_read ? 'true' : 'false' }}"
                aria-label="{{ $conversation->is_read ? 'Tandai belum dibaca' : 'Tandai sudah dibaca' }}"
                title="{{ $conversation->is_read ? 'Tandai belum dibaca' : 'Tandai sudah dibaca' }}">
            <i class="bx {{ $conversation->is_read ? 'bx-envelope-open' : 'bx-envelope' }}"></i>
        </button>
        @can('manage escalations')
            <button type="button" class="btn btn-icon" id="threadEscalationButton" data-bs-toggle="modal" data-bs-target="#threadEscalationModal"
                    aria-label="Eskalasi" title="Eskalasi">
                <i class="bx bx-error-circle"></i>
            </button>
        @endcan
        <button type="button" class="btn btn-icon d-xl-none" data-inbox-show="info" aria-label="Lihat detail profil">
            <i class="bx bx-id-card"></i>
        </button>
    </div>
</div>

<div class="conversations-panel-body thread-messages" id="threadMessages">
    @php
        $status = $threadStatus ?? [];
        $incomplete = ($status['failed_page'] ?? false) || ($status['unloaded_emails'] ?? 0) > 0;
        $olderCursor = $status['next_cursor'] ?? null;
        $unloadedEmails = (int) ($status['unloaded_emails'] ?? 0);
        $incompleteText = 'Sebagian pesan tidak berhasil diambil dari GoHighLevel'.($unloadedEmails > 0 ? " ({$unloadedEmails} email tanpa isi)" : '').'.';
    @endphp
    @if ($incomplete)
        <div class="alert alert-warning thread-notice d-flex align-items-center gap-2 mb-0" role="alert" data-thread-notice>
            <i class="bx bx-error-circle"></i>
            <span class="flex-grow-1">{{ $incompleteText }}</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-thread-retry>Coba lagi</button>
        </div>
    @endif
    @if ($olderCursor)
        <div class="thread-older" data-thread-older data-older-url="{{ route('inbox.older', $conversation->ghl_conversation_id) }}" data-before="{{ $olderCursor }}">
            <div class="thread-skeleton-card"><div class="thread-skeleton-bar"><span class="skeleton-line w-50"></span></div>
                <div class="thread-skeleton-row"><span class="skeleton-line thread-skeleton-avatar"></span><div class="thread-skeleton-who"><span class="skeleton-line w-50"></span><span class="skeleton-line w-75"></span></div><span class="skeleton-line thread-skeleton-time"></span></div></div>
            <div class="thread-skeleton-card"><div class="thread-skeleton-bar"><span class="skeleton-line w-75"></span></div>
                <div class="thread-skeleton-row"><span class="skeleton-line thread-skeleton-avatar"></span><div class="thread-skeleton-who"><span class="skeleton-line w-50"></span><span class="skeleton-line"></span></div><span class="skeleton-line thread-skeleton-time"></span></div></div>
            <button type="button" class="btn btn-sm btn-outline-secondary thread-older-retry" data-older-retry>Gagal memuat pesan lama, coba lagi</button>
        </div>
    @endif
    @if ($messages->isEmpty())
        <div class="conversations-empty">
            <i class="bx bx-message-x"></i>
            <p class="mb-0">Belum ada pesan pada percakapan ini.</p>
        </div>
    @else
        @include('inbox.components.thread-messages', ['messages' => $messages, 'markLast' => true])
    @endif
</div>

@include('inbox.components.composer')
