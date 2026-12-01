<?php

use App\DataTransferObjects\GhlConversationListItem;
use App\Enums\ConversationStatus;
use App\Support\CompactNumber;
use App\Support\ConversationTime;
use Carbon\CarbonImmutable;

test('counts are shortened like GHL does', function (int $number, string $expected) {
    expect(CompactNumber::format($number))->toBe($expected);
})->with([
    'zero' => [0, '0'],
    'small' => [7, '7'],
    'under a thousand' => [999, '999'],
    'exactly a thousand' => [1000, '1K'],
    'one point two K' => [1216, '1.2K'],
    'cut, not rounded' => [1999, '1.9K'],
    'two thousand' => [2000, '2K'],
    'with a decimal' => [12500, '12.5K'],
    'large K' => [100000, '100K'],
    'edge of K' => [999999, '999.9K'],
    'a million' => [1000000, '1M'],
    'one point two M' => [1250000, '1.2M'],
    'negative is zero' => [-5, '0'],
]);

test('a time today is a clock time with AM or PM', function (string $at, string $expected) {
    config(['app.timezone' => 'UTC']);

    expect(ConversationTime::label(CarbonImmutable::parse($at), CarbonImmutable::parse('2026-08-16T20:00:00Z')))->toBe($expected);
})->with([
    'just after midnight' => ['2026-08-16T00:49:00Z', '12:49 AM'],
    'morning' => ['2026-08-16T09:05:00Z', '9:05 AM'],
    'noon' => ['2026-08-16T12:00:00Z', '12:00 PM'],
    'evening' => ['2026-08-16T19:59:00Z', '7:59 PM'],
]);

test('an earlier day is a short date and an earlier year includes the year', function (string $at, string $expected) {
    config(['app.timezone' => 'UTC']);

    expect(ConversationTime::label(CarbonImmutable::parse($at), CarbonImmutable::parse('2026-08-16T20:00:00Z')))->toBe($expected);
})->with([
    'yesterday' => ['2026-08-15T23:59:00Z', 'Aug 15'],
    'earlier this year' => ['2026-01-02T10:00:00Z', 'Jan 2'],
    'last year' => ['2025-12-31T10:00:00Z', 'Dec 31, 2025'],
]);

test('the day boundary follows the app time zone', function () {
    config(['app.timezone' => 'Asia/Jakarta']);

    $label = ConversationTime::label(CarbonImmutable::parse('2026-08-16T17:30:00Z'), CarbonImmutable::parse('2026-08-17T03:00:00Z'));

    expect($label)->toBe('12:30 AM');
});

test('there is no label without a time', function () {
    expect(ConversationTime::label(null))->toBe('');
});

test('the list item data carries the label next to the relative text', function () {
    config(['app.timezone' => 'UTC']);
    $this->travelTo(CarbonImmutable::parse('2026-08-16T12:00:00Z'));

    $item = new GhlConversationListItem(
        ghlConversationId: 'c1',
        contactName: 'Budi',
        contactEmail: null,
        contactPhone: null,
        channelLabel: 'Email',
        preview: 'Halo',
        lastActivityAt: CarbonImmutable::parse('2026-08-16T00:49:00Z'),
        isRead: false,
        isStarred: false,
        status: ConversationStatus::PendingReview,
        hasDraft: false,
        unreadCount: 2,
    );

    expect($item->toArray())->toHaveKeys(['last_activity_at', 'last_activity_human', 'last_activity_label'])
        ->and($item->toArray()['last_activity_label'])->toBe('12:49 AM');
});
