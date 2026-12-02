<?php

use App\Enums\ConversationStatus;
use App\Enums\DraftStatus;
use App\Models\Conversation;
use App\Models\Escalation;
use App\Models\Draft;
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
});

function inboxAgent(): User
{
    return User::factory()->create(['name' => 'Rina Agent'])->assignRole('agent');
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function ghlRow(string $id, array $overrides = []): array
{
    return array_merge([
        'id' => $id,
        'locationId' => 'loc_1',
        'contactId' => 'ct_'.$id,
        'contactName' => 'Customer '.$id,
        'email' => $id.'@example.com',
        'phone' => '+62811',
        'lastMessageBody' => '<p>Pesan terakhir '.$id.'</p>',
        'lastMessageType' => 'TYPE_EMAIL',
        'unreadCount' => 1,
        'dateUpdated' => '2026-08-16T10:00:00Z',
    ], $overrides);
}

/**
 * Fake a GHL account with conversation `c1` (and optionally others in the list).
 *
 * @param  array<int, array<string, mixed>>  $rows
 * @param  array<string, mixed>  $extra
 */
function fakeInboxGhl(array $rows = [], array $extra = []): void
{
    $rows = $rows === [] ? [ghlRow('c1', ['contactId' => 'ct_1', 'contactName' => 'Budi Santoso', 'email' => 'budi@example.com'])] : $rows;

    Http::fake(array_merge([
        'ghl.test/conversations/search*' => Http::response(['conversations' => $rows, 'total' => count($rows), 'traceId' => 't']),
        'ghl.test/conversations/c1/messages*' => Http::response(['messages' => ['lastMessageId' => null, 'nextPage' => false, 'messages' => [
            ['id' => 'm1', 'direction' => 'inbound', 'body' => 'Mohon bantuannya soal refund', 'dateAdded' => '2026-08-16T09:00:00Z'],
            ['id' => 'm2', 'direction' => 'outbound', 'body' => 'Baik, kami cek dulu', 'dateAdded' => '2026-08-16T09:30:00Z'],
        ]]]),
        'ghl.test/conversations/c1' => Http::response(ghlRow('c1', ['contactId' => 'ct_1', 'contactName' => 'Budi Santoso', 'email' => 'budi@example.com'])),
        'ghl.test/contacts/ct_1' => Http::response(['contact' => [
            'id' => 'ct_1', 'firstName' => 'Budi', 'lastName' => 'Santoso', 'email' => 'budi@example.com', 'phone' => '+62811',
            'tags' => ['vip'], 'city' => 'Jakarta', 'customFields' => [['id' => 'f1', 'key' => 'order_no', 'value' => 'A-100']],
        ]]),
        'ghl.test/payments/transactions?*' => Http::response(['data' => []]),
    ], $extra));
}

function inboxJson(string $uri, string $method = 'GET', array $data = [])
{
    return test()->actingAs(inboxAgent())->json($method, $uri, $data);
}

test('the page lists the conversations of GHL without creating any local row', function () {
    fakeInboxGhl([ghlRow('c1', ['contactName' => 'Budi Santoso', 'lastMessageBody' => '<p>Mohon <b>refund</b></p>', 'unreadCount' => 3]), ghlRow('c2', ['contactName' => 'Sari Dewi', 'unreadCount' => 0])]);

    $this->actingAs(inboxAgent())
        ->get(route('inbox.index'))
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertSee('Sari Dewi')
        ->assertSee('Mohon refund')
        ->assertSee('data-conversation-id="c1"', false)
        ->assertSee('is-unread', false)
        ->assertDontSee('bg-label-secondary', false);

    expect(Conversation::count())->toBe(0);

    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://ghl.test/conversations/search')
        && ghlQuery($request)['locationId'] === 'loc_1' && ghlQuery($request)['limit'] === '20');
});

test('the page says GHL is not configured instead of calling it', function () {
    configureGhl(['api_key' => null, 'location_id' => null]);

    $this->actingAs(inboxAgent())
        ->get(route('inbox.index'))
        ->assertOk()
        ->assertSee('GoHighLevel belum dikonfigurasi')
        ->assertSee('GHL_API_KEY');

    Http::assertNothingSent();
});

test('a GHL failure keeps the page and shows an error', function () {
    Http::fake(['ghl.test/conversations/search*' => Http::response([], 500)]);

    $this->actingAs(inboxAgent())
        ->get(route('inbox.index'))
        ->assertOk()
        ->assertSee('Daftar percakapan tidak dapat dimuat dari GoHighLevel')
        ->assertSee('id="threadPanel"', false);
});

test('an empty account shows the empty state', function () {
    Http::fake(['ghl.test/conversations/search*' => Http::response(['conversations' => [], 'total' => 0])]);

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertOk()->assertSee('Belum ada percakapan.');
});

test('the search text and the unread filter are sent to GHL', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index', ['q' => 'budi', 'filter' => 'unread']))->assertOk();

    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/conversations/search')
        && ghlQuery($request)['query'] === 'budi'
        && ghlQuery($request)['status'] === 'unread');
});

test('the unread filter follows GHL: a conversation that was answered leaves it, and a stale read flag of the agent does not hide one GHL shows as unread', function () {
    fakeInboxGhl([ghlRow('c1', ['unreadCount' => 2]), ghlRow('c2', ['unreadCount' => 5, 'lastMessageDirection' => 'outbound']), ghlRow('c3', ['unreadCount' => 1])]);
    Conversation::create(['ghl_conversation_id' => 'c3', 'is_read' => true]);

    $this->actingAs(inboxAgent())
        ->get(route('inbox.index', ['filter' => 'unread']))
        ->assertSee('data-conversation-id="c1"', false)
        ->assertSee('data-conversation-id="c3"', false)
        ->assertDontSee('data-conversation-id="c2"', false);
});

test('the local work status of the agent is shown on the GHL list', function () {
    fakeInboxGhl([ghlRow('c1', ['unreadCount' => 0])]);
    $anchor = Conversation::create(['ghl_conversation_id' => 'c1', 'is_starred' => true, 'is_read' => true]);
    Draft::create(['conversation_id' => $anchor->id, 'content' => ['body' => 'Draf'], 'status' => DraftStatus::Active]);

    $this->actingAs(inboxAgent())
        ->get(route('inbox.index'))
        ->assertSee('bxs-star', false)
        ->assertSee('Draf AI');
});

test('a full page of 20 conversations offers the next page with the cursor of the last one', function () {
    $rows = array_map(fn (int $i) => ghlRow("c{$i}", ['dateUpdated' => '2026-08-16T10:00:'.str_pad((string) (60 - $i), 2, '0', STR_PAD_LEFT).'Z']), range(1, 20));
    Http::fake(['ghl.test/conversations/search*' => Http::response(['conversations' => $rows, 'total' => 55])]);

    $response = $this->actingAs(inboxAgent())->get(route('inbox.index'));

    $response->assertSee('Muat lebih banyak');
    expect($response->getContent())->toContain('startAfter=c20');
});

test('fewer than 20 conversations have no next page', function () {
    fakeInboxGhl([ghlRow('c1')]);

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertDontSee('Muat lebih banyak');
});

test('the cursor is only sent when both parts are present', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index', ['startAfter' => 'c9']))->assertOk();
    $this->actingAs(inboxAgent())->get(route('inbox.index', ['startAfter' => 'c9', 'startAfterDate' => '2026-08-16T10:00:00Z']))->assertOk();

    $queries = [];
    Http::assertSent(function (Request $request) use (&$queries) {
        if (str_contains($request->url(), '/conversations/search')) {
            $queries[] = ghlQuery($request);
        }

        return true;
    });

    expect($queries[0])->not->toHaveKeys(['startAfter', 'startAfterDate'])
        ->and($queries[1])->toMatchArray(['startAfter' => 'c9', 'startAfterDate' => '2026-08-16T10:00:00Z']);
});

test('the unread badge comes from GHL and is cached for 30 seconds', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertSee('conversation-tab-badge', false);
    $this->actingAs(inboxAgent())->get(route('inbox.index'));

    $unreadCalls = 0;
    Http::assertSent(function (Request $request) use (&$unreadCalls) {
        if (str_contains($request->url(), '/conversations/search') && (ghlQuery($request)['limit'] ?? null) === '1') {
            $unreadCalls++;
        }

        return true;
    });

    expect($unreadCalls)->toBe(1);
});

test('the local filters read the anchors and refresh each one from GHL', function (string $filter, array $included, array $excluded) {
    fakeInboxGhl();
    Conversation::create(['ghl_conversation_id' => 'c1', 'contact_name' => 'Budi Lama'] + $included);
    Conversation::create(['ghl_conversation_id' => 'cx', 'contact_name' => 'Tidak Termasuk'] + $excluded);

    $this->actingAs(inboxAgent())
        ->get(route('inbox.index', ['filter' => $filter]))
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertDontSee('Tidak Termasuk');

    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/conversations/search') && (ghlQuery($request)['limit'] ?? null) === '20');
})->with([
    'starred' => ['starred', ['is_starred' => true], ['is_starred' => false]],
    'waiting agent' => ['waiting_agent', ['status' => ConversationStatus::PendingReview], ['status' => ConversationStatus::Closed]],
    'waiting customer' => ['waiting_customer', ['status' => ConversationStatus::Replied], ['status' => ConversationStatus::Closed]],
    'closed' => ['closed', ['status' => ConversationStatus::Closed], ['status' => ConversationStatus::Replied]],
]);

test('a local filter falls back to the stored data when GHL cannot refresh a conversation', function () {
    Http::fake(['ghl.test/conversations/c1' => Http::response([], 500)]);
    Conversation::create(['ghl_conversation_id' => 'c1', 'contact_name' => 'Nama Tersimpan', 'is_starred' => true, 'channel' => 'email']);

    $this->actingAs(inboxAgent())
        ->get(route('inbox.index', ['filter' => 'starred']))
        ->assertOk()
        ->assertSee('Nama Tersimpan');
});

test('the ai draft filter lists only conversations with an active or regenerated draft', function () {
    fakeInboxGhl();
    $withDraft = Conversation::create(['ghl_conversation_id' => 'c1']);
    $sent = Conversation::create(['ghl_conversation_id' => 'c2', 'contact_name' => 'Sudah Terkirim']);
    Draft::create(['conversation_id' => $withDraft->id, 'content' => ['body' => 'a'], 'status' => DraftStatus::Regenerated]);
    Draft::create(['conversation_id' => $sent->id, 'content' => ['body' => 'b'], 'status' => DraftStatus::Sent]);

    $this->actingAs(inboxAgent())
        ->get(route('inbox.index', ['filter' => 'ai_draft']))
        ->assertSee('Budi Santoso')
        ->assertDontSee('Sudah Terkirim');
});

test('opening a conversation returns the thread and the profile as json without a list request', function () {
    fakeInboxGhl();

    $response = inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk();

    $response->assertJsonStructure(['thread_html', 'ai_panel_html', 'conversation_id', 'is_read'])
        ->assertJsonPath('conversation_id', 'c1')
        ->assertJsonPath('is_read', false);

    expect($response->json('thread_html'))->toContain('Mohon bantuannya soal refund')->toContain('Baik, kami cek dulu')->toContain('data-message-id="m1"')
        ->and($response->json('ai_panel_html'))->toContain('data-info-url="'.route('inbox.profile', 'c1').'"')->not->toContain('budi@example.com');

    $profile = inboxJson(route('inbox.profile', 'c1'))->assertOk()->assertJsonPath('conversation_id', 'c1')->json('ai_panel_html');

    expect($profile)->toContain('budi@example.com')->toContain('Jakarta')->toContain('order_no')->toContain('vip');

    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/conversations/search'));
});

test('opening a conversation creates its anchor once and leaves it unread', function () {
    fakeInboxGhl();
    $agent = inboxAgent();

    $this->actingAs($agent)->getJson(route('inbox.index', ['conversation' => 'c1']))->assertOk();
    $this->actingAs($agent)->getJson(route('inbox.index', ['conversation' => 'c1']))->assertOk();

    $anchor = Conversation::where('ghl_conversation_id', 'c1')->sole();

    expect($anchor->is_read)->toBeFalse()->and($anchor->contact_name)->toBe('Budi Santoso');
});

test('opening a conversation keeps the work status the agent already set', function () {
    fakeInboxGhl();
    Conversation::create(['ghl_conversation_id' => 'c1', 'status' => ConversationStatus::Replied, 'is_starred' => true]);

    $this->actingAs(inboxAgent())->getJson(route('inbox.index', ['conversation' => 'c1']))->assertOk();

    $anchor = Conversation::where('ghl_conversation_id', 'c1')->sole();

    expect($anchor->status)->toBe(ConversationStatus::Replied)->and($anchor->is_starred)->toBeTrue();
});

test('a conversation GHL cannot load answers 502 with the documented message', function () {
    Http::fake(['ghl.test/conversations/c1' => Http::response([], 404)]);

    inboxJson(route('inbox.index', ['conversation' => 'c1']))
        ->assertStatus(502)
        ->assertJsonPath('message', 'Percakapan tidak dapat dimuat dari GoHighLevel. Server sedang sibuk atau data belum tersedia.');
});

test('the full page opens the conversation from the query string', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())
        ->get(route('inbox.index', ['conversation' => 'c1']))
        ->assertOk()
        ->assertSee('data-active-conversation-id="c1"', false)
        ->assertSee('Mohon bantuannya soal refund')
        ->assertDontSee('data-status-select', false)
        ->assertSee('data-action="toggle-star"', false)
        ->assertSee('Detail Profil');
});

