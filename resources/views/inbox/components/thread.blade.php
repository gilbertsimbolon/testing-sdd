@php
    $name = $conversation->contact_name ?: ($conversation->contact_email ?: ($conversation->contact_phone ?: 'Tanpa nama'));
    $nameWords = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    $initials = mb_strtoupper(mb_substr($nameWords[0], 0, 1).(count($nameWords) > 1 ? mb_substr(end($nameWords), 0, 1) : ''));
    $today = now()->startOfDay();
    $previousDay = null;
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
        <button type="button" class="btn btn-icon d-xl-none" data-inbox-show="info" aria-label="Lihat detail profil">
            <i class="bx bx-id-card"></i>
        </button>
    </div>
</div>

<div class="conversations-panel-body thread-messages" id="threadMessages">
    @php
        $status = $threadStatus ?? [];
        $incomplete = ($status['failed_page'] ?? false) || ($status['unloaded_emails'] ?? 0) > 0;
        $olderMissing = $status['reached_page_limit'] ?? false;
        $unloadedEmails = (int) ($status['unloaded_emails'] ?? 0);
        $incompleteText = 'Sebagian pesan tidak berhasil diambil dari GoHighLevel'.($unloadedEmails > 0 ? " ({$unloadedEmails} email tanpa isi)" : '').'.';
    @endphp
    @if ($incomplete || $olderMissing)
        <div class="alert alert-warning thread-notice d-flex align-items-center gap-2 mb-0" role="alert" data-thread-notice>
            <i class="bx bx-error-circle"></i>
            <span class="flex-grow-1">
                @if ($incomplete)
                    {{ $incompleteText }}
                @else
                    Hanya pesan terbaru yang ditampilkan; pesan yang lebih lama tidak dimuat.
                @endif
            </span>
            @if ($incomplete)
                <button type="button" class="btn btn-sm btn-outline-secondary" data-thread-retry>Coba lagi</button>
            @endif
        </div>
    @endif
    @forelse ($messages as $message)
        @php
            $day = $message->sent_at?->copy()->startOfDay();
            $dayKey = $day?->toDateString();
        @endphp
        @if ($dayKey !== null && $dayKey !== $previousDay)
            @php
                $dayLabel = match (true) {
                    $day->equalTo($today) => 'Today',
                    $day->equalTo($today->copy()->subDay()) => 'Yesterday',
                    $day->year === $today->year => $day->format('M j'),
                    default => $day->format('M j, Y'),
                };
                $previousDay = $dayKey;
            @endphp
            <div class="thread-day" data-thread-day="{{ $dayKey }}"><span><i class="bx bx-calendar"></i> {{ $dayLabel }}</span></div>
        @endif
        @include('inbox.components.message-bubble', ['message' => $message, 'isLastMessage' => $loop->last])
    @empty
        <div class="conversations-empty">
            <i class="bx bx-message-x"></i>
            <p class="mb-0">Belum ada pesan pada percakapan ini.</p>
        </div>
    @endforelse
</div>

@include('inbox.components.composer')
