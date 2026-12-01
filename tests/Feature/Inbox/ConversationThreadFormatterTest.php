<?php

use App\Enums\SenderType;
use App\Models\Message;
use App\Services\AiCenter\Support\ConversationThreadFormatter;
use Carbon\CarbonImmutable;

function threadMessage(SenderType $type, string $body, string $date = '2026-08-16 10:00:00'): Message
{
    return new Message(['sender_type' => $type, 'body' => $body, 'sent_at' => CarbonImmutable::parse($date)]);
}

function formatter(): ConversationThreadFormatter
{
    return app(ConversationThreadFormatter::class);
}

test('each message is a labelled line and messages are separated by a blank line', function () {
    $text = formatter()->format([
        threadMessage(SenderType::Customer, 'Mohon refund'),
        threadMessage(SenderType::Agent, 'Kami proses'),
        threadMessage(SenderType::System, 'Catatan sistem'),
    ]);

    expect($text)->toBe("Customer: Mohon refund\n\nAgent: Kami proses\n\nAgent: Catatan sistem");
});

test('timestamps are added in front of the label when asked for', function () {
    $text = formatter()->format([threadMessage(SenderType::Customer, 'Halo', '2026-08-05 10:00:00')], includeTimestamps: true);

    expect($text)->toBe('[Aug 5, 2026] Customer: Halo');
});

test('empty messages are dropped', function () {
    $text = formatter()->format(collect([
        threadMessage(SenderType::Customer, '   '),
        threadMessage(SenderType::Customer, '<p></p>'),
        threadMessage(SenderType::Agent, 'Ada isi'),
    ]));

    expect($text)->toBe('Agent: Ada isi');
});

test('quoted html history is removed and the body becomes plain text', function () {
    $text = formatter()->format([threadMessage(SenderType::Customer, '<p>Mohon <b>refund</b> segera</p><blockquote>Email lama yang panjang</blockquote>')]);

    expect($text)->toBe('Customer: Mohon refund segera');
});

test('quoted plain text history is removed', function () {
    $text = formatter()->format([threadMessage(SenderType::Customer, "Mohon refund\n\nOn Mon, Aug 16, 2026 at 10:00 AM Support <s@x.com> wrote:\n> sapaan lama")]);

    expect($text)->toBe('Customer: Mohon refund');
});

test('a body that is only a quote keeps its text instead of becoming empty', function () {
    $text = formatter()->format([threadMessage(SenderType::Customer, '<blockquote>Hanya kutipan</blockquote>')]);

    expect($text)->toBe('Customer: Hanya kutipan');
});

test('scripts never reach the transcript', function () {
    $text = formatter()->format([threadMessage(SenderType::Customer, '<p>Aman</p><script>alert(1)</script>')]);

    expect($text)->toBe('Customer: Aman');
});

test('an empty thread gives an empty string', function () {
    expect(formatter()->format([]))->toBe('');
});
