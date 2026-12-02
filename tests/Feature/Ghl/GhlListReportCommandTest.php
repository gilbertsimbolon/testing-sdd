<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

test('the list report prints what GHL returned and the time the inbox derives, newest first', function () {
    configureGhl();
    Http::fake(['ghl.test/conversations/search*' => Http::response(['total' => 1, 'conversations' => [
        ['id' => 'c1', 'contactName' => 'Budi', 'lastMessageType' => 'TYPE_EMAIL', 'unreadCount' => 2, 'lastMessageDate' => 1786874400000, 'dateUpdated' => 1786960800000],
    ]])]);

    $this->artisan('ghl:list-report')
        ->expectsOutputToContain('total reported by GHL: 1')
        ->expectsOutputToContain('c1')
        ->assertSuccessful();

    Http::assertSent(fn (Request $request) => ($request->data()['sortBy'] ?? null) === 'last_message_date' && ($request->data()['sort'] ?? null) === 'desc');
});
