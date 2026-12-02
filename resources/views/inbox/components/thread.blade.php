@php
    $name = $conversation->contact_name ?: ($conversation->contact_email ?: ($conversation->contact_phone ?: 'Tanpa nama'));
    $initials = collect(preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY))
        ->pipe(fn ($words) => $words->count() > 1 ? [$words->first(), $words->last()] : [$words->first()])
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');
    $statusLabels = [
        'pending_review' => 'Menunggu review',
        'replied' => 'Dibalas',
        'closed' => 'Selesai',
    ];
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
            @if ($conversation->contact_email || $conversation->contact_phone)
                <small class="text-muted text-truncate d-block">{{ $conversation->contact_email ?: $conversation->contact_phone }}</small>
            @endif
        </div>
        <select class="form-select form-select-sm thread-status" data-status-select aria-label="Status percakapan"
                data-url="{{ route('inbox.status', $conversation->ghl_conversation_id) }}">
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected($conversation->status === $status)>{{ $statusLabels[$status->value] ?? $status->value }}</option>
            @endforeach
        </select>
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
</div>

<div class="conversations-panel-body thread-messages" id="threadMessages">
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
