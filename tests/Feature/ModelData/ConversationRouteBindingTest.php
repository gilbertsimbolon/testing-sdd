<?php

use App\Models\Conversation;

test('a numeric value resolves by local id first', function () {
    $conversation = Conversation::create(['ghl_conversation_id' => 'ghl-abc']);

    $resolved = (new Conversation)->resolveRouteBinding((string) $conversation->id);

    expect($resolved?->is($conversation))->toBeTrue();
});

test('a numeric value without a local row falls back to ghl_conversation_id', function () {
    $conversation = Conversation::create(['ghl_conversation_id' => '987654']);

    $resolved = (new Conversation)->resolveRouteBinding('987654');

    expect($resolved?->is($conversation))->toBeTrue();
});

test('a non numeric value resolves by ghl_conversation_id', function () {
    $conversation = Conversation::create(['ghl_conversation_id' => 'ghl-abc']);

    $resolved = (new Conversation)->resolveRouteBinding('ghl-abc');

    expect($resolved?->is($conversation))->toBeTrue();
});

test('an unknown value resolves to null so the route returns 404', function () {
    expect((new Conversation)->resolveRouteBinding('missing'))->toBeNull()
        ->and((new Conversation)->resolveRouteBinding('424242'))->toBeNull();
});
