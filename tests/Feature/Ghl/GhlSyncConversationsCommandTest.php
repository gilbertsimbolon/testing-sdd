<?php

use App\Models\Conversation;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    configureGhl();
});

test('the sync refreshes the conversations already worked on, newest first, and creates none', function () {
    Conversation::factory()->create(['ghl_conversation_id' => 'c1', 'subject' => 'Lama', 'is_read' => true, 'is_starred' => true]);

    Http::fake(['ghl.test/conversations/search*' => Http::response(['conversations' => [
        ['id' => 'c1', 'contactName' => 'Budi', 'lastMessageBody' => 'Pesan baru', 'lastMessageDate' => '2026-12-02T08:00:00Z', 'unreadCount' => 1],
        ['id' => 'c2', 'contactName' => 'Tidak Dikenal', 'lastMessageDate' => '2026-12-02T07:00:00Z'],
    ]])]);

    $this->artisan('ghl:sync-conversations')->assertSuccessful();

    $anchor = Conversation::query()->where('ghl_conversation_id', 'c1')->first();

    expect($anchor->subject)->toBe('Pesan baru')
        ->and($anchor->last_message_at->toDateString())->toBe('2026-12-02')
        ->and($anchor->is_read)->toBeTrue()
        ->and($anchor->is_starred)->toBeTrue()
        ->and(Conversation::query()->where('ghl_conversation_id', 'c2')->exists())->toBeFalse();

    Http::assertSent(fn (Request $request) => ($request->data()['sortBy'] ?? null) === 'last_message_date' && ($request->data()['sort'] ?? null) === 'desc');
});

test('the sync is scheduled every minute without overlapping', function () {
    $event = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'ghl:sync-conversations'));

    expect($event)->not->toBeNull()->and($event->expression)->toBe('* * * * *')->and($event->withoutOverlapping)->toBeTrue();
});
