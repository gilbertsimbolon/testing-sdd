<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    configureGhl();
    Cache::flush();
    Sleep::fake();
    $this->agent = User::factory()->create()->assignRole('agent');
});

function searchRow(string $id, array $overrides = []): array
{
    return array_merge([
        'id' => $id,
        'contactId' => 'ct_'.$id,
        'contactName' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'phone' => '+62811',
        'lastMessageBody' => '<p>Mohon refund</p>',
        'lastMessageType' => 'TYPE_EMAIL',
        'unreadCount' => 1,
        'dateUpdated' => '2026-08-16T10:00:00Z',
    ], $overrides);
}

test('pressing Enter in the sidebar search bar reloads the page with q and the matches fill the conversation column', function () {
    Http::fake(['ghl.test/conversations/search*' => Http::response(['conversations' => [searchRow('c7', ['contactName' => 'Budi Hasil Cari'])], 'total' => 1])]);

    $this->actingAs($this->agent)->get(route('inbox.index', ['q' => 'budi']))
        ->assertOk()
        ->assertSee('Budi Hasil Cari')
        ->assertSee('name="q" value="budi"', false)
        ->assertSee('inbox-rail-btn is-active', false);

    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/conversations/search') && ghlQuery($request)['query'] === 'budi');
});

test('the search form is a plain GET form, so Enter submits it without any script', function () {
    Http::fake(['ghl.test/conversations/search*' => Http::response(['conversations' => [], 'total' => 0])]);

    $content = $this->actingAs($this->agent)->get(route('inbox.index'))->getContent();

    expect($content)->toContain('id="inboxSearchForm"')->toContain('method="GET"')
        ->not->toContain('inbox-search.js')->not->toContain('inboxSearchResults');
    expect(file_exists(public_path('js/inbox-search.js')))->toBeFalse();
});

test('no match shows the empty list message', function () {
    Http::fake(['ghl.test/conversations/search*' => Http::response(['conversations' => [], 'total' => 0])]);

    $this->actingAs($this->agent)->get(route('inbox.index', ['q' => 'tidak ada']))->assertOk()->assertSee('Belum ada percakapan.');
});

test('the old dropdown search endpoint is gone', function () {
    $this->actingAs($this->agent)->getJson('/inbox/search?q=budi')->assertNotFound();
});