test('the list poll returns the rows as json', function () {
    fakeInboxGhl([ghlRow('c1', ['unreadCount' => 0])]);
    Conversation::create(['ghl_conversation_id' => 'c1', 'is_read' => true]);

    $response = inboxJson(route('inbox.index'))->assertOk();

    $response->assertJsonStructure(['items' => [['id', 'is_read', 'html']], 'nextCursor'])
        ->assertJsonPath('items.0.id', 'c1')
        ->assertJsonPath('items.0.is_read', true)
        ->assertJsonPath('nextCursor', null);

    expect($response->json('items.0.html'))->toContain('data-conversation-id="c1"');
});

test('every inbox response is marked not cacheable and varies by request type', function () {
    fakeInboxGhl();
    $agent = inboxAgent();

    foreach ([
        $this->actingAs($agent)->getJson(route('inbox.index')),
        $this->actingAs($agent)->get(route('inbox.index')),
        $this->actingAs($agent)->get(route('inbox.show', 'c1')),
    ] as $response) {
        expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('no-cache')->toContain('must-revalidate')->toContain('private')
            ->and($response->headers->get('Pragma'))->toBe('no-cache')
            ->and($response->headers->get('Vary'))->toContain('X-Requested-With')->toContain('Accept');
    }
});

test('the old permalink redirects to the inbox with the conversation opened', function () {
    $this->actingAs(inboxAgent())
        ->get('/inbox/c1')
        ->assertRedirect(route('inbox.index', ['conversation' => 'c1']));
});

test('polling the thread returns only messages that are not older than since', function () {
    fakeInboxGhl();
    $since = \Carbon\CarbonImmutable::parse('2026-08-16T09:30:00Z')->getTimestamp();

    $response = inboxJson(route('inbox.messages', ['conversation' => 'c1', 'since' => $since]))->assertOk()->assertJsonPath('success', true);

    expect(collect($response->json('messages'))->pluck('id')->all())->toBe(['m2'])
        ->and($response->json('messages.0.html'))->toContain('data-message-id="m2"')->toContain('data-last-message="1"');
});

test('polling the thread without since returns every message', function () {
    fakeInboxGhl();

    expect(collect(inboxJson(route('inbox.messages', 'c1'))->json('messages'))->pluck('id')->all())->toBe(['m1', 'm2']);
});

test('polling a conversation that GHL cannot load answers 502', function () {
    Http::fake(['ghl.test/conversations/c9' => Http::response([], 404)]);

    inboxJson(route('inbox.messages', 'c9'))
        ->assertStatus(502)
        ->assertExactJson(['success' => false, 'message' => 'Unable to load messages from GHL.']);
});

test('the star flag is toggled on the anchor, which is created when missing', function () {
    fakeInboxGhl();
    $agent = inboxAgent();

    $this->actingAs($agent)->putJson(route('inbox.star', 'c1'))->assertOk()->assertExactJson(['is_starred' => true]);
    $this->actingAs($agent)->putJson(route('inbox.star', 'c1'))->assertOk()->assertExactJson(['is_starred' => false]);

    expect(Conversation::where('ghl_conversation_id', 'c1')->count())->toBe(1);
});

test('the read flag is toggled', function () {
    fakeInboxGhl();
    $agent = inboxAgent();
    Conversation::create(['ghl_conversation_id' => 'c1', 'is_read' => false]);

    $this->actingAs($agent)->putJson(route('inbox.read.toggle', 'c1'))->assertOk()->assertExactJson(['is_read' => true]);
    $this->actingAs($agent)->putJson(route('inbox.read.toggle', 'c1'))->assertOk()->assertExactJson(['is_read' => false]);
});

test('the status is updated and a form request is redirected back with a message', function () {
    fakeInboxGhl();
    $agent = inboxAgent();

    $this->actingAs($agent)->putJson(route('inbox.status', 'c1'), ['status' => 'closed'])->assertOk()->assertExactJson(['status' => 'closed']);

    $this->actingAs($agent)
        ->from(route('inbox.index'))
        ->put(route('inbox.status', 'c1'), ['status' => 'replied'])
        ->assertRedirect(route('inbox.index'))
        ->assertSessionHas('success', 'Status percakapan berhasil diperbarui.');

    expect(Conversation::where('ghl_conversation_id', 'c1')->sole()->status)->toBe(ConversationStatus::Replied);
});

test('an invalid status is rejected', function () {
    fakeInboxGhl();
    Conversation::create(['ghl_conversation_id' => 'c1']);

    $this->actingAs(inboxAgent())->putJson(route('inbox.status', 'c1'), ['status' => 'banana'])->assertUnprocessable();
});

test('the inbox is closed to users without the inbox permission and to guests', function () {
    $nobody = User::factory()->create();

    foreach ([
        ['GET', route('inbox.index')],
        ['GET', route('inbox.messages', 'c1')],
        ['PUT', route('inbox.star', 'c1')],
        ['PUT', route('inbox.read.toggle', 'c1')],
        ['PUT', route('inbox.status', 'c1')],
        ['GET', route('inbox.image-proxy', ['url' => 'https://x.test/a.png', 'sig' => 'x'])],
    ] as [$method, $uri]) {
        $this->actingAs($nobody)->call($method, $uri)->assertForbidden();
    }

    auth()->logout();

    $this->get(route('inbox.index'))->assertRedirect(route('login.index'));

    Http::assertNothingSent();
});

test('a message body with scripts and event handlers is neutralized in the thread', function () {
    fakeInboxGhl(extra: [
        'ghl.test/conversations/c1/messages*' => Http::response(['messages' => ['nextPage' => false, 'messages' => [[
            'id' => 'evil', 'direction' => 'inbound', 'dateAdded' => '2026-08-16T09:00:00Z',
            'body' => '<p>Halo</p><script>alert(1)</script><iframe src="https://evil.test"></iframe><img src=x onerror="alert(2)"><a href="javascript:alert(3)">klik</a>',
        ]]]]),
    ]);

    $html = inboxJson(route('inbox.index', ['conversation' => 'c1']))->json('thread_html');

    preg_match_all('/srcdoc="([^"]*)"/', $html, $matches);

    $documents = array_map('html_entity_decode', $matches[1]);
    $body = implode('', $documents);

    expect($documents)->not->toBe([])
        ->and($body)->toContain('Halo')
        ->and($body)->not->toContain('<script')
        ->and($body)->not->toContain('alert(1)')
        ->and($body)->not->toContain('evil.test')
        ->and($body)->not->toContain('onerror')
        ->and($body)->not->toContain('javascript:')
        ->and($html)->toContain('sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"')
        ->and($html)->not->toContain('<script>alert');
});

test('a plain text body is escaped and its links are safe anchors', function () {
    fakeInboxGhl(extra: [
        'ghl.test/conversations/c1/messages*' => Http::response(['messages' => ['nextPage' => false, 'messages' => [[
            'id' => 'plain', 'direction' => 'inbound', 'messageType' => 'TYPE_WHATSAPP', 'dateAdded' => '2026-08-16T09:00:00Z',
            'body' => 'Cek 1 < 2 & 3 https://example.com/x?a=1&b=2 dan javascript:alert(1)',
        ]]]]),
    ]);

    $html = inboxJson(route('inbox.index', ['conversation' => 'c1']))->json('thread_html');

    expect($html)->toContain('1 &lt; 2 &amp; 3')
        ->and($html)->toContain('<a href="https://example.com/x?a=1&amp;b=2" target="_blank" rel="noopener noreferrer nofollow">')
        ->and($html)->not->toContain('href="javascript:');
});

test('the profile panel shows the payment history with the receipt number and no receipt link', function () {
    fakeInboxGhl(extra: [
        'backend.leadconnectorhq.com/payments/receipts/preview?receiptId=r1' => Http::response(['receipt' => ['prefix' => 'REC', 'receiptNumber' => 67342]]),
        'ghl.test/payments/transactions/t1*' => Http::response([['receiptId' => 'r1']]),
        'ghl.test/payments/transactions?*' => Http::response(['data' => [[
            '_id' => 't1', 'status' => 'succeeded', 'amount' => 49, 'currency' => 'USD', 'createdAt' => '2026-08-10T10:00:00Z',
            'productName' => 'Content360', 'chargeSnapshot' => ['receipt_url' => 'https://pay.stripe.com/receipts/x'],
        ], ['_id' => 't2', 'status' => 'pending', 'productName' => 'Tidak Tampil']]]),
    ]);

    $panel = inboxJson(route('inbox.profile', 'c1'))->json('ai_panel_html');

    expect($panel)->toContain('Content360')->toContain('REC67342')->toContain('$49')->not->toContain('USD 49')->toContain('data-copy="REC67342"')->not->toContain('AI Case')
        ->not->toContain('Tidak Tampil')
        ->not->toContain('stripe.com');
});

test('a contact that cannot be loaded does not break the thread', function () {
    fakeInboxGhl(extra: ['ghl.test/contacts/ct_1' => Http::response([], 500)]);

    $thread = inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk();
    $profile = inboxJson(route('inbox.profile', 'c1'))->assertOk();

    expect($profile->json('ai_panel_html'))->toContain('Detail kontak tidak tersedia.')
        ->and($thread->json('thread_html'))->toContain('Mohon bantuannya soal refund');
});

test('the search lives in a sidebar on the left that opens and closes: icon strip, panel with the search bar and an arrow handle', function () {
    fakeInboxGhl();

    $response = $this->actingAs(inboxAgent())->get(route('inbox.index'));

    $response->assertOk()
        ->assertSeeInOrder(['id="inboxRail"', 'id="inboxSearchToggle"', 'id="inboxSearchBox"', 'id="inboxRailHandle"', 'id="conversationListPanel"'], false)
        ->assertSee('data-rail="open"', false)
        ->assertSee('aria-label="Cari percakapan"', false)
        ->assertSee('aria-label="Buka atau tutup panel pencarian"', false)
        ->assertDontSee('inbox-flyout', false);

    expect(substr_count($response->getContent(), 'data-inbox-toggle="rail"'))->toBe(2)
        ->and($response->getContent())->toMatch('/id="inboxRailHandle"[^>]*aria-controls="inboxSearchBox" aria-expanded="true"/')
        ->and($response->getContent())->toMatch('/id="inboxRailHandle".*?<i class="bx bx-chevron-right"><\/i>/s');
});

test('the opened sidebar shows a search bar directly: icon inside, placeholder, no search button, no separate form in the conversation column', function () {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();

    $panel = substr($content, strpos($content, 'id="inboxSearchBox"'), strpos($content, 'id="inboxRailHandle"') - strpos($content, 'id="inboxSearchBox"'));
    $list = substr($content, strpos($content, 'id="conversationListPanel"'), strpos($content, 'id="threadPanel"') - strpos($content, 'id="conversationListPanel"'));
    $form = substr($panel, strpos($panel, '<form'), strpos($panel, '</form>') - strpos($panel, '<form'));

    expect($form)->toContain('method="GET"')->toContain('action="'.route('inbox.index').'"')
        ->toContain('<i class="bx bx-search"')
        ->toContain('type="search"')->toContain('name="q"')
        ->toContain('placeholder="Cari nama, email, atau nomor telepon"')
        ->not->toContain('<button')->not->toContain('type="submit"')->not->toContain('Cari</button>')
        ->and(substr_count($form, '<input'))->toBe(1)
        ->and($panel)->not->toContain('<h2')
        ->and($list)->not->toContain('name="q"')->not->toContain('inboxSearchForm')->not->toContain('type="search"');
});

test('the arrow handle sits in the middle of the rail edge and points to the side the sidebar opens', function () {
    $css = file_get_contents(public_path('css/app.css'));

    expect($css)->toMatch('/\.inbox-rail-handle \{[^}]*top: 50%;[^}]*right: -\.75rem;[^}]*transform: translateY\(-50%\);/s')
        ->and($css)->toContain('.conversations[data-rail="open"] .inbox-rail-handle .bx')
        ->and($css)->toContain('rotate(180deg)')
        ->and($css)->toMatch('/@media \(max-width: 1199\.98px\) \{\s*\.conversations\[data-rail="open"\] \{[^}]*\}[^@]*\.inbox-rail-handle \{[^}]*left: 50%;[^}]*translateX\(-50%\)/s');
});

test('opening search widens the left sidebar like the main sidebar, and the list column stays', function () {
    $css = file_get_contents(public_path('css/app.css'));

    expect($css)->toContain('grid-template-columns: var(--inbox-rail-width) 320px minmax(0, 1fr) 340px')
        ->and($css)->toContain('--inbox-rail-width: 56px')
        ->and($css)->toContain('--inbox-rail-width: 220px')
        ->and($css)->not->toContain('376px')
        ->and($css)->not->toMatch('/data-rail="open"\] > #conversationListPanel/')
        ->and($css)->toMatch('/\.conversations\[data-rail="open"\] \.inbox-rail-panel \{\s*display: block;/')
        ->and($css)->toMatch('/\.conversations\[data-rail="open"\] \.inbox-rail-icons \{\s*display: none;/')
        ->and($css)->not->toContain('inbox-flyout');
});

test('the search bar has gently rounded corners, not a pill and not square', function () {
    $css = file_get_contents(public_path('css/app.css'));

    expect($css)->toMatch('/\.conversation-search-bar input\[type="search"\] \{[^}]*border-radius: \.5rem;/s')
        ->and($css)->not->toMatch('/\.conversation-search-bar input\[type="search"\] \{[^}]*border-radius: (999px|0)[;\s]/s')
        ->and($css)->toContain('.conversation-search-bar')->toContain('padding: .5rem 2rem .5rem 2.35rem');
});

