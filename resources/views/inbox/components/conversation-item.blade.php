@php
    $name = $item['contact_name'] ?: ($item['contact_email'] ?: ($item['contact_phone'] ?: 'Tanpa nama'));
    $unread = ! $item['is_read'];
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
        <span class="avatar"><span class="avatar-initial">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span></span>
        <span class="conversation-item-body">
            <span class="conversation-item-top">
                <span class="conversation-item-name text-truncate">{{ $name }}</span>
                <span class="conversation-item-aside">
                    @if ($item['last_activity_at'])
                        <time class="conversation-item-time text-muted" datetime="{{ $item['last_activity_at'] }}" data-conversation-time>{{ $item['last_activity_label'] }}</time>
                    @endif
                    @if ($unread)
                        <span class="badge bg-primary rounded-pill conversation-item-badge {{ $item['unread_count'] > 0 ? '' : 'is-dot' }}">{{ $item['unread_count'] > 0 ? \App\Support\CompactNumber::format($item['unread_count']) : '' }}</span>
                    @endif
                </span>
            </span>
            <span class="conversation-item-preview text-truncate">{{ $item['preview'] ?: 'Tidak ada pratinjau' }}</span>
            @if ($item['has_draft'] || $item['is_starred'])
                <span class="conversation-item-meta">
                    @if ($item['has_draft'])
                        <span class="badge bg-label-info">Draf AI</span>
                    @endif
                    @if ($item['is_starred'])
                        <i class="bx bxs-star text-warning" aria-label="Berbintang"></i>
                    @endif
                </span>
            @endif
        </span>
    </a>
</div>
