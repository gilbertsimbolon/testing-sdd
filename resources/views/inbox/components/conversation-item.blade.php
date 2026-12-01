@php
    $name = $item['contact_name'] ?: ($item['contact_email'] ?: ($item['contact_phone'] ?: 'Tanpa nama'));
    $unread = ! $item['is_read'];
    $link = route('inbox.index', array_filter([
        'conversation' => $item['ghl_conversation_id'],
        'filter' => request('filter') && request('filter') !== 'all' ? request('filter') : null,
        'q' => request('q'),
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
                <small class="conversation-item-time text-muted">{{ $item['last_activity_human'] }}</small>
            </span>
            <span class="conversation-item-preview text-truncate">{{ $item['preview'] ?: 'Tidak ada pratinjau' }}</span>
            <span class="conversation-item-meta">
                @if ($item['has_draft'])
                    <span class="badge bg-label-info">Draf AI</span>
                @endif
                @if ($item['is_starred'])
                    <i class="bx bxs-star text-warning" aria-label="Berbintang"></i>
                @endif
                @if ($unread && $item['unread_count'] > 0)
                    <span class="badge bg-primary rounded-pill ms-auto">{{ $item['unread_count'] }}</span>
                @elseif ($unread)
                    <span class="badge bg-primary rounded-pill ms-auto">&nbsp;</span>
                @endif
            </span>
        </span>
    </a>
</div>