test('a search in the URL keeps the sidebar open, the list visible and highlights the icon', function () {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['q' => 'budi', 'filter' => 'starred']))->getContent();

    expect($content)
        ->toContain('data-rail="open"')
        ->toMatch('/id="inboxSearchToggle" class="inbox-rail-btn is-active"/')
        ->toMatch('/id="inboxRailHandle"[^>]*aria-expanded="true"/')
        ->toContain('name="q" value="budi"')
        ->toContain('conversation-tabs');
});

test('pressing Enter in the search bar shows the matches in the conversation column', function () {
    fakeInboxGhl([ghlRow('c7', ['contactName' => 'Budi Hasil Cari'])]);

    $this->actingAs(inboxAgent())
        ->get(route('inbox.index', ['q' => 'budi']))
        ->assertOk()
        ->assertSee('Budi Hasil Cari')
        ->assertSee('data-conversation-id="c7"', false);

    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/conversations/search') && (ghlQuery($request)['query'] ?? null) === 'budi');
});

test('the search text stays in the bar after searching and can be cleared', function () {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['q' => 'budi', 'filter' => 'starred']))->getContent();

    expect($content)
        ->toContain('name="q" value="budi"')
        ->toContain('<input type="hidden" name="filter" value="starred">')
        ->toContain('aria-label="Hapus pencarian"')
        ->toContain(e(route('inbox.index', ['filter' => 'starred'])));
});

test('the Conversations page uses no bold: tab names, rows, subjects and strong tags stay regular or medium', function () {
    $css = file_get_contents(public_path('css/app.css'));

    expect($css)->toMatch('/\.conversation-tab-label \{[^}]*font-size: \.8rem;[^}]*font-weight: 400;/s')
        ->and($css)->toMatch('/\.conversation-item-name \{\s*font-weight: 400;/')
        ->and($css)->toMatch('/\.conversation-row\.is-unread \.conversation-item-name \{\s*font-weight: 500;/')
        ->and($css)->toMatch('/\.message-bubble-subject \{[^}]*font-weight: 500;/s')
        ->and($css)->toMatch('/\.conversations strong,\s*\.conversations b \{\s*font-weight: 500;/')
        ->and($css)->not->toMatch('/\.(conversation-tab-label|conversation-item-name|conversation-tab-badge|message-bubble-subject) \{[^}]*font-weight: (600|700|bold)/s');
});



test('without a search there is no clear link', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertDontSee('Hapus pencarian');
});

test('the old filter dropdown is gone', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertDontSee('data-auto-submit', false)->assertDontSee('Filter percakapan');
});

test('the four tabs are icons with their name underneath: unread, all, recent and starred, all is the default', function () {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();

    preg_match_all('/class="conversation-tab[^"]*"[^>]*aria-label="(\w+)"[^>]*>\s*<span class="conversation-tab-icon">\s*<i class="bx (bx-[a-z-]+)"><\/i>(?:.*?)<\/span>\s*<span class="conversation-tab-label">(\w+)<\/span>/s', $content, $tabs);

    expect($tabs[1])->toBe(['Unread', 'All', 'Recent', 'Starred'])
        ->and($tabs[2])->toBe(['bx-envelope', 'bx-conversation', 'bx-time-five', 'bx-star'])
        ->and($tabs[3])->toBe(['Unread', 'All', 'Recent', 'Starred'])
        ->and(substr_count($content, 'class="conversation-tab '))->toBe(4)
        ->and($content)->toMatch('/conversation-tab active"\s+href="'.preg_quote(route('inbox.index'), '/').'"\s+title="All"/')
        ->and($content)->not->toContain('nav-link');
});

test('the active tab follows the filter and every tab keeps the search text', function () {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['filter' => 'starred', 'q' => 'budi']))->getContent();

    expect($content)
        ->toMatch('/conversation-tab active"\s+href="[^"]*filter=starred[^"]*"\s+title="Starred"/')
        ->toContain(e(route('inbox.index', ['filter' => 'unread', 'q' => 'budi'])))
        ->toContain(e(route('inbox.index', ['filter' => 'recent', 'q' => 'budi'])))
        ->toContain(e(route('inbox.index', ['q' => 'budi'])));
});

test('the unread count is a badge on the unread icon, above the label', function () {
    fakeInboxGhl([ghlRow('c1'), ghlRow('c2')]);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();

    expect($content)
        ->toMatch('/title="Unread"[^>]*>\s*<span class="conversation-tab-icon">\s*<i class="bx bx-envelope"><\/i>\s*<span class="conversation-tab-badge" title="2">2<\/span>\s*<\/span>\s*<span class="conversation-tab-label">Unread<\/span>/')
        ->and(substr_count($content, 'conversation-tab-badge'))->toBe(1);
});

test('large counts are shown compactly as K, never as the raw total', function (int $total, string $label) {
    Http::fake(['ghl.test/conversations/search*' => Http::response(['conversations' => [ghlRow('c1')], 'total' => $total])]);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();

    expect($content)->toContain('>'.$label.'</span>')
        ->and($content)->not->toContain('>'.$total.'</span>');
})->with([
    'just under a thousand' => [999, '999'],
    'one thousand' => [1000, '1K'],
    'one thousand two hundred sixteen' => [1216, '1.2K'],
    'almost two thousand' => [1999, '1.9K'],
    'twelve and a half thousand' => [12500, '12.5K'],
    'a million' => [1000000, '1M'],
]);

test('the full number stays available as a tooltip on the badge', function () {
    Http::fake(['ghl.test/conversations/search*' => Http::response(['conversations' => [ghlRow('c1')], 'total' => 1216])]);

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertSee('title="1,216"', false);
});

test('no badge is shown when nothing is unread', function () {
    Http::fake(['ghl.test/conversations/search*' => Http::response(['conversations' => [ghlRow('c1', ['unreadCount' => 0])], 'total' => 0])]);

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertDontSee('conversation-tab-badge', false);
});

test('select all sits under the tabs, rows have a checkbox and the bulk actions start hidden', function () {
    fakeInboxGhl([ghlRow('c1'), ghlRow('c2')]);

    $response = $this->actingAs(inboxAgent())->get(route('inbox.index'));

    $response->assertSeeInOrder(['conversation-tabs', 'id="selectAllConversations"', 'Select all', 'id="conversationList"'], false)
        ->assertSee('data-bulk-url="'.route('inbox.bulk').'"', false)
        ->assertSee('data-bulk-action="read"', false)
        ->assertSee('data-bulk-action="unread"', false)
        ->assertSee('data-bulk-action="star"', false)
        ->assertSee('data-bulk-action="unstar"', false);

    expect(substr_count($response->getContent(), 'data-select-conversation'))->toBe(2)
        ->and($response->getContent())->toMatch('/id="conversationBulk"/')->toMatch('/conversation-bulk d-none/');
});

test('a conversation row shows no channel badge', function () {
    fakeInboxGhl([ghlRow('c1', ['lastMessageType' => 'TYPE_WHATSAPP'])]);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();
    $row = substr($content, strpos($content, 'class="conversation-row'), 1500);

    expect($row)->not->toContain('Whatsapp')->not->toContain('bg-label-secondary');
});

test('the recent tab shows the live conversations of the last 24 hours only', function () {
    $this->travelTo(\Carbon\CarbonImmutable::parse('2026-08-16T12:00:00Z'));
    fakeInboxGhl([
        ghlRow('c1', ['contactName' => 'Dua Jam', 'dateUpdated' => '2026-08-16T10:00:00Z']),
        ghlRow('c2', ['contactName' => 'Tepat Sehari', 'dateUpdated' => '2026-08-15T12:00:00Z']),
        ghlRow('c3', ['contactName' => 'Enam Hari', 'dateUpdated' => '2026-08-10T10:00:00Z']),
        ghlRow('c4', ['contactName' => 'Tanpa Tanggal', 'dateUpdated' => null, 'dateAdded' => null]),
    ]);

    $this->actingAs(inboxAgent())
        ->get(route('inbox.index', ['filter' => 'recent']))
        ->assertSee('Dua Jam')
        ->assertSee('Tepat Sehari')
        ->assertDontSee('Enam Hari')
        ->assertDontSee('Tanpa Tanggal');

    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/conversations/search') && ghlQuery($request)['limit'] === '20');
});

test('the recent tab says so when nothing happened in the last 24 hours', function () {
    $this->travelTo(\Carbon\CarbonImmutable::parse('2026-08-16T12:00:00Z'));
    fakeInboxGhl([ghlRow('c1', ['dateUpdated' => '2026-08-01T10:00:00Z'])]);

    $this->actingAs(inboxAgent())->get(route('inbox.index', ['filter' => 'recent']))->assertSee('Belum ada percakapan dalam 24 jam terakhir.');
});

test('the all tab keeps every conversation regardless of age', function () {
    $this->travelTo(\Carbon\CarbonImmutable::parse('2026-08-16T12:00:00Z'));
    fakeInboxGhl([ghlRow('c1', ['contactName' => 'Lama', 'dateUpdated' => '2026-01-01T10:00:00Z'])]);

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertSee('Lama');
});

test('bulk mark as read and unread', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/c2' => Http::response(ghlRow('c2'))]);
    $agent = inboxAgent();
    $first = Conversation::create(['ghl_conversation_id' => 'c1', 'is_read' => false]);

    $this->actingAs($agent)->postJson(route('inbox.bulk'), ['ids' => ['c1', 'c2'], 'action' => 'read'])
        ->assertOk()->assertExactJson(['updated' => 2, 'failed' => 0]);

    expect($first->fresh()->is_read)->toBeTrue()
        ->and(Conversation::where('ghl_conversation_id', 'c2')->sole()->is_read)->toBeTrue();

    $this->actingAs($agent)->postJson(route('inbox.bulk'), ['ids' => ['c1', 'c2'], 'action' => 'unread'])->assertOk();

    expect(Conversation::where('is_read', false)->count())->toBe(2);
});

test('bulk star and unstar', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/c2' => Http::response(ghlRow('c2'))]);
    $agent = inboxAgent();

    $this->actingAs($agent)->postJson(route('inbox.bulk'), ['ids' => ['c1', 'c2'], 'action' => 'star'])->assertOk();

    expect(Conversation::where('is_starred', true)->count())->toBe(2);

    $this->actingAs($agent)->postJson(route('inbox.bulk'), ['ids' => ['c2'], 'action' => 'unstar'])->assertOk();

    expect(Conversation::where('ghl_conversation_id', 'c1')->sole()->is_starred)->toBeTrue()
        ->and(Conversation::where('ghl_conversation_id', 'c2')->sole()->is_starred)->toBeFalse();
});

test('a bulk action does not touch the other work flags', function () {
    fakeInboxGhl();
    Conversation::create(['ghl_conversation_id' => 'c1', 'is_read' => false, 'is_starred' => true, 'status' => ConversationStatus::Replied]);

    $this->actingAs(inboxAgent())->postJson(route('inbox.bulk'), ['ids' => ['c1'], 'action' => 'read'])->assertOk();

    $anchor = Conversation::sole();

    expect($anchor->is_starred)->toBeTrue()->and($anchor->status)->toBe(ConversationStatus::Replied);
});

test('a conversation GHL cannot load is counted as failed while the others are updated', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/missing' => Http::response([], 404)]);

    $this->actingAs(inboxAgent())->postJson(route('inbox.bulk'), ['ids' => ['c1', 'missing'], 'action' => 'star'])
        ->assertOk()->assertExactJson(['updated' => 1, 'failed' => 1]);

    expect(Conversation::where('is_starred', true)->count())->toBe(1);
});

test('the bulk action input is validated', function (array $payload) {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->postJson(route('inbox.bulk'), $payload)->assertUnprocessable();

    expect(Conversation::count())->toBe(0);
})->with([
    'no ids' => [['ids' => [], 'action' => 'read']],
    'missing ids' => [['action' => 'read']],
    'unknown action' => [['ids' => ['c1'], 'action' => 'archive']],
    'missing action' => [['ids' => ['c1']]],
    'duplicate ids' => [['ids' => ['c1', 'c1'], 'action' => 'read']],
    'ids not a list of strings' => [['ids' => [['x']], 'action' => 'read']],
    'too many ids' => [['ids' => array_map(fn (int $i) => "c{$i}", range(1, 51)), 'action' => 'read']],
]);

test('fifty ids are accepted at most', function () {
    Http::fake(['ghl.test/conversations/*' => Http::response(ghlRow('x'))]);

    $ids = array_map(fn (int $i) => "c{$i}", range(1, 50));

    $this->actingAs(inboxAgent())->postJson(route('inbox.bulk'), ['ids' => $ids, 'action' => 'read'])->assertOk();
});

test('the bulk endpoint is closed to users without the inbox permission', function () {
    $this->actingAs(User::factory()->create())->postJson(route('inbox.bulk'), ['ids' => ['c1'], 'action' => 'read'])->assertForbidden();

    Http::assertNothingSent();
});

test('the selection script covers select all and the indeterminate state', function () {
    $selection = file_get_contents(public_path('js/inbox-selection.js'));
    $navigation = file_get_contents(public_path('js/inbox-navigation.js'));

    expect($selection)->toContain('selectAllConversations')->toContain('indeterminate')->toContain('data-bulk-action')->toContain('data-select-conversation')
        ->and($navigation)->toContain('.conversation-row');
});

