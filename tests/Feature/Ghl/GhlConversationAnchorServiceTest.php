<?php

use App\DataTransferObjects\ParsedGhlConversationData;
use App\Enums\ConversationStatus;
use App\Models\Conversation;
use App\Services\Ghl\GhlConversationAnchorService;
use Carbon\CarbonImmutable;

function ghlConversation(array $overrides = []): ParsedGhlConversationData
{
    $values = array_merge([
        'ghlConversationId' => 'c1',
        'ghlLocationId' => 'loc_1',
        'contactId' => 'ct_1',
        'contactName' => 'Budi Santoso',
        'contactEmail' => 'budi@example.com',
        'contactPhone' => '+62811',
        'subject' => 'Mohon refund',
        'channel' => 'TYPE_EMAIL',
        'unreadCount' => 2,
        'lastActivityAt' => CarbonImmutable::parse('2026-08-16T10:00:00Z'),
    ], $overrides);

    return new ParsedGhlConversationData(...$values);
}

function anchors(): GhlConversationAnchorService
{
    return app(GhlConversationAnchorService::class);
}

test('an anchor is created once per GHL conversation with its initial values', function () {
    $first = anchors()->findOrCreate(ghlConversation());
    $second = anchors()->findOrCreate(ghlConversation());

    expect(Conversation::count())->toBe(1)
        ->and($second->is($first))->toBeTrue()
        ->and($first->ghl_conversation_id)->toBe('c1')
        ->and($first->contact_name)->toBe('Budi Santoso')
        ->and($first->channel)->toBe('email')
        ->and($first->status)->toBe(ConversationStatus::PendingReview)
        ->and($first->is_read)->toBeFalse();
});

test('a read conversation in GHL starts as read', function () {
    $anchor = anchors()->findOrCreate(ghlConversation(['unreadCount' => 0]));

    expect($anchor->is_read)->toBeTrue();
});

test('a long preview is limited to 100 characters in the anchor', function () {
    $anchor = anchors()->findOrCreate(ghlConversation(['subject' => str_repeat('a', 300)]));

    expect(mb_strlen($anchor->subject))->toBeLessThanOrEqual(103);
});

test('the identity follows GHL on every load', function () {
    anchors()->findOrCreate(ghlConversation());

    $anchor = anchors()->findOrCreate(ghlConversation([
        'contactName' => 'Budi S.', 'contactEmail' => 'baru@example.com', 'contactPhone' => '+62899', 'contactId' => 'ct_2', 'ghlLocationId' => 'loc_2', 'channel' => 'TYPE_WHATSAPP',
    ]));

    expect(Conversation::count())->toBe(1)
        ->and($anchor->fresh()->contact_name)->toBe('Budi S.')
        ->and($anchor->fresh()->contact_email)->toBe('baru@example.com')
        ->and($anchor->fresh()->contact_phone)->toBe('+62899')
        ->and($anchor->fresh()->contact_id)->toBe('ct_2')
        ->and($anchor->fresh()->ghl_location_id)->toBe('loc_2')
        ->and($anchor->fresh()->channel)->toBe('whatsapp');
});

test('an empty live value never erases a stored identity value', function () {
    anchors()->findOrCreate(ghlConversation());

    anchors()->findOrCreate(ghlConversation(['contactName' => null, 'contactEmail' => '', 'contactPhone' => null, 'contactId' => null, 'channel' => null]));

    $anchor = Conversation::first();

    expect($anchor->contact_name)->toBe('Budi Santoso')
        ->and($anchor->contact_email)->toBe('budi@example.com')
        ->and($anchor->contact_phone)->toBe('+62811')
        ->and($anchor->contact_id)->toBe('ct_1')
        ->and($anchor->channel)->toBe('email');
});

test('the work status of the agent is never overwritten by GHL', function () {
    $anchor = anchors()->findOrCreate(ghlConversation());
    $anchor->update(['status' => ConversationStatus::Replied, 'is_read' => true, 'is_starred' => true]);

    $reloaded = anchors()->findOrCreate(ghlConversation(['unreadCount' => 5, 'contactName' => 'Nama Baru']));

    expect($reloaded->status)->toBe(ConversationStatus::Replied)
        ->and($reloaded->is_read)->toBeTrue()
        ->and($reloaded->is_starred)->toBeTrue()
        ->and($reloaded->contact_name)->toBe('Nama Baru');
});

test('find returns an existing anchor without creating one', function () {
    expect(anchors()->find('missing'))->toBeNull()
        ->and(Conversation::count())->toBe(0);

    $created = anchors()->findOrCreate(ghlConversation());

    expect(anchors()->find('c1')?->is($created))->toBeTrue();
});
