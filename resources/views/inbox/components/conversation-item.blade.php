@php
    $name = $item['contact_name'] ?: ($item['contact_email'] ?: ($item['contact_phone'] ?: 'Tanpa nama'));
    $unread = ! $item['is_read'];
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    $initials = mb_strtoupper(mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
    $avatarTone = crc32($name) % 4;
    $link = route('inbox.index', array_filter([
        'conversation' => $item['ghl_conversation_id'],
        'filter' => request('filter') && request('filter') !== 'all' ? request('filter') : null,
        'q' => request('q'),
        'sort' => in_array(request('sort'), ['oldest_all', 'latest_manual', 'oldest_manual'], true) ? request('sort') : null,
    ]));
@endphp
<div class="conversation-row {{ $unread ? 'is-unread' : '' }} {{ ($active ?? false) ? 'bg-label-primary' : '' }}"
     data-conversation-id="{{ $item['ghl_conversation_id'] }}"
     data-is-read="{{ $unread ? '0' : '1' }}">
    <input type="checkbox" class="form-check-input conversation-check" data-select-conversation
           value="{{ $item['ghl_conversation_id'] }}" aria-label="Pilih {{ $name }}">
    <a href="{{ $link }}" class="conversation-item">
        <span class="conversation-item-avatar">
            <span class="avatar"><span class="avatar-initial conversation-avatar-tone-{{ $avatarTone }}">{{ $initials }}</span></span>
            @if ($item['is_email'])
                <span class="conversation-item-channel" title="Email" aria-label="Email"><i class="bx bx-envelope"></i></span>
            @endif
        </span>
        <span class="conversation-item-body">
            <span class="conversation-item-top">
                <span class="conversation-item-name text-truncate">{{ $name }}</span>
                <span class="conversation-item-aside">
                    @if ($item['last_activity_at'])
                        <time class="conversation-item-time text-muted" datetime="{{ $item['last_activity_at'] }}" data-conversation-time>{{ $item['last_activity_label'] }}</time>
                    @endif
                    @if ($unread)
                        <span class="badge bg-primary conversation-item-badge {{ $item['unread_count'] > 0 ? '' : 'is-dot' }}">{{ $item['unread_count'] > 0 ? \App\Support\CompactNumber::format($item['unread_count']) : '' }}</span>
                    @endif
                </span>
            </span>
            <span class="conversation-item-line">
                <span class="conversation-item-preview text-truncate">{{ $item['preview'] ?: 'Tidak ada pratinjau' }}</span>
                @if ($item['is_starred'])
                    <i class="bx bxs-star text-warning conversation-item-star" data-row-star role="button" tabindex="0" aria-pressed="true" aria-label="Hapus bintang" title="Hapus bintang"></i>
                @else
                    <i class="bx bx-star conversation-item-star" data-row-star role="button" tabindex="0" aria-pressed="false" aria-label="Beri bintang" title="Beri bintang"></i>
                @endif
            </span>
            @if ($item['has_draft'])
                <span class="conversation-item-meta">
                    <span class="badge bg-label-info">Draf AI</span>
                </span>
            @endif
        </span>
    </a>
</div>
