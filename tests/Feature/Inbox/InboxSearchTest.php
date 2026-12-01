<?php

use App\Models\Conversation;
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

/**
 * @param  array<int, array<string, mixed>>  $rows
 */
function fakeSearchGhl(array $rows): void
{
    Http::fake(['ghl.test/conversations/search*' => Http::response(['conversations' => $rows, 'total' => count($rows)])]);
}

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

test('the panel search finds conversations by name, email or phone and lists them with a link', function () {
    fakeSearchGhl([searchRow('c1'), searchRow('c2', ['contactName' => 'Budi Lain', 'email' => 'lain@example.com', 'phone' => '+62822'])]);

    $response = $this->actingAs($this->agent)->getJson(route('inbox.search', ['q' => 'budi']))->assertOk();

    expect($response->json('results'))->toBe([
        ['id' => 'c1', 'name' => 'Budi Santoso', 'email' => 'budi@example.com', 'phone' => '+62811', 'preview' => 'Mohon refund', 'url' => route('inbox.index', ['conversation' => 'c1'])],
        ['id' => 'c2', 'name' => 'Budi Lain', 'email' => 'lain@example.com', 'phone' => '+62822', 'preview' => 'Mohon refund', 'url' => route('inbox.index', ['conversation' => 'c2'])],
    ]);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/conversations/search')
        && ghlQuery($request)['query'] === 'budi' && ghlQuery($request)['limit'] === '20');
});

test('a search does not create local rows', function () {
    fakeSearchGhl([searchRow('c1')]);

    $this->actingAs($this->agent)->getJson(route('inbox.search', ['q' => 'budi']))->assertOk();

    expect(Conversation::count())->toBe(0);
});

test('fewer than two characters give no results and no request', function (string $query) {
    $response = $this->actingAs($this->agent)->getJson(route('inbox.search', ['q' => $query]))->assertOk();

    expect($response->json('results'))->toBe([]);

    Http::assertNothingSent();
})->with(['empty' => '', 'blank' => '   ', 'one character' => 'b']);

test('a missing query gives no results', function () {
    expect($this->actingAs($this->agent)->getJson(route('inbox.search'))->json('results'))->toBe([]);

    Http::assertNothingSent();
});

test('the query is trimmed and cut to 100 characters', function () {
    fakeSearchGhl([]);

    $this->actingAs($this->agent)->getJson(route('inbox.search', ['q' => '  '.str_repeat('a', 150).'  ']))->assertOk();

    Http::assertSent(fn (Request $request) => ghlQuery($request)['query'] === str_repeat('a', 100));
});

test('a result without a name shows the email, then the phone, then a placeholder', function () {
    fakeSearchGhl([
        searchRow('c1', ['contactName' => null, 'fullName' => null, 'email' => 'tanpa.nama@example.com']),
        searchRow('c2', ['contactName' => null, 'fullName' => null, 'email' => null, 'phone' => '+62899']),
        searchRow('c3', ['contactName' => null, 'fullName' => null, 'email' => null, 'phone' => null]),
    ]);

    $names = collect($this->actingAs($this->agent)->getJson(route('inbox.search', ['q' => 'xx']))->json('results'))->pluck('name')->all();

    expect($names)->toBe(['tanpa.nama@example.com', '+62899', 'Tanpa nama']);
});

test('no match gives an empty list for the empty state', function () {
    fakeSearchGhl([]);

    $this->actingAs($this->agent)->getJson(route('inbox.search', ['q' => 'tidak ada']))->assertOk()->assertExactJson(['results' => []]);
});

test('a GHL failure answers 502 with a message', function () {
    Http::fake(['ghl.test/conversations/search*' => Http::response([], 500)]);

    $this->actingAs($this->agent)->getJson(route('inbox.search', ['q' => 'budi']))
        ->assertStatus(502)
        ->assertJsonPath('message', 'Pencarian tidak dapat dimuat dari GoHighLevel. Coba lagi sebentar lagi.');
});