test('the time of a row is a clock time or a date like GHL, never a relative duration', function () {
    config(['app.timezone' => 'UTC']);
    $this->travelTo(\Carbon\CarbonImmutable::parse('2026-08-16T12:00:00Z'));
    fakeInboxGhl([
        ghlRow('c1', ['dateUpdated' => '2026-08-16T00:49:00Z']),
        ghlRow('c2', ['dateUpdated' => '2026-08-16T15:05:00Z']),
        ghlRow('c3', ['dateUpdated' => '2026-08-14T10:00:00Z']),
        ghlRow('c4', ['dateUpdated' => '2025-12-31T10:00:00Z']),
    ]);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();

    expect($content)
        ->toContain('data-conversation-time>12:49 AM</time>')
        ->toContain('data-conversation-time>3:05 PM</time>')
        ->toContain('data-conversation-time>Aug 14</time>')
        ->toContain('data-conversation-time>Dec 31, 2025</time>')
        ->toContain('datetime="2026-08-16T00:49:00+00:00"')
        ->not->toMatch('/\b\d+ (minutes?|hours?|days?|weeks?) ?(ago)?\b/');
});

test('the time label of a row follows the app time zone as a fallback', function () {
    config(['app.timezone' => 'Asia/Jakarta']);
    $this->travelTo(\Carbon\CarbonImmutable::parse('2026-08-17T03:00:00Z'));
    fakeInboxGhl([ghlRow('c1', ['dateUpdated' => '2026-08-16T17:30:00Z'])]);

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertSee('data-conversation-time>12:30 AM</time>', false);
});

test('the unread badge sits right beside the time', function () {
    fakeInboxGhl([ghlRow('c1', ['unreadCount' => 3])]);

    expect($this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent())
        ->toMatch('/<span class="conversation-item-aside">\s*<time[^>]*data-conversation-time>[^<]*<\/time>\s*<span class="badge bg-primary conversation-item-badge\s*">3<\/span>\s*<\/span>/');
});

test('the badge on a row uses the compact K format as well', function () {
    fakeInboxGhl([ghlRow('c1', ['unreadCount' => 1216])]);

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertSee('conversation-item-badge', false)->assertSee('>1.2K</span>', false);
});

test('a read conversation has no badge and an unread one without a count shows a dot', function () {
    fakeInboxGhl([ghlRow('c1', ['unreadCount' => 0]), ghlRow('c2', ['unreadCount' => 0])]);
    Conversation::create(['ghl_conversation_id' => 'c2', 'is_read' => false]);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['filter' => 'all']))->getContent();

    expect(substr_count($content, 'conversation-item-badge'))->toBe(1)
        ->and($content)->toContain('conversation-item-badge is-dot');
});

test('the time is not repeated in the meta line below the preview', function () {
    fakeInboxGhl([ghlRow('c1')]);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();

    expect(substr_count($content, 'data-conversation-time'))->toBe(1);
});

test('the list poll json carries the same time and badge markup', function () {
    config(['app.timezone' => 'UTC']);
    $this->travelTo(\Carbon\CarbonImmutable::parse('2026-08-16T12:00:00Z'));
    fakeInboxGhl([ghlRow('c1', ['dateUpdated' => '2026-08-16T00:49:00Z', 'unreadCount' => 2])]);

    $html = inboxJson(route('inbox.index'))->json('items.0.html');

    expect($html)->toContain('data-conversation-time>12:49 AM</time>')->toContain('conversation-item-badge');
});

test('the browser re-renders the time in the local time zone and the poll ignores that rewrite', function () {
    $time = file_get_contents(public_path('js/inbox-time.js'));
    $polling = file_get_contents(public_path('js/inbox-polling.js'));

    expect($time)->toContain('time[data-conversation-time]')->toContain('Intl.DateTimeFormat')->toContain("hour: 'numeric'")->toContain('toDateString')->toContain('MutationObserver')
        ->and($polling)->toContain('<time')->toContain('title=');
});

test('the rail script opens and closes the sidebar from the icon and the arrow', function () {
    $navigation = file_get_contents(public_path('js/inbox-navigation.js'));

    expect($navigation)->toContain('data-inbox-toggle="rail"')->toContain('setRail')->toContain('data-rail')
        ->and($navigation)->not->toContain('inbox:rail-open')->not->toContain('restoreRail')->not->toContain('closeSearchFlyout');
});

test('the left sidebar has Daftar Eskalasi under the search: an icon when closed, a dropdown row when open', function () {
    fakeInboxGhl();

    $response = $this->actingAs(inboxAgent())->get(route('inbox.index'));

    $response->assertOk()
        ->assertSeeInOrder(['id="inboxSearchToggle"', 'id="inboxEscalationIcon"', 'id="inboxSearchForm"', 'id="inboxEscalationGroup"', 'id="inboxRailHandle"'], false)
        ->assertSee('<span>Daftar Eskalasi</span>', false)
        ->assertSee('aria-label="Daftar Eskalasi"', false);

    expect($response->getContent())->toMatch('/<details class="inbox-rail-group" id="inboxEscalationGroup">\s*<summary/');
});

test('the Daftar Eskalasi dropdown lists the enabled escalation templates by name, in order, and links each one', function () {
    fakeInboxGhl();

    Escalation::create(['name' => 'Refund', 'key' => 'refund', 'enabled' => true, 'sort_order' => 2]);
    Escalation::create(['name' => 'Komplain Produk', 'key' => 'komplain', 'enabled' => true, 'sort_order' => 1]);
    Escalation::create(['name' => 'Nonaktif', 'key' => 'nonaktif', 'enabled' => false, 'sort_order' => 0]);

    $response = $this->actingAs(inboxAgent())->get(route('inbox.index'));

    $response->assertSeeInOrder(['Komplain Produk', 'Refund'])
        ->assertDontSee('Nonaktif')
        ->assertDontSee('Belum ada template eskalasi.')
        ->assertSee(route('escalations.index', ['type' => 'komplain']), false)
        ->assertSee(route('escalations.index', ['type' => 'refund']), false);
});

test('Daftar Eskalasi says so when no template is configured', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertSee('Belum ada template eskalasi.');
});

test('the sidebar menu text is regular weight, not bold', function () {
    $css = file_get_contents(public_path('css/app.css'));

    expect($css)->toMatch('/\.inbox-rail-link \{[^}]*font-weight: 400;/s')
        ->and($css)->not->toMatch('/\.inbox-rail-link \{[^}]*font-weight: (500|600|700)/s');
});

test('Daftar Eskalasi and its templates are hidden from users without the escalation permission', function () {
    fakeInboxGhl();

    Escalation::create(['name' => 'Refund', 'key' => 'refund', 'enabled' => true, 'sort_order' => 1]);

    $user = User::factory()->create()->givePermissionTo('inbox');

    $this->actingAs($user)->get(route('inbox.index'))->assertOk()
        ->assertDontSee('id="inboxEscalationIcon"', false)
        ->assertDontSee('id="inboxEscalationGroup"', false)
        ->assertDontSee('Refund');
});

test('the left sidebar has Inbox between the search and Daftar Eskalasi, as an icon when closed and a row when open', function () {
    fakeInboxGhl();

    $response = $this->actingAs(inboxAgent())->get(route('inbox.index'));

    $response->assertOk()
        ->assertSeeInOrder(['id="inboxSearchToggle"', 'id="inboxInboxIcon"', 'id="inboxEscalationIcon"'], false)
        ->assertSeeInOrder(['id="inboxSearchForm"', 'id="inboxMenuLink"', 'id="inboxEscalationGroup"'], false)
        ->assertSee('<span>Inbox</span>', false);

    expect($response->getContent())->toMatch('/id="inboxMenuLink" class="inbox-rail-link is-active" aria-current="page"/')
        ->and($response->getContent())->toContain('href="'.route('inbox.index').'" id="inboxMenuLink"');
});

test('Inbox stays visible to users without the escalation permission', function () {
    fakeInboxGhl();

    $this->actingAs(User::factory()->create()->givePermissionTo('inbox'))->get(route('inbox.index'))->assertOk()
        ->assertSee('id="inboxMenuLink"', false)
        ->assertSee('id="inboxInboxIcon"', false);
});

test('the sidebar menu rows have breathing room above and below', function () {
    $css = file_get_contents(public_path('css/app.css'));

    expect($css)->toMatch('/\.inbox-rail-links \{[^}]*gap: \.25rem;[^}]*margin-top: 1rem;/s')
        ->and($css)->toMatch('/\.inbox-rail-link \{[^}]*min-height: 2\.25rem;[^}]*padding: \.4rem \.75rem;[^}]*font-size: \.875rem;/s')
        ->and($css)->toMatch('/\.inbox-rail-sub \{[^}]*gap: \.25rem;/s')
        ->and(substr_count($css, '.inbox-rail-sub {'))->toBe(1);
});

test('the list column has its name Inbox above the tabs and a filter button at its right', function () {
    fakeInboxGhl();

    $response = $this->actingAs(inboxAgent())->get(route('inbox.index'));

    $response->assertOk()
        ->assertSeeInOrder(['id="conversationListPanel"', 'id="conversationListTitle"', '>Inbox</h2>', 'id="conversationFilterButton"', 'class="conversation-tabs"', 'id="selectAllConversations"'], false)
        ->assertSee('aria-label="Filter percakapan"', false);

    $css = file_get_contents(public_path('css/app.css'));

    expect($css)->toMatch('/\.conversation-list-title \{[^}]*justify-content: space-between;/s');
});

test('the filter menu offers the extra filters and keeps the search text', function () {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['q' => 'budi']))->getContent();

    expect($content)
        ->toContain('Menunggu agent')->toContain('Menunggu customer')->toContain('Draf AI')->toContain('Ditutup')
        ->toContain(e(route('inbox.index', ['filter' => 'waiting_agent', 'q' => 'budi'])))
        ->toContain(e(route('inbox.index', ['filter' => 'closed', 'q' => 'budi'])))
        ->toContain(e(route('inbox.index', ['q' => 'budi'])))
        ->toMatch('/dropdown-item active"\s+href="[^"]*">Semua/')
        ->not->toContain('conversation-filter-btn is-active');
});

test('choosing a filter marks it in the menu and highlights the button', function () {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['filter' => 'closed']))->getContent();

    expect($content)
        ->toContain('conversation-filter-btn is-active')
        ->toMatch('/dropdown-item active"\s+href="[^"]*filter=closed[^"]*">Ditutup/')
        ->not->toMatch('/dropdown-item active"\s+href="[^"]*">Semua/');
});

test('the list column has a sort button after the filter button with the four sort choices', function () {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();

    expect($content)
        ->toContain('id="conversationSortButton"')
        ->toContain('aria-label="Urutkan percakapan"')
        ->toContain('bx bx-sort')
        ->not->toContain('conversation-sort-btn is-active');

    preg_match('/id="conversationSortButton".*?<\/ul>/s', $content, $menu);
    preg_match_all('/dropdown-item[^"]*"\s+href="[^"]*">([^<]+)</', $menu[0], $labels);

    expect($labels[1])->toBe(['Latest - All Messages', 'Oldest - All Messages', 'Latest - Manual Messages', 'Oldest - Manual Messages'])
        ->and($menu[0])->toMatch('/dropdown-item active"\s+href="[^"]*">Latest - All Messages/');

    $this->actingAs(inboxAgent())->get(route('inbox.index'))
        ->assertSeeInOrder(['id="conversationFilterButton"', 'id="conversationSortButton"', 'class="conversation-tabs"'], false);
});

test('the default sort is sent to GHL explicitly: newest message first', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertOk();

    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/conversations/search') && (ghlQuery($request)['limit'] ?? null) === '20');
    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/conversations/search') && (ghlQuery($request)['sortBy'] ?? null) === 'last_message_date' && (ghlQuery($request)['sort'] ?? null) === 'desc');
});

test('each sort choice is sent to GHL as its sort field and direction', function (string $choice, string $sortBy, string $direction) {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index', ['sort' => $choice]))->assertOk();

    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/conversations/search')
        && (ghlQuery($request)['sortBy'] ?? null) === $sortBy
        && (ghlQuery($request)['sort'] ?? null) === $direction);
})->with([
    'oldest, all messages' => ['oldest_all', 'last_message_date', 'asc'],
    'latest, manual messages' => ['latest_manual', 'last_manual_message_date', 'desc'],
    'oldest, manual messages' => ['oldest_manual', 'last_manual_message_date', 'asc'],
]);

test('an unknown sort value falls back to the default order', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index', ['sort' => 'random']))->assertOk();

    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/conversations/search') && (ghlQuery($request)['limit'] ?? null) === '20');
    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/conversations/search') && (ghlQuery($request)['sortBy'] ?? null) === 'last_message_date' && (ghlQuery($request)['sort'] ?? null) === 'desc');
});

test('the unread tab is sorted too and the polling list follows the sort', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index', ['filter' => 'unread', 'sort' => 'oldest_manual']))->assertOk();
    inboxJson(route('inbox.index', ['sort' => 'oldest_all']))->assertOk();

    Http::assertSent(fn (Request $request) => (ghlQuery($request)['status'] ?? null) === 'unread'
        && (ghlQuery($request)['sortBy'] ?? null) === 'last_manual_message_date' && (ghlQuery($request)['sort'] ?? null) === 'asc');
    Http::assertSent(fn (Request $request) => ! isset(ghlQuery($request)['status'])
        && (ghlQuery($request)['sortBy'] ?? null) === 'last_message_date' && (ghlQuery($request)['sort'] ?? null) === 'asc');
});

