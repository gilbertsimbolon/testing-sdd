@php
    $renderer = app(\App\Services\Inbox\EmailBodyRenderer::class);
    $isCustomer = $message->sender_type === \App\Enums\SenderType::Customer;
    $body = (string) $message->body;
    $mainSrcdoc = $quotedSrcdoc = $mainText = $quotedText = null;

    if ($renderer->looksLikeHtml($body)) {
        [$mainHtml, $quotedHtml] = $renderer->splitQuotedHistory($body);

        if (trim(strip_tags((string) $mainHtml)) === '') {
            $mainHtml = $body;
            $quotedHtml = null;
        }

        $mainSrcdoc = $renderer->toIframeSrcdoc($renderer->sanitizeHtml($mainHtml, $message->ghl_message_id));
        $quotedSrcdoc = $quotedHtml !== null ? $renderer->toIframeSrcdoc($renderer->sanitizeHtml($quotedHtml, $message->ghl_message_id)) : null;
    } else {
        [$mainText, $quotedText] = $renderer->splitQuotedPlainText($body);
        $mainText = $mainText !== '' ? $mainText : trim($body);
    }

    $contactName = isset($conversation) ? trim((string) $conversation->contact_name) : '';
    $sender = $message->sender_name
        ?: ($isCustomer && $contactName !== '' ? $contactName : ($message->sender_email ?: ($isCustomer ? 'Customer' : 'Agent')));
    $attachments = collect($message->attachments ?? [])
        ->filter(fn ($file) => is_array($file) && preg_match('#^https?://#i', (string) ($file['url'] ?? '')) === 1)
        ->values();

    $senderWords = preg_split('/\s+/u', trim($sender), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    $senderInitials = mb_strtoupper(mb_substr($senderWords[0], 0, 1).(count($senderWords) > 1 ? mb_substr(end($senderWords), 0, 1) : ''));
    $previewSource = (string) preg_replace('#<(style|script|head)\b.*?</\1>#is', ' ', $body);
    $preview = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($previewSource), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $expanded = (bool) ($isLastMessage ?? false);
    $recipients = collect((array) ($message->to ?? []))->filter(fn ($address) => is_string($address) && $address !== '')->values();
@endphp
<div class="message-bubble {{ $isCustomer ? 'is-customer' : 'is-agent' }}{{ $expanded ? ' is-open' : '' }}"
     data-message-id="{{ $message->ghl_message_id }}"
     data-sent-at="{{ $message->sent_at?->getTimestamp() }}"
     @if ($isLastMessage ?? false) data-last-message="1" @endif>
    <div class="message-bubble-bar">
        <span class="message-bubble-subject text-truncate">{{ $message->subject ?: ($isCustomer ? 'Pesan dari customer' : 'Balasan agent') }}</span>
        <button type="button" class="btn btn-icon message-bubble-expand" data-message-expand aria-label="Perbesar pesan" title="Perbesar pesan">
            <i class="bx bx-fullscreen"></i>
        </button>
        <button type="button" class="btn btn-icon message-bubble-toggle" data-message-toggle aria-expanded="{{ $expanded ? 'true' : 'false' }}"
                aria-label="Buka atau tutup isi pesan" title="Buka atau tutup isi pesan">
            <i class="bx bx-chevron-down"></i>
        </button>
    </div>

    <div class="message-bubble-head">
        <span class="avatar avatar-sm message-bubble-avatar">
            <span class="avatar-initial conversation-avatar-tone-{{ crc32($sender) % 4 }}">{{ $senderInitials }}</span>
            @if ($message->subject)
                <i class="bx bx-envelope conversation-item-channel" aria-hidden="true"></i>
            @endif
        </span>
        <div class="message-bubble-who min-w-0">
            <span class="message-bubble-sender text-truncate">{{ $sender }}</span>
            <span class="message-bubble-preview text-truncate">{{ $preview }}</span>
            @if ($recipients->isNotEmpty())
                <span class="message-bubble-to text-truncate">To: {{ $recipients->first() }}{{ $recipients->count() > 1 ? ' (+'.($recipients->count() - 1).')' : '' }}</span>
            @endif
        </div>
        <time class="message-bubble-time text-nowrap" datetime="{{ $message->sent_at?->toIso8601String() }}"
              title="{{ $message->sent_at?->format('d M Y H:i') }}">{{ $message->sent_at?->format('h:i A') }}</time>
    </div>

    <div class="message-bubble-content" @if (! $expanded) hidden @endif>
        @if ($message->sender_email && $message->sender_name)
            <small class="text-muted d-block text-truncate mb-1">&lt;{{ $message->sender_email }}&gt;</small>
        @endif

        @if ($mainSrcdoc !== null)
            <iframe class="message-bubble-frame" scrolling="no" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"
                    srcdoc="{{ $mainSrcdoc }}" title="Isi pesan" loading="lazy"></iframe>
            @if ($quotedSrcdoc !== null)
                <details class="message-bubble-quoted">
                    <summary>Tampilkan riwayat sebelumnya</summary>
                    <iframe class="message-bubble-frame" scrolling="no" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"
                            srcdoc="{{ $quotedSrcdoc }}" title="Riwayat pesan" loading="lazy"></iframe>
                </details>
            @endif
        @else
            <div class="message-bubble-text">{!! $renderer->formatPlainTextToHtml($mainText) !!}</div>
            @if ($quotedText)
                <details class="message-bubble-quoted">
                    <summary>Tampilkan riwayat sebelumnya</summary>
                    <div class="message-bubble-text">{!! $renderer->formatPlainTextToHtml($quotedText) !!}</div>
                </details>
            @endif
        @endif

        @if ($attachments->isNotEmpty())
            <div class="message-bubble-attachments">
                @foreach ($attachments as $file)
                    <a href="{{ $file['url'] }}" target="_blank" rel="noopener noreferrer nofollow" class="badge bg-label-secondary">
                        <i class="bx bx-paperclip"></i> Lampiran {{ $loop->iteration }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