test('without a GHL configuration the search says so and sends nothing', function () {
    configureGhl(['api_key' => null, 'location_id' => null]);

    $this->actingAs($this->agent)->getJson(route('inbox.search', ['q' => 'budi']))->assertStatus(503)->assertJsonPath('message', 'GoHighLevel belum dikonfigurasi.');

    Http::assertNothingSent();
});

test('search is a route of its own and not read as a conversation id', function () {
    fakeSearchGhl([]);

    $this->actingAs($this->agent)->getJson('/inbox/search?q=budi')->assertOk()->assertJsonStructure(['results']);
});

test('the search answer is not cacheable', function () {
    fakeSearchGhl([]);

    $response = $this->actingAs($this->agent)->getJson(route('inbox.search', ['q' => 'budi']));

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Vary'))->toContain('Accept');
});

test('the search is closed to users without the inbox permission and to guests', function () {
    $this->actingAs(User::factory()->create())->getJson(route('inbox.search', ['q' => 'budi']))->assertForbidden();

    auth()->logout();

    $this->get(route('inbox.search', ['q' => 'budi']))->assertRedirect(route('login.index'));

    Http::assertNothingSent();
});

test('the panel has the GHL placeholder, an input at the top and an empty results area below it', function () {
    fakeSearchGhl([]);

    $content = $this->actingAs($this->agent)->get(route('inbox.index'))->getContent();
    $panel = substr($content, strpos($content, 'id="inboxSearchBox"'), strpos($content, 'id="inboxRailHandle"') - strpos($content, 'id="inboxSearchBox"'));

    expect($panel)->toContain('data-search-url="'.route('inbox.search').'"')
        ->toContain('placeholder="Cari nama, email, atau nomor telepon"')
        ->toMatch('/<form[^>]*id="inboxSearchForm".*<\/form>\s*<div id="inboxSearchResults" class="search-results" aria-live="polite"><\/div>/s')
        ->and(strpos($panel, 'type="search"'))->toBeLessThan(strpos($panel, 'id="inboxSearchResults"'))
        ->and($panel)->not->toContain('<h2')->not->toContain('<button');
});

test('the search script searches while typing and on Enter, in the panel, without reloading or unsafe html', function () {
    $script = file_get_contents(public_path('js/inbox-search.js'));

    expect($script)->toContain('DEBOUNCE_MS = 300')->toContain('MIN_LENGTH = 2')
        ->toContain('AbortController')
        ->toContain("addEventListener('input'")
        ->toContain("addEventListener('submit'")->toContain('event.preventDefault()')
        ->toContain('textContent')->toContain('Tidak ada hasil')
        ->toContain("'Escape'")->toContain('inboxSearchToggle')
        ->not->toContain('innerHTML')->not->toContain('insertAdjacentHTML');
});

test('a search result opens the conversation like a row of the list', function () {
    $navigation = file_get_contents(public_path('js/inbox-navigation.js'));

    expect($navigation)->toContain('.conversation-item, .search-result')->toContain("classList.contains('search-result')");
});

test('the results look like clean rows below the input', function () {
    $css = file_get_contents(public_path('css/app.css'));

    expect($css)->toContain('.search-results')->toContain('.search-result')->toContain('.search-results-message')->toContain('.search-result-name')
        ->and($css)->toMatch('/\.inbox-rail-panel \{\s*overflow-y: auto;/');
});

test('the search through the URL still filters the conversation list', function () {
    fakeSearchGhl([searchRow('c7', ['contactName' => 'Budi Hasil Cari'])]);

    $this->actingAs($this->agent)->get(route('inbox.index', ['q' => 'budi']))->assertOk()->assertSee('Budi Hasil Cari')->assertSee('data-rail="closed"', false)->assertSee('inbox-rail-btn is-active', false);
});