test('the chosen sort is marked in the menu, highlights the button and is kept by the tabs, filters, search and load more', function () {
    fakeInboxGhl(collect(range(1, 20))->map(fn (int $i) => ghlRow('c'.$i))->all());

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['sort' => 'oldest_all', 'q' => 'budi']))->getContent();

    expect($content)
        ->toContain('conversation-sort-btn is-active')
        ->toMatch('/dropdown-item active"\s+href="[^"]*sort=oldest_all[^"]*">Oldest - All Messages/')
        ->not->toMatch('/dropdown-item active"\s+href="[^"]*">Latest - All Messages/')
        ->toContain(e(route('inbox.index', ['filter' => 'unread', 'q' => 'budi', 'sort' => 'oldest_all'])))
        ->toContain(e(route('inbox.index', ['filter' => 'closed', 'q' => 'budi', 'sort' => 'oldest_all'])))
        ->toContain('<input type="hidden" name="sort" value="oldest_all">')
        ->toContain(e(route('inbox.index', ['q' => 'budi', 'sort' => 'oldest_all', 'startAfterDate' => '2026-08-16T10:00:00Z', 'startAfter' => 'c20'])))
        ->toContain('conversation=c1&amp;q=budi&amp;sort=oldest_all');

    preg_match('/id="conversationSortButton".*?<\/ul>/s', $content, $menu);

    expect($menu[0])->toContain(e(route('inbox.index', ['q' => 'budi'])))
        ->toContain(e(route('inbox.index', ['q' => 'budi', 'sort' => 'latest_manual'])));
});

test('the next page of a manual sort starts after the last manual message date', function () {
    $rows = collect(range(1, 20))->map(fn (int $i) => ghlRow('c'.$i, ['lastManualMessageDate' => '2026-07-0'.min($i, 9).'T08:00:00Z']))->all();
    fakeInboxGhl($rows);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['sort' => 'latest_manual']))->getContent();

    expect($content)->toContain(e(route('inbox.index', ['sort' => 'latest_manual', 'startAfterDate' => '2026-07-09T08:00:00Z', 'startAfter' => 'c20'])));
});

test('the recent tab and the local filters are not sorted and the sort button is disabled on them', function (string $filter) {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['filter' => $filter, 'sort' => 'oldest_manual']))->getContent();

    expect($content)
        ->toMatch('/id="conversationSortButton"[^>]*disabled/')
        ->not->toContain('conversation-sort-btn is-active');

    Http::assertNotSent(fn (Request $request) => array_key_exists('sortBy', ghlQuery($request)));
})->with(['recent', 'starred', 'closed']);

test('the sort button is enabled on the all and unread tabs', function (string $filter) {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['filter' => $filter]))->getContent();

    expect($content)->not->toMatch('/id="conversationSortButton"[^>]*disabled/');
})->with(['all', 'unread']);

test('an email conversation shows a small envelope on its avatar and other channels do not', function () {
    fakeInboxGhl([
        ghlRow('c1', ['lastMessageType' => 'TYPE_EMAIL']),
        ghlRow('c2', ['lastMessageType' => 'TYPE_WHATSAPP']),
    ]);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();
    $rows = preg_split('/(?=<div class="conversation-row)/', $content, -1, PREG_SPLIT_NO_EMPTY);
    $rows = array_values(array_filter($rows, fn (string $part) => str_starts_with($part, '<div class="conversation-row')));

    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toMatch('/<span class="conversation-item-avatar">.*?<span class="conversation-item-channel" title="Email"[^>]*><i class="bx bx-envelope"><\/i><\/span>/s')
        ->and($rows[1])->not->toContain('conversation-item-channel');
});

test('an email conversation kept only as an anchor still shows the envelope', function () {
    Http::fake(['ghl.test/conversations/c1' => Http::response([], 500)]);
    Conversation::create(['ghl_conversation_id' => 'c1', 'contact_name' => 'Nama Tersimpan', 'is_starred' => true, 'channel' => 'email']);

    $this->actingAs(inboxAgent())->get(route('inbox.index', ['filter' => 'starred']))->assertSee('conversation-item-channel', false);
});

test('the avatar shows two initials: the first letters of the first and the last word of the name', function (string $name, string $initials) {
    fakeInboxGhl([ghlRow('c1', ['contactName' => $name])]);

    expect($this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent())
        ->toMatch('/<span class="avatar-initial conversation-avatar-tone-[0-3]">'.$initials.'<\/span>/');
})->with([
    'two words' => ['Ben Jones', 'BJ'],
    'three words' => ['Kim Anne Caron', 'KC'],
    'one word' => ['Brooks', 'B'],
    'lowercase' => ['kayla switzer', 'KS'],
]);

test('the star sits under the badge on the preview line: outline when not starred and filled when starred', function () {
    fakeInboxGhl([ghlRow('c1'), ghlRow('c2')]);
    Conversation::create(['ghl_conversation_id' => 'c2', 'is_starred' => true]);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();
    $rows = array_values(array_filter(preg_split('/(?=<div class="conversation-row)/', $content), fn (string $part) => str_starts_with($part, '<div class="conversation-row')));

    expect($rows[0])->toMatch('/<span class="conversation-item-line">\s*<span class="conversation-item-preview text-truncate">[^<]*<\/span>\s*<i class="bx bx-star conversation-item-star"/')
        ->and($rows[0])->not->toContain('bxs-star')
        ->and($rows[1])->toMatch('/<span class="conversation-item-preview text-truncate">[^<]*<\/span>\s*<i class="bx bxs-star text-warning conversation-item-star"/');
});

test('the preview is cut with an ellipsis inside the row and the AI draft badge keeps its own line', function () {
    fakeInboxGhl([ghlRow('c1', ['lastMessageBody' => str_repeat('Black Friday Extended! ', 20)])]);
    $anchor = Conversation::create(['ghl_conversation_id' => 'c1', 'is_read' => true]);
    Draft::create(['conversation_id' => $anchor->id, 'content' => ['body' => 'Draf'], 'status' => DraftStatus::Active]);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();
    $css = file_get_contents(public_path('css/app.css'));

    expect($content)->toContain('conversation-item-preview text-truncate')
        ->and($content)->toMatch('/<\/span>\s*<span class="conversation-item-meta">\s*<span class="badge bg-label-info">Draf AI<\/span>/')
        ->and($css)->toMatch('/\.conversation-item-preview \{[^}]*display: block;[^}]*min-width: 0;/s')
        ->and($css)->toMatch('/\.conversation-item-line \{[^}]*display: flex;[^}]*justify-content: space-between;/s');
});

test('the unread badge is a rounded square and a dot stays round', function () {
    $css = file_get_contents(public_path('css/app.css'));

    expect($css)->toMatch('/\.conversation-item-badge \{[^}]*border-radius: \.25rem;/s')
        ->and($css)->toMatch('/\.conversation-item-badge\.is-dot \{[^}]*border-radius: 50%;/s');
});

test('the list poll json carries the same avatar, envelope and star markup', function () {
    fakeInboxGhl([ghlRow('c1', ['lastMessageType' => 'TYPE_EMAIL'])]);

    $html = inboxJson(route('inbox.index'))->json('items.0.html');

    expect($html)->toContain('conversation-item-channel')->toContain('conversation-item-star')->toContain('conversation-avatar-tone-');
});

test('the toolbar turns into "N selected" with an Actions dropdown that starts hidden', function () {
    fakeInboxGhl([ghlRow('c1'), ghlRow('c2')]);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();

    expect($content)
        ->toContain('<span id="selectAllText">Select all</span>')
        ->toMatch('/<span id="selectedText" class="d-none"><span id="selectedCount">0<\/span> selected<\/span>/')
        ->toMatch('/<div class="dropdown conversation-bulk d-none" id="conversationBulk"/')
        ->toMatch('/id="conversationBulkButton"[^>]*data-bs-toggle="dropdown"[^>]*>Actions<\/button>/')
        ->not->toContain('<small class="text-muted"><span id="selectedCount">')
        ->not->toContain('data-bulk-action="read" title=');
});

test('the Actions menu has five items with the icon at the left of the text', function () {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();

    preg_match_all('/data-bulk-action="(\w+)"[^>]*><i class="bx ([\w-]+)"><\/i><span>([^<]+)<\/span>/', $content, $items);

    expect($items[1])->toBe(['read', 'unread', 'star', 'unstar', 'delete'])
        ->and($items[2])->toBe(['bx-envelope-open', 'bx-envelope', 'bx-star', 'bxs-star', 'bx-trash'])
        ->and($items[3])->toBe(['Mark as read', 'Mark as unread', 'Add star', 'Remove star', 'Delete conversations'])
        ->and($content)->toMatch('/class="dropdown-item conversation-bulk-item text-danger" data-bulk-action="delete"/');
});

test('the delete action carries the text of its confirmation', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index'))
        ->assertSee('data-delete-title="Hapus percakapan?"', false)
        ->assertSee('dihapus permanen dari GoHighLevel dan dari sistem ini', false)
        ->assertSee('tidak dapat dibatalkan', false);
});

test('bulk delete removes the conversations in GHL and their local anchors only', function () {
    Http::fake(['ghl.test/conversations/*' => Http::response(['succeeded' => true])]);
    Conversation::create(['ghl_conversation_id' => 'c1']);
    Conversation::create(['ghl_conversation_id' => 'c2']);
    Conversation::create(['ghl_conversation_id' => 'c3']);

    $this->actingAs(inboxAgent())->postJson(route('inbox.bulk'), ['ids' => ['c1', 'c2'], 'action' => 'delete'])
        ->assertOk()->assertExactJson(['updated' => 2, 'failed' => 0]);

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && str_ends_with($request->url(), '/conversations/c1'));
    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && str_ends_with($request->url(), '/conversations/c2'));

    expect(Conversation::pluck('ghl_conversation_id')->all())->toBe(['c3']);
});

test('deleting a conversation also removes what is stored locally for it', function () {
    Http::fake(['ghl.test/conversations/*' => Http::response(['succeeded' => true])]);
    $anchor = Conversation::create(['ghl_conversation_id' => 'c1']);
    Draft::create(['conversation_id' => $anchor->id, 'content' => ['body' => 'Draf'], 'status' => DraftStatus::Active]);

    $this->actingAs(inboxAgent())->postJson(route('inbox.bulk'), ['ids' => ['c1'], 'action' => 'delete'])->assertOk();

    expect(Conversation::count())->toBe(0)->and(Draft::count())->toBe(0);
});

test('a conversation without a local anchor is deleted in GHL as well', function () {
    Http::fake(['ghl.test/conversations/*' => Http::response(['succeeded' => true])]);

    $this->actingAs(inboxAgent())->postJson(route('inbox.bulk'), ['ids' => ['c9'], 'action' => 'delete'])
        ->assertOk()->assertExactJson(['updated' => 1, 'failed' => 0]);

    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && str_ends_with($request->url(), '/conversations/c9'));
});

test('when GHL refuses to delete one conversation it stays on both sides and is counted as failed', function () {
    Http::fake([
        'ghl.test/conversations/c1' => Http::response(['message' => 'Forbidden'], 403),
        'ghl.test/conversations/c2' => Http::response(['succeeded' => true]),
    ]);
    Conversation::create(['ghl_conversation_id' => 'c1']);
    Conversation::create(['ghl_conversation_id' => 'c2']);

    $this->actingAs(inboxAgent())->postJson(route('inbox.bulk'), ['ids' => ['c1', 'c2'], 'action' => 'delete'])
        ->assertOk()->assertExactJson(['updated' => 1, 'failed' => 1]);

    expect(Conversation::pluck('ghl_conversation_id')->all())->toBe(['c1']);
});

test('a conversation GHL no longer has counts as deleted and its anchor is removed', function () {
    Http::fake(['ghl.test/conversations/c1' => Http::response(['message' => 'Not found'], 404)]);
    Conversation::create(['ghl_conversation_id' => 'c1']);

    $this->actingAs(inboxAgent())->postJson(route('inbox.bulk'), ['ids' => ['c1'], 'action' => 'delete'])
        ->assertOk()->assertExactJson(['updated' => 1, 'failed' => 0]);

    expect(Conversation::count())->toBe(0);
});

test('bulk delete is closed to users without the inbox permission', function () {
    Conversation::create(['ghl_conversation_id' => 'c1']);

    $this->actingAs(User::factory()->create())->postJson(route('inbox.bulk'), ['ids' => ['c1'], 'action' => 'delete'])->assertForbidden();

    Http::assertNothingSent();
    expect(Conversation::count())->toBe(1);
});

test('the star on a row is a toggle control that shows its state', function () {
    fakeInboxGhl([ghlRow('c1'), ghlRow('c2')]);
    Conversation::create(['ghl_conversation_id' => 'c2', 'is_starred' => true]);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();
    $rows = array_values(array_filter(preg_split('/(?=<div class="conversation-row)/', $content), fn (string $part) => str_starts_with($part, '<div class="conversation-row')));

    expect($rows[0])->toContain('data-row-star role="button" tabindex="0" aria-pressed="false" aria-label="Beri bintang"')
        ->and($rows[1])->toContain('data-row-star role="button" tabindex="0" aria-pressed="true" aria-label="Hapus bintang"')
        ->and($content)->toContain('data-star-url-template="'.route('inbox.star', '__ID__').'"')
        ->and($content)->toContain('js/inbox-row-star.js');
});

test('the row star script toggles through the star route and the click never opens the conversation', function () {
    $star = file_get_contents(public_path('js/inbox-row-star.js'));
    $navigation = file_get_contents(public_path('js/inbox-navigation.js'));
    $selection = file_get_contents(public_path('js/inbox-selection.js'));

    expect($star)->toContain("method: 'PUT'")->toContain('data-star-url-template')->toContain('event.preventDefault()')->toContain('[data-row-star]')
        ->and($navigation)->toContain("closest('[data-row-star]')")
        ->and($selection)->toContain('confirmDelete')->toContain("searchParams.delete('conversation')")->toContain('selectedText');
});

