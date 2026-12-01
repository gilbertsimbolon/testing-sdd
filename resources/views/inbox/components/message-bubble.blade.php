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

    $sender = $message->sender_name ?: ($message->sender_email ?: ($isCustomer ? 'Customer' : 'Agent'));
    $attachments = collect($message->attachments ?? [])
        ->filter(fn ($file) => is_array($file) && preg_match('#^https?://#i', (string) ($file['url'] ?? '')) === 1)
        ->values();
@endphp
<div class="message-bubble {{ $isCustomer ? 'is-customer' : 'is-agent' }}"
     data-message-id="{{ $message->ghl_message_id }}"
     data-sent-at="{{ $message->sent_at?->getTimestamp() }}"
     @if ($isLastMessage ?? false) data-last-message="1" @endif>
    <div class="message-bubble-head">
        <strong class="text-truncate">{{ $sender }}</strong>
        @if ($message->sender_email && $message->sender_name)
            <small class="text-muted text-truncate">&lt;{{ $message->sender_email }}&gt;</small>
        @endif
        <small class="text-muted ms-auto text-nowrap">{{ $message->sent_at?->format('d M Y H:i') }}</small>
    </div>

    @if ($message->subject)
        <div class="message-bubble-subject">{{ $message->subject }}</div>
    @endif

    @if ($mainSrcdoc !== null)
        <iframe class="message-bubble-frame" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"
                srcdoc="{{ $mainSrcdoc }}" title="Isi pesan" loading="lazy"></iframe>
        @if ($quotedSrcdoc !== null)
            <details class="message-bubble-quoted">
                <summary>Tampilkan riwayat sebelumnya</summary>
                <iframe class="message-bubble-frame" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"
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