test('the starred list keeps the stored name when GHL leaves the contact out of the single conversation', function () {
    Http::fake(['ghl.test/conversations/c1' => Http::response(['id' => 'c1', 'contactId' => 'ct_1', 'unreadCount' => 0, 'lastMessageBody' => 'Pesan dari GHL', 'lastMessageType' => 'TYPE_EMAIL', 'dateUpdated' => '2026-08-16T10:00:00Z'])]);
    Conversation::create(['ghl_conversation_id' => 'c1', 'contact_id' => 'ct_1', 'contact_name' => 'Budi Santoso', 'contact_email' => 'budi@example.com', 'is_starred' => true, 'channel' => 'email']);

    $this->actingAs(inboxAgent())->get(route('inbox.index', ['filter' => 'starred']))
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertSee('Pesan dari GHL')
        ->assertDontSee('Tanpa nama');

    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/contacts/'));
});

test('the live name still wins over the stored one', function () {
    Http::fake(['ghl.test/conversations/c1' => Http::response(ghlRow('c1', ['contactName' => 'Nama Baru']))]);
    Conversation::create(['ghl_conversation_id' => 'c1', 'contact_name' => 'Nama Lama', 'is_starred' => true]);

    $this->actingAs(inboxAgent())->get(route('inbox.index', ['filter' => 'starred']))->assertSee('Nama Baru')->assertDontSee('Nama Lama');
});

test('a starred conversation stored without a name is filled once from its contact', function () {
    Http::fake([
        'ghl.test/conversations/c1' => Http::response(['id' => 'c1', 'contactId' => 'ct_1', 'unreadCount' => 0]),
        'ghl.test/contacts/ct_1' => Http::response(['contact' => ['id' => 'ct_1', 'firstName' => 'Budi', 'lastName' => 'Santoso', 'email' => 'budi@example.com']]),
    ]);
    $anchor = Conversation::create(['ghl_conversation_id' => 'c1', 'contact_id' => 'ct_1', 'is_starred' => true]);

    $this->actingAs(inboxAgent())->get(route('inbox.index', ['filter' => 'starred']))->assertSee('Budi Santoso')->assertDontSee('Tanpa nama');

    expect($anchor->fresh()->contact_name)->toBe('Budi Santoso')->and($anchor->fresh()->contact_email)->toBe('budi@example.com');

    $this->actingAs(inboxAgent())->get(route('inbox.index', ['filter' => 'starred']))->assertSee('Budi Santoso');

    expect(Http::recorded(fn (Request $request) => str_contains($request->url(), '/contacts/ct_1'))->count())->toBe(1);
});

test('a conversation starred from the list gets its name from the contact', function () {
    Http::fake([
        'ghl.test/conversations/c5' => Http::response(['id' => 'c5', 'contactId' => 'ct_5', 'unreadCount' => 1, 'lastMessageType' => 'TYPE_EMAIL']),
        'ghl.test/contacts/ct_5' => Http::response(['contact' => ['id' => 'ct_5', 'firstName' => 'Kayla', 'lastName' => 'Switzer', 'email' => 'kayla@example.com']]),
    ]);

    $this->actingAs(inboxAgent())->putJson(route('inbox.star', 'c5'))->assertOk()->assertExactJson(['is_starred' => true]);

    $anchor = Conversation::where('ghl_conversation_id', 'c5')->sole();

    expect($anchor->contact_name)->toBe('Kayla Switzer')->and($anchor->contact_email)->toBe('kayla@example.com');
});

test('a conversation that GHL already names does not ask for the contact', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/c2' => Http::response(ghlRow('c2'))]);

    $this->actingAs(inboxAgent())->putJson(route('inbox.star', 'c2'))->assertOk();

    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/contacts/'));
    expect(Conversation::where('ghl_conversation_id', 'c2')->sole()->contact_name)->toBe('Customer c2');
});

test('the row star shows a spinner while it saves and goes back to its state when saving fails', function () {
    $script = file_get_contents(public_path('js/inbox-row-star.js'));
    $css = file_get_contents(public_path('css/app.css'));

    expect($script)->toContain('showLoading(star)')->toContain('bx-loader-alt')->toContain('bx-spin')->toContain('aria-busy')
        ->toContain('render(star, wasStarred)')->toContain('render(star, Boolean(data.is_starred))')
        ->and($css)->toMatch('/\.conversation-item-star\.is-loading,\s*\.conversation-item-star\.is-loading:hover \{[^}]*color: var\(--bs-primary\);/s')
        ->and($css)->not->toMatch('/\.conversation-item-star\.is-loading[^{]*\{[^}]*pointer-events: none/s');
});

test('a tab page fetched as html has every part the tab script swaps in', function (string $filter) {
    fakeInboxGhl([ghlRow('c1', ['unreadCount' => 2])]);

    $response = $this->actingAs(inboxAgent())->get(route('inbox.index', ['filter' => $filter, 'q' => 'budi']), ['Accept' => 'text/html']);
    $content = $response->getContent();

    $response->assertOk()->assertHeader('Content-Type', 'text/html; charset=utf-8')
        ->assertSee('id="inboxApp"', false)
        ->assertSee('id="conversationList"', false)
        ->assertSee('class="conversation-tabs"', false)
        ->assertSee('class="conversation-list-actions"', false)
        ->assertSee('id="inboxSearchForm"', false)
        ->assertSee('data-list-poll-url="'.e(route('inbox.index', ['filter' => $filter, 'q' => 'budi'])).'"', false);

    expect($content)->toMatch('/conversation-tab active"\s+href="[^"]*filter='.$filter.'[^"]*"/');
})->with(['unread', 'recent', 'starred']);

test('the tab script shows skeleton rows, swaps only the list parts and falls back to a normal page load', function () {
    $script = file_get_contents(public_path('js/inbox-tabs.js'));

    expect($script)
        ->toContain('.conversation-tab, .conversation-list-actions .dropdown-item')
        ->toContain('skeletonRows()')->toContain('conversation-skeleton-row')
        ->toContain("replaceFrom(doc, '.conversation-tabs')")->toContain("replaceFrom(doc, '.conversation-list-actions')")->toContain("replaceFrom(doc, '#inboxSearchForm')")
        ->toContain("'data-list-poll-url'")->toContain('new DOMParser()')->toContain('AbortController')
        ->toContain('window.history.pushState')->toContain('window.location.href = url')
        ->toContain('event.metaKey')->toContain('event.ctrlKey')
        ->toContain("'data-list-loading'");
});

test('the page loads the tab script and the skeleton rows are styled with the shimmer of the other skeletons', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertSee('js/inbox-tabs.js', false);

    $css = file_get_contents(public_path('css/app.css'));

    expect($css)->toMatch('/\.conversation-skeleton-row \{[^}]*display: flex;/s')
        ->and($css)->toMatch('/\.conversation-skeleton-avatar \{[^}]*border-radius: 50%;/s')
        ->and($css)->toMatch('/@media \(prefers-reduced-motion: reduce\) \{\s*\.skeleton-line \{\s*animation: none;/');
});

test('polling stands still while a tab is loading and drops an answer for a tab that is gone', function () {
    $polling = file_get_contents(public_path('js/inbox-polling.js'));

    expect($polling)->toContain("app.hasAttribute('data-list-loading')")
        ->toContain("url !== app.getAttribute('data-list-poll-url')");
});

test('a conversation whose star was removed is gone from the starred list', function () {
    Http::fake(['ghl.test/conversations/c1' => Http::response(ghlRow('c1', ['contactName' => 'Budi Santoso']))]);
    Conversation::create(['ghl_conversation_id' => 'c1', 'contact_name' => 'Budi Santoso', 'is_starred' => true]);
    $agent = inboxAgent();

    $this->actingAs($agent)->get(route('inbox.index', ['filter' => 'starred']))->assertSee('Budi Santoso');

    $this->actingAs($agent)->putJson(route('inbox.star', 'c1'))->assertOk()->assertExactJson(['is_starred' => false]);

    $this->actingAs($agent)->get(route('inbox.index', ['filter' => 'starred']))->assertDontSee('Budi Santoso')->assertSee('Belum ada percakapan.');
});

test('the row star script removes an unstarred row from the starred tab without a reload', function () {
    $star = file_get_contents(public_path('js/inbox-row-star.js'));
    $navigation = file_get_contents(public_path('js/inbox-navigation.js'));
    $polling = file_get_contents(public_path('js/inbox-polling.js'));
    $css = file_get_contents(public_path('css/app.css'));

    expect($star)
        ->toContain("searchParams.get('filter') === 'starred'")
        ->toContain('if (!starred && isStarredTab())')->toContain('removeRow(row)')
        ->toContain("classList.add('is-removing')")->toContain('prefers-reduced-motion')
        ->toContain('Belum ada percakapan.')->toContain("'data-list-version'")
        ->toContain("'inbox:star-changed'")
        ->and($star)->not->toContain('location.reload')
        ->and($navigation)->toContain("new CustomEvent('inbox:star-changed'")
        ->and($polling)->toContain("version !== app.getAttribute('data-list-version')")
        ->and($css)->toMatch('/\.conversation-row\.is-removing \{[^}]*max-height: 0 !important;[^}]*opacity: 0;[^}]*transition:/s');
});

test('the filter and sort buttons never draw a border, also when the sort button is disabled', function () {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['filter' => 'starred']))->getContent();
    $css = file_get_contents(public_path('css/app.css'));

    expect($content)->toMatch('/id="conversationSortButton"[^>]*disabled/')
        ->and($css)->toMatch('/\.conversation-filter-btn,\s*\.conversation-sort-btn \{[^}]*border: 0;/s')
        ->and($css)->toMatch('/\.conversation-sort-btn:disabled \{[^}]*opacity: \.4;/s');
});

test('the inbox scripts and the stylesheet are loaded with the time of their file so an edited file is never served from the browser cache', function () {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();

    foreach (['navigation', 'polling', 'selection', 'row-star', 'tabs', 'time'] as $name) {
        expect($content)->toContain('js/inbox-'.$name.'.js?v='.filemtime(public_path('js/inbox-'.$name.'.js')));
    }

    expect($content)->toContain('css/app.css?v='.filemtime(public_path('css/app.css')));
});

test('a star that cannot be saved goes back to its state and tells the agent', function () {
    $script = file_get_contents(public_path('js/inbox-row-star.js'));
    $css = file_get_contents(public_path('css/app.css'));

    expect($script)->toContain('render(star, wasStarred)')->toContain('notifyFailure(error)')->toContain('Bintang gagal diperbarui')->toContain('toast: true')
        ->and($css)->toMatch('/\.conversation-item-star:hover,\s*\.conversation-item-star:focus-visible \{[^}]*color: var\(--bs-body-color\);/s')
        ->and($css)->not->toMatch('/\.conversation-item-star:hover[^{]*\{[^}]*--bs-warning/s');
});

test('an opened conversation follows the GoHighLevel layout: contact header, day separator, message card, composer', function () {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['conversation' => 'c1']))->assertOk()->getContent();

    expect($content)->toContain('thread-header-name')->not->toContain('data-status-select')->toContain('data-action="toggle-star"')
        ->and($content)->toContain('data-thread-day=')->toContain('message-bubble-bar')->toContain('message-bubble-preview')
        ->toContain('message-bubble-time')->toContain('data-message-toggle')
        ->and($content)->toContain('thread-composer-send')
        ->and(strpos($content, 'thread-header-name'))->toBeLessThan(strpos($content, 'data-thread-day='))
        ->and(strpos($content, 'data-thread-day='))->toBeLessThan(strpos($content, 'message-bubble-bar'))
        ->and(strpos($content, 'message-bubble-bar'))->toBeLessThan(strpos($content, 'thread-composer-send'));
});

test('older messages start collapsed and the last one is open', function () {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['conversation' => 'c1']))->getContent();

    expect($content)->toContain('aria-expanded="true"')->toContain('aria-expanded="false"')->toMatch('/message-bubble-content"\s+hidden/');
});

test('the thread skeleton has the order of an opened conversation and its styles exist', function () {
    $script = file_get_contents(public_path('js/inbox-navigation.js'));
    $css = file_get_contents(public_path('css/app.css'));
    $skeleton = substr($script, strpos($script, 'function skeleton() {'));

    expect(strpos($skeleton, 'thread-header'))->toBeLessThan(strpos($skeleton, 'thread-day'))
        ->and(strpos($skeleton, 'thread-day'))->toBeLessThan(strpos($skeleton, 'skeletonCard('))
        ->and(strpos($skeleton, 'skeletonCard('))->toBeLessThan(strpos($skeleton, 'thread-composer'));

    foreach (['thread-skeleton-card', 'thread-skeleton-bar', 'thread-skeleton-row', 'thread-skeleton-avatar', 'thread-skeleton-pill', 'thread-skeleton-input'] as $class) {
        expect($css)->toContain('.'.$class);
    }

    expect($script)->toContain('data-message-toggle')->toContain('fitFrames(content)');
});

test('the thread header shows only the name and three icons: star, delete and read/unread, without the status dropdown', function () {
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['conversation' => 'c1']))->assertOk()->getContent();
    $header = substr($content, strpos($content, 'thread-header-row'), strpos($content, 'id="threadMessages"') - strpos($content, 'thread-header-row'));

    expect($header)->toContain('data-action="toggle-star"')->toContain('data-action="delete-conversation"')->toContain('data-action="toggle-read"')
        ->not->toContain('data-status-select')->not->toContain('<select')->not->toContain('<small')
        ->and(strpos($header, 'toggle-star'))->toBeLessThan(strpos($header, 'delete-conversation'))
        ->and(strpos($header, 'delete-conversation'))->toBeLessThan(strpos($header, 'toggle-read'));
});

test('the header trash icon deletes the open conversation through the bulk endpoint after a confirmation', function () {
    $script = file_get_contents(public_path('js/inbox-navigation.js'));

    expect($script)->toContain('[data-action="delete-conversation"]')->toContain("action: 'delete'")->toContain('data-bulk-url')
        ->toContain("searchParams.delete('conversation')")->toContain('Percakapan gagal dihapus');
});

test('opening an unread conversation does not mark it read, here or in GHL', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->getJson(route('inbox.index', ['conversation' => 'c1']))->assertOk()->assertJsonPath('is_read', false);

    expect(Conversation::where('ghl_conversation_id', 'c1')->sole()->is_read)->toBeFalse();

    Http::assertNotSent(fn (Request $request) => $request->method() === 'PUT');
});

test('opening a conversation that is already read does not call GHL to update it', function () {
    fakeInboxGhl();
    Conversation::create(['ghl_conversation_id' => 'c1', 'is_read' => true]);

    $this->actingAs(inboxAgent())->getJson(route('inbox.index', ['conversation' => 'c1']))->assertOk();

    Http::assertNotSent(fn (Request $request) => $request->method() === 'PUT');
});

test('a read flag left by an older version is corrected from GHL when the conversation is opened', function () {
    fakeInboxGhl();
    Conversation::create(['ghl_conversation_id' => 'c1', 'is_read' => true]);

    $this->actingAs(inboxAgent())->getJson(route('inbox.index', ['conversation' => 'c1']))->assertOk()->assertJsonPath('is_read', false);

    expect(Conversation::where('ghl_conversation_id', 'c1')->sole()->is_read)->toBeFalse();
});

test('marking read or unread by hand and in bulk is sent to GHL too', function () {
    fakeInboxGhl();
    $agent = inboxAgent();
    Conversation::create(['ghl_conversation_id' => 'c1', 'is_read' => false]);

    $this->actingAs($agent)->putJson(route('inbox.read.toggle', 'c1'))->assertExactJson(['is_read' => true]);
    $this->actingAs($agent)->putJson(route('inbox.read.toggle', 'c1'))->assertExactJson(['is_read' => false]);
    $this->actingAs($agent)->postJson(route('inbox.bulk'), ['ids' => ['c1'], 'action' => 'read'])->assertOk();

    $sent = Http::recorded(fn (Request $request) => $request->method() === 'PUT')->map(fn ($pair) => $pair[0]['unreadCount'])->all();

    expect($sent)->toBe([0, 1, 0]);
});

test('starring through the bulk endpoint does not touch the read state in GHL', function () {
    fakeInboxGhl();
    Conversation::create(['ghl_conversation_id' => 'c1', 'is_read' => false]);

    $this->actingAs(inboxAgent())->postJson(route('inbox.bulk'), ['ids' => ['c1'], 'action' => 'star'])->assertOk();

    Http::assertNotSent(fn (Request $request) => $request->method() === 'PUT' && isset($request['unreadCount']));
});

test('the unread tab badge follows a conversation that turns read', function () {
    fakeInboxGhl([ghlRow('c1', ['unreadCount' => 2])], ['ghl.test/conversations/search*' => Http::response(['conversations' => [ghlRow('c1', ['unreadCount' => 2])], 'total' => 5])]);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();
    $script = file_get_contents(public_path('js/inbox-navigation.js'));

    expect($content)->toContain('data-tab="unread"')->toContain('data-count="5"')
        ->and($script)->toContain('shiftUnreadBadge(isRead ? -1 : 1)');
});

test('thread cards never shrink inside the scrolling thread, avatars are not bold, and the thread follows frames that load late', function () {
    $css = file_get_contents(public_path('css/app.css'));
    $script = file_get_contents(public_path('js/inbox-navigation.js'));

    expect($css)->toMatch('/\.message-bubble \{[^}]*flex-shrink: 0;/s')
        ->and($css)->toMatch('/\.thread-day \{[^}]*flex-shrink: 0;/s')
        ->and($css)->toMatch('/\.thread-header \.avatar-initial,\s*\.message-bubble \.avatar-initial \{[^}]*font-weight: 500;/s')
        ->and($script)->toContain('keepAtBottomUntil')->toContain('scrollThreadToBottom(true)')->toContain("['wheel', 'touchmove', 'keydown']");
});

test('opening a thread does not wait for the contact or the payments: only the conversation and its messages are loaded', function () {
    fakeInboxGhl();

    inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk();

    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/contacts/') || str_contains($request->url(), '/payments/'));
    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/conversations/c1/messages'));
});

test('the full page also leaves the profile for later and carries its address', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index', ['conversation' => 'c1']))->assertOk()
        ->assertSee('data-info-url="'.route('inbox.profile', 'c1').'"', false)
        ->assertSee('Mohon bantuannya soal refund');

    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/contacts/') || str_contains($request->url(), '/payments/'));
});

test('a thread opens with one small page of its newest messages and a sentinel for the older ones', function () {
    $page = fn (string $last) => Http::response(['messages' => ['lastMessageId' => $last, 'nextPage' => true, 'messages' => [
        ['id' => 'm'.$last, 'direction' => 'inbound', 'body' => 'Pesan '.$last, 'dateAdded' => '2026-08-16T09:00:00Z'],
    ]]]);

    fakeInboxGhl(extra: ['ghl.test/conversations/c1/messages*' => $page('x')]);


    $thread = inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk()->json('thread_html');

    expect($thread)->toContain('data-thread-older')->toContain('data-before="x"')->toContain(e(route('inbox.older', 'c1')));
    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/conversations/c1/messages') && (ghlQuery($request)['limit'] ?? null) === '8');
});

test('the profile endpoint needs the inbox permission and a loadable conversation', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/nope' => Http::response([], 404)]);

    $this->actingAs(User::factory()->create())->getJson(route('inbox.profile', 'c1'))->assertForbidden();
    inboxJson(route('inbox.profile', 'nope'))->assertStatus(502);
});

test('the thread script loads the profile after the thread and drops an answer for another conversation', function () {
    $script = file_get_contents(public_path('js/inbox-navigation.js'));

    expect($script)->toContain('function loadProfile()')->toContain('data-info-url')->toContain('id === activeId()')
        ->and(substr_count($script, 'loadProfile();'))->toBe(2);
});

test('a message card has an expand icon, shows the recipient when open and keeps its content inside the card', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/c1/messages*' => Http::response(['messages' => ['lastMessageId' => null, 'nextPage' => false, 'messages' => [
        ['id' => 'm1', 'direction' => 'inbound', 'body' => 'Halo Ben', 'subject' => 'Memo penting', 'to' => ['support@example.com', 'ben@example.com'], 'dateAdded' => '2026-08-16T09:00:00Z'],
    ]]])]);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index', ['conversation' => 'c1']))->assertOk()->getContent();

    expect($content)->toContain('data-message-expand')->toContain('bx-fullscreen')->toContain('id="messageModal"')->toContain('modal-xl')
        ->and($content)->toContain('data-message-toggle')->toContain('Memo penting');
});

test('the message card script folds on the whole header, ignores links and selections, and opens the expand icon in the modal', function () {
    $script = file_get_contents(public_path('js/inbox-navigation.js'));
    $css = file_get_contents(public_path('css/app.css'));

    expect($script)->toContain("closest('.message-bubble-bar, .message-bubble-head')")->toContain("closest('[data-message-expand]')")
        ->toContain('openMessageModal(bubble)')->toContain('toggleMessage(bubble)')->toContain('getSelection()')->toContain("closest('a')")
        ->toContain("'shown.bs.modal'")->toContain('bootstrap.Modal.getOrCreateInstance')
        ->and($css)->toMatch('/\.message-bubble-bar,\s*\.message-bubble-head \{\s*cursor: pointer;/')
        ->and($css)->toMatch('/\.message-bubble\.is-open \.message-bubble-preview,\s*\.message-modal-head \.message-bubble-preview \{\s*display: none;/');
});

test('a conversation GHL returns without a contact name gets it from the contact, so the thread header never says "Tanpa nama"', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/c1' => Http::response(ghlRow('c1', ['contactId' => 'ct_1', 'contactName' => null, 'email' => null, 'phone' => null]))]);

    $thread = inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk()->json('thread_html');

    expect($thread)->toContain('thread-header-name')->toContain('Budi Santoso')->not->toContain('Tanpa nama')
        ->and(Conversation::where('ghl_conversation_id', 'c1')->sole()->contact_name)->toBe('Budi Santoso');
});

test('a customer message that only carries an email address is shown under the contact name, not the email', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/c1/messages*' => Http::response(['messages' => ['lastMessageId' => null, 'nextPage' => false, 'messages' => [
        ['id' => 'm1', 'direction' => 'inbound', 'body' => 'Halo tim', 'from' => 'budi@example.com', 'dateAdded' => '2026-08-16T09:00:00Z'],
    ]]])]);

    $thread = inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk()->json('thread_html');

    expect($thread)->toContain('message-bubble-sender text-truncate">Budi Santoso')->not->toContain('budi@example.com');
});

test('opening a thread fetches the emails of the page together and shows every one of them', function () {
    fakeInboxGhl(extra: [
        'ghl.test/conversations/c1/messages*' => Http::response(['messages' => ['lastMessageId' => null, 'nextPage' => false, 'messages' => [
            ['id' => 'x1', 'direction' => 'inbound', 'body' => '', 'meta' => ['email' => ['messageIds' => ['e1']]], 'dateAdded' => '2026-08-16T09:00:00Z'],
            ['id' => 'x2', 'direction' => 'inbound', 'body' => '', 'meta' => ['email' => ['messageIds' => ['e2']]], 'dateAdded' => '2026-08-16T09:10:00Z'],
        ]]]),
        'ghl.test/conversations/messages/email/e1' => Http::response(['emailMessage' => ['body' => 'Isi email satu', 'from' => 'Budi <budi@example.com>', 'direction' => 'inbound', 'subject' => 'Satu']]),
        'ghl.test/conversations/messages/email/e2' => Http::response(['emailMessage' => ['body' => 'Isi email dua', 'from' => 'Budi <budi@example.com>', 'direction' => 'inbound', 'subject' => 'Dua']]),
    ]);

    $thread = inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk()->json('thread_html');

    expect($thread)->toContain('Isi email satu')->toContain('Isi email dua');
    expect(Http::recorded(fn (Request $request) => str_contains($request->url(), '/conversations/messages/email/'))->count())->toBe(2);
});

test('an email whose content cannot be read stays in the thread as a placeholder and the thread says it is incomplete', function () {
    fakeInboxGhl(extra: [
        'ghl.test/conversations/c1/messages*' => Http::response(['messages' => ['lastMessageId' => null, 'nextPage' => false, 'messages' => [
            ['id' => 'x1', 'direction' => 'inbound', 'body' => '', 'meta' => ['email' => ['messageIds' => ['e1'], 'subject' => 'Tagihan Agustus']], 'dateAdded' => '2026-08-16T09:00:00Z'],
            ['id' => 'm2', 'direction' => 'outbound', 'body' => 'Baik, kami cek', 'dateAdded' => '2026-08-16T09:30:00Z'],
        ]]]),
        'ghl.test/conversations/messages/email/e1' => Http::response(['message' => 'error'], 500),
    ]);

    $thread = inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk()->json('thread_html');

    expect($thread)->toContain('Tagihan Agustus')->toContain('Isi email ini tidak dapat dimuat dari GoHighLevel')->toContain('Baik, kami cek')
        ->toContain('data-thread-notice')->toContain('data-thread-retry')->toContain('1 email tanpa isi');
});

test('a page of messages GHL does not answer is announced instead of silently shortening the thread', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/c1/messages*' => Http::response(['message' => 'down'], 500)]);

    $thread = inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk()->json('thread_html');

    expect($thread)->toContain('Sebagian pesan tidak berhasil diambil')->toContain('data-thread-retry');
});

test('a complete thread shows no notice, and the retry button loads the conversation again', function () {
    fakeInboxGhl();

    $thread = inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk()->json('thread_html');
    $script = file_get_contents(public_path('js/inbox-navigation.js'));

    expect($thread)->not->toContain('data-thread-notice')
        ->and($script)->toContain('[data-thread-retry]')->toContain('openConversation(url.toString(), activeId(), false)');
});

test('the thread report lists every entry GHL returns and what the inbox shows for it, without printing content', function () {
    fakeInboxGhl(extra: [
        'ghl.test/conversations/c1/messages*' => Http::response(['messages' => ['lastMessageId' => null, 'nextPage' => false, 'messages' => [
            ['id' => 'm1', 'type' => 'TYPE_SMS', 'direction' => 'inbound', 'body' => 'Rahasia isi pesan', 'dateAdded' => '2026-08-16T09:00:00Z'],
            ['id' => 'x2', 'type' => 'TYPE_EMAIL', 'direction' => 'outbound', 'body' => '', 'meta' => ['email' => ['messageIds' => ['e2']]], 'dateAdded' => '2026-08-16T09:10:00Z'],
        ]]]),
        'ghl.test/conversations/messages/email/e2' => Http::response(['message' => 'gone'], 404),
    ]);

    $this->artisan('ghl:thread-report', ['conversation' => 'c1'])
        ->expectsOutputToContain('Entries: 2')
        ->expectsOutputToContain('last page reached')
        ->expectsOutputToContain('placeholder (1 email unreadable)')
        ->doesntExpectOutputToContain('Rahasia isi pesan')
        ->assertSuccessful();
});

test('message frames are fitted to their content and keep following it, so a body never gets a small scroll area of its own', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/c1/messages*' => Http::response(['messages' => ['lastMessageId' => null, 'nextPage' => false, 'messages' => [
        ['id' => 'm1', 'direction' => 'inbound', 'body' => '<p>Isi <b>HTML</b></p>', 'dateAdded' => '2026-08-16T09:00:00Z'],
    ]]])]);

    $content = inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk()->json('thread_html');
    $script = file_get_contents(public_path('js/inbox-navigation.js'));
    $css = file_get_contents(public_path('css/app.css'));

    expect($content)->toContain('class="message-bubble-frame" scrolling="no"')
        ->and($script)->toContain('documentElement.getBoundingClientRect().height')->toContain('ResizeObserver')->toContain("[150, 600, 1500, 3500]")
        ->toContain("removeAttribute('data-fitted')")
        ->and($css)->toMatch('/\.message-bubble-frame \{\s*overflow: hidden;/');
});

test('attachments are replaced by a disabled "Lihat di GHL" button and never link to or preview the files', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/c1/messages*' => Http::response(['messages' => ['lastMessageId' => null, 'nextPage' => false, 'messages' => [
        ['id' => 'm1', 'direction' => 'inbound', 'body' => 'Lihat lampiran', 'dateAdded' => '2026-08-16T09:00:00Z', 'attachments' => [
            ['url' => 'https://storage.example.com/a/foto%201.jpg', 'name' => 'Foto 1.jpg'],
            'https://storage.example.com/b/dokumen.pdf',
        ]],
    ]]])]);

    $thread = inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk()->json('thread_html');

    expect($thread)->toContain('Lihat di GHL')->toMatch('/<button[^>]*disabled[^>]*>\s*<i class="bx bx-paperclip"><\/i> Lihat di GHL/')
        ->not->toContain('message-attachment-image')->not->toContain('/inbox/image-proxy')->not->toContain('/inbox/attachment?')
        ->not->toContain('dokumen.pdf')->not->toContain('Foto 1.jpg');
});

test('the quoted history has a label that follows its state and a close control at its end', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/c1/messages*' => Http::response(['messages' => ['lastMessageId' => null, 'nextPage' => false, 'messages' => [
        ['id' => 'm1', 'direction' => 'inbound', 'body' => "Terima kasih.\n\nOn Mon, 25 Nov 2026, Dom wrote:\n> Salam", 'dateAdded' => '2026-08-16T09:00:00Z'],
    ]]])]);

    $thread = inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk()->json('thread_html');

    expect($thread)->toContain('quote-label-show')->toContain('quote-label-hide')->toContain('data-quote-close');
});

test('a plain text message is normalized: no run of blank lines', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/c1/messages*' => Http::response(['messages' => ['lastMessageId' => null, 'nextPage' => false, 'messages' => [
        ['id' => 'm1', 'direction' => 'inbound', 'body' => "Halo   tim\n\n\n\n\nTerima kasih   ", 'dateAdded' => '2026-08-16T09:00:00Z'],
    ]]])]);

    $thread = inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk()->json('thread_html');

    expect($thread)->toMatch('/Halo tim<br>\s*<br>\s*Terima kasih/')->not->toMatch('/<br>\s*<br>\s*<br>/');
});

test('the quote close control and the frame refit are wired in the script, and no picture viewer is left', function () {
    fakeInboxGhl();

    $page = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();
    $script = file_get_contents(public_path('js/inbox-navigation.js'));

    expect($page)->not->toContain('id="imageViewerModal"')
        ->and($script)->not->toContain('data-image-viewer')->toContain("closest('[data-quote-close]')")->toContain("addEventListener('toggle'");
});

test('read and star follow GHL in the list: read in GHL is read here, starred in GHL is starred here', function () {
    fakeInboxGhl([ghlRow('c1', ['unreadCount' => 0, 'starred' => true]), ghlRow('c2', ['unreadCount' => 2])]);
    $agent = inboxAgent();

    \App\Models\Conversation::factory()->create(['ghl_conversation_id' => 'c1', 'is_read' => false, 'is_starred' => false]);

    $html = $this->actingAs($agent)->get(route('inbox.index'))->getContent();

    expect($html)->toMatch('/data-conversation-id="c1"/')->not->toMatch('/is-unread[^>]*\n?[^>]*data-conversation-id="c1"/')
        ->and($html)->toMatch('/is-unread[^>]*\s+data-conversation-id="c2"/');
});

test('starring a conversation is sent to GHL as well', function () {
    fakeInboxGhl();
    Http::fake(['ghl.test/conversations/c1' => Http::response(['success' => true])]);

    $this->actingAs(inboxAgent())->putJson(route('inbox.star', 'c1'))->assertOk();

    Http::assertSent(fn (\Illuminate\Http\Client\Request $request) => $request->method() === 'PUT'
        && str_ends_with($request->url(), '/conversations/c1') && $request['starred'] === true);
});

test('load more is appended in place by the script instead of following the link', function () {
    $script = file_get_contents(public_path('js/inbox-tabs.js'));

    expect($script)->toContain("closest('[data-load-more]')")->toContain('insertBefore(document.importNode(row, true), more)');
});

test('the load-more cursor follows the last message date, the field GHL sorts the list by', function () {
    $rows = array_map(fn (int $i) => ghlRow("c{$i}", ['dateUpdated' => '2026-08-20T10:00:00Z', 'lastMessageDate' => '2026-08-16T10:00:00Z']), range(1, 20));
    fakeInboxGhl($rows);

    $content = $this->actingAs(inboxAgent())->get(route('inbox.index'))->getContent();

    expect($content)->toContain(e(route('inbox.index', ['startAfterDate' => '2026-08-16T10:00:00Z', 'startAfter' => 'c20'])));
});

test('the list poll moves a conversation that got a new message to its place instead of leaving it where it was', function () {
    $script = file_get_contents(public_path('js/inbox-polling.js'));

    expect($script)->toContain('var expectedNext = previous ? previous.nextElementSibling')->toContain('previous.after(existing)');
});

test('the list poll takes out a row that left the polled window of GHL', function () {
    $script = file_get_contents(public_path('js/inbox-polling.js'));

    expect($script)->toContain('stale.forEach(function (row) { row.remove(); })')->toContain('if (row === previous)');
});

test('the list is shown newest message first even when the search answers out of order', function () {
    fakeInboxGhl([
        ghlRow('c1', ['contactName' => 'Lama', 'lastMessageDate' => '2026-11-30T10:00:00Z']),
        ghlRow('c2', ['contactName' => 'Baru', 'lastMessageDate' => '2026-12-02T09:00:00Z']),
        ghlRow('c3', ['contactName' => 'Tengah', 'lastMessageDate' => '2026-12-01T09:00:00Z']),
    ]);

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertSeeInOrder(['Baru', 'Tengah', 'Lama']);
});

test('the older endpoint returns the next older page of bubbles from the cursor, with the cursor after it', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/c1/messages*' => fn (Request $request) => str_contains($request->url(), 'lastMessageId=x')
        ? Http::response(['messages' => ['lastMessageId' => 'y', 'nextPage' => true, 'messages' => [
            ['id' => 'm0', 'direction' => 'inbound', 'body' => 'Pesan lama', 'dateAdded' => '2026-08-10T09:00:00Z'],
        ]]])
        : Http::response(['messages' => ['lastMessageId' => null, 'nextPage' => false, 'messages' => []]])]);

    $response = inboxJson(route('inbox.older', ['conversation' => 'c1', 'before' => 'x']))->assertOk();

    expect($response->json('html'))->toContain('Pesan lama')->toContain('data-message-id="m0"')->toContain('data-thread-day="2026-08-10"')
        ->and($response->json('next_cursor'))->toBe('y');

    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'lastMessageId=x') && (ghlQuery($request)['limit'] ?? null) === '8');
});

test('the older endpoint needs a cursor, the inbox permission and a page GHL answers', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/c1/messages*' => Http::response(['message' => 'down'], 500)]);

    inboxJson(route('inbox.older', 'c1'))->assertStatus(422);
    inboxJson(route('inbox.older', ['conversation' => 'c1', 'before' => 'x']))->assertStatus(502);
    $this->actingAs(User::factory()->create())->getJson(route('inbox.older', ['conversation' => 'c1', 'before' => 'x']))->assertForbidden();
});

test('the last older page removes the sentinel: the cursor is empty when the thread starts there', function () {
    fakeInboxGhl(extra: ['ghl.test/conversations/c1/messages*' => Http::response(['messages' => ['lastMessageId' => null, 'nextPage' => false, 'messages' => [
        ['id' => 'm0', 'direction' => 'inbound', 'body' => 'Pesan pertama', 'dateAdded' => '2026-08-10T09:00:00Z'],
    ]]])]);

    inboxJson(route('inbox.older', ['conversation' => 'c1', 'before' => 'x']))->assertOk()->assertJsonPath('next_cursor', null);
    expect(inboxJson(route('inbox.index', ['conversation' => 'c1']))->json('thread_html'))->not->toContain('data-thread-older');
});

test('the thread script loads older messages while scrolling up, with a skeleton, keeping the scroll position', function () {
    $script = file_get_contents(public_path('js/inbox-navigation.js'));
    $css = file_get_contents(public_path('css/app.css'));

    expect($script)->toContain('IntersectionObserver')->toContain('function loadOlderMessages()')->toContain("classList.add('is-loading')")
        ->toContain('container.scrollTop = topBefore + (container.scrollHeight - heightBefore)')->toContain('[data-older-retry]')
        ->and($css)->toContain('.thread-older.is-loading .thread-skeleton-card');
});

test('polling the open thread reads one page only', function () {
    fakeInboxGhl();

    inboxJson(route('inbox.messages', ['conversation' => 'c1', 'since' => 1]))->assertOk();

    expect(Http::recorded(fn (Request $request) => str_contains($request->url(), '/conversations/c1/messages'))->count())->toBe(1);
});

test('the stream pushes the list and the messages of the open conversation as server-sent events, then asks to reconnect', function () {
    config(['inbox.stream_seconds' => 1, 'inbox.stream_tick_seconds' => 1]);
    fakeInboxGhl();

    $response = $this->actingAs(inboxAgent())->get(route('inbox.stream', ['conversation' => 'c1']));

    $response->assertOk()->assertHeader('Content-Type', 'text/event-stream; charset=utf-8');

    $content = $response->streamedContent();

    expect($content)->toContain("event: list\ndata: ")->toContain('data-conversation-id=')
        ->toContain("event: messages\ndata: ")->toContain('Mohon bantuannya soal refund')
        ->toContain("event: reconnect\n");
});

test('the stream sends an unchanged list only once and needs the inbox permission', function () {
    config(['inbox.stream_seconds' => 2, 'inbox.stream_tick_seconds' => 1]);
    fakeInboxGhl();

    $content = $this->actingAs(inboxAgent())->get(route('inbox.stream'))->streamedContent();

    expect(substr_count($content, 'event: list'))->toBe(1);

    $this->actingAs(User::factory()->create())->get(route('inbox.stream'))->assertForbidden();
});

test('the page offers the stream url unless the stream is switched off, and the script falls back to polling', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertSee('data-stream-url="'.route('inbox.stream').'"', false);

    config(['inbox.stream' => false]);
    $this->actingAs(inboxAgent())->get(route('inbox.index'))->assertDontSee('data-stream-url', false);

    $script = file_get_contents(public_path('js/inbox-polling.js'));

    expect($script)->toContain('new EventSource(')->toContain("addEventListener('list'")->toContain("addEventListener('messages'")
        ->toContain('failures >= 3')->toContain('startPolling();');
});

test('the older-messages skeleton cannot shrink into the messages: it keeps its own height in the column', function () {
    $css = file_get_contents(public_path('css/app.css'));

    expect($css)->toMatch('/\.thread-older \{[^}]*flex-shrink: 0;[^}]*\}/')->toMatch('/\.thread-older \.thread-skeleton-card \{[^}]*flex-shrink: 0;/');
});

test('the thread header escalation icon opens a modal listing the enabled templates as buttons', function () {
    fakeInboxGhl();

    Escalation::create(['name' => 'Refund', 'key' => 'refund', 'enabled' => true, 'sort_order' => 1]);
    Escalation::create(['name' => 'Nonaktif', 'key' => 'nonaktif', 'enabled' => false, 'sort_order' => 2]);

    $thread = inboxJson(route('inbox.index', ['conversation' => 'c1']))->assertOk()->json('thread_html');

    expect($thread)->toContain('id="threadEscalationButton"')->toContain('data-bs-target="#threadEscalationModal"')->not->toContain('dropdown-menu');

    $this->actingAs(inboxAgent())->get(route('inbox.index', ['conversation' => 'c1']))
        ->assertOk()
        ->assertSee('id="threadEscalationModal"', false)
        ->assertSee('data-escalation-key="refund"', false)
        ->assertSee('data-escalation-url="'.route('escalations.index', ['type' => 'refund']).'"', false)
        ->assertDontSee('Nonaktif')
        ->assertDontSee('Belum ada eskalasi yang dikonfigurasi.');
});

test('the escalation modal shows an empty state when nothing is configured', function () {
    fakeInboxGhl();

    $this->actingAs(inboxAgent())->get(route('inbox.index', ['conversation' => 'c1']))
        ->assertOk()
        ->assertSee('id="threadEscalationModal"', false)
        ->assertSee('Belum ada eskalasi yang dikonfigurasi.');
});

test('the escalation icon and modal are hidden without the escalation permission', function () {
    fakeInboxGhl();

    $user = User::factory()->create()->givePermissionTo('inbox');

    $this->actingAs($user)->get(route('inbox.index', ['conversation' => 'c1']))->assertOk()->assertDontSee('threadEscalationModal');
    expect($this->actingAs($user)->json('GET', route('inbox.index', ['conversation' => 'c1']))->json('thread_html'))->not->toContain('threadEscalationButton');
});
