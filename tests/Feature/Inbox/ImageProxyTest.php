<?php

use App\Models\User;
use App\Support\EmailImageProxy;
use App\Support\PublicHostResolver;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    configureGhl();
    Cache::flush();
    $this->agent = User::factory()->create()->assignRole('agent');
});

function placeholderBytes(): string
{
    return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
}

function proxied(string $url, ?string $signature = null)
{
    return test()->actingAs(test()->agent)->get(route('inbox.image-proxy', ['url' => $url, 'sig' => $signature ?? EmailImageProxy::sign($url)]));
}

function resolvesTo(string $host, array $ips): void
{
    test()->mock(PublicHostResolver::class, fn ($mock) => $mock->shouldReceive('resolve')->with($host)->andReturn($ips));
}

test('only http and https images are rewritten to the signed proxy', function () {
    $proxied = EmailImageProxy::proxiedSrc('https://cdn.example.com/a.png?x=1');

    expect($proxied)->toStartWith(route('inbox.image-proxy'))
        ->and($proxied)->toContain('sig='.EmailImageProxy::sign('https://cdn.example.com/a.png?x=1'));

    expect(EmailImageProxy::proxiedSrc('//cdn.example.com/a.png'))->toContain(rawurlencode('https://cdn.example.com/a.png'))
        ->and(EmailImageProxy::proxiedSrc('cid:logo@x'))->toBe('cid:logo@x')
        ->and(EmailImageProxy::proxiedSrc('data:image/png;base64,AAAA'))->toBe('data:image/png;base64,AAAA')
        ->and(EmailImageProxy::proxiedSrc('/images/a.png'))->toBe('/images/a.png');
});

test('the signature depends on the url and on the app key', function () {
    expect(EmailImageProxy::verify('https://a.test/x.png', EmailImageProxy::sign('https://a.test/x.png')))->toBeTrue()
        ->and(EmailImageProxy::verify('https://a.test/y.png', EmailImageProxy::sign('https://a.test/x.png')))->toBeFalse()
        ->and(EmailImageProxy::verify('https://a.test/x.png', null))->toBeFalse()
        ->and(EmailImageProxy::verify('', EmailImageProxy::sign('')))->toBeFalse();

    config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);

    expect(EmailImageProxy::verify('https://a.test/x.png', hash_hmac('sha256', 'https://a.test/x.png', 'another key')))->toBeFalse();
});

test('a wrong or missing signature gives the 1x1 placeholder and no request', function (?string $signature) {
    $response = test()->actingAs($this->agent)->get(route('inbox.image-proxy', array_filter(['url' => 'https://cdn.example.com/a.png', 'sig' => $signature])));

    $response->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('image/png')
        ->and($response->getContent())->toBe(placeholderBytes());

    Http::assertNothingSent();
})->with(['wrong' => 'deadbeef', 'missing' => null]);

test('internal and reserved addresses are never fetched, even with a valid signature', function (string $url) {
    $response = proxied($url);

    expect($response->getContent())->toBe(placeholderBytes());

    Http::assertNothingSent();
})->with([
    'cloud metadata' => ['http://169.254.169.254/latest/meta-data/'],
    'loopback' => ['http://127.0.0.1/a.png'],
    'private 10.x' => ['http://10.0.0.5/a.png'],
    'private 192.168.x' => ['https://192.168.1.10/a.png'],
    'private 172.16.x' => ['http://172.16.0.1/a.png'],
    'unspecified' => ['http://0.0.0.0/a.png'],
    'localhost name' => ['http://localhost/a.png'],
]);

test('a host that resolves to a private address is refused', function () {
    resolvesTo('sneaky.example.com', []);

    expect(proxied('https://sneaky.example.com/a.png')->getContent())->toBe(placeholderBytes());

    Http::assertNothingSent();
});

test('other schemes are not fetched', function (string $url) {
    expect(proxied($url)->getContent())->toBe(placeholderBytes());

    Http::assertNothingSent();
})->with(['ftp://cdn.example.com/a.png', 'file:///etc/passwd', 'gopher://cdn.example.com/']);

test('a public image is fetched once and served with long cache headers', function () {
    resolvesTo('cdn.example.com', ['93.184.216.34']);
    Http::fake(['cdn.example.com/*' => Http::response('REAL-IMAGE-BYTES', 200, ['Content-Type' => 'image/png'])]);

    $first = proxied('https://cdn.example.com/a.png');
    $second = proxied('https://cdn.example.com/a.png');

    expect($first->getContent())->toBe('REAL-IMAGE-BYTES')
        ->and($second->getContent())->toBe('REAL-IMAGE-BYTES')
        ->and($first->headers->get('Content-Type'))->toBe('image/png')
        ->and($first->headers->get('Cache-Control'))->toContain('public')->toContain('max-age=604800')
        ->and($first->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    Http::assertSentCount(1);
});

test('the fetch uses a browser user agent and an image accept header', function () {
    resolvesTo('cdn.example.com', ['93.184.216.34']);
    Http::fake(['cdn.example.com/*' => Http::response('x', 200, ['Content-Type' => 'image/gif'])]);

    proxied('https://cdn.example.com/a.gif');

    Http::assertSent(fn (Request $request) => str_contains($request->header('User-Agent')[0], 'Chrome/128')
        && $request->header('Accept') === ['image/*,*/*;q=0.8']);
});

test('a response that is not an image, too large or not successful gives the placeholder', function (callable $response) {
    resolvesTo('cdn.example.com', ['93.184.216.34']);
    Http::fake(['cdn.example.com/*' => $response()]);

    expect(proxied('https://cdn.example.com/a.png')->getContent())->toBe(placeholderBytes());
})->with([
    'html' => [fn () => Http::response('<html>', 200, ['Content-Type' => 'text/html'])],
    'no content type' => [fn () => Http::response('abc', 200)],
    'server error' => [fn () => Http::response('x', 500, ['Content-Type' => 'image/png'])],
    'too large' => [fn () => Http::response(str_repeat('a', 8 * 1024 * 1024 + 1), 200, ['Content-Type' => 'image/png'])],
]);

test('a failed fetch is cached briefly so a broken image does not hammer the host', function () {
    resolvesTo('cdn.example.com', ['93.184.216.34']);
    Http::fake(['cdn.example.com/*' => Http::response('x', 404, ['Content-Type' => 'image/png'])]);

    proxied('https://cdn.example.com/a.png');
    proxied('https://cdn.example.com/a.png');

    Http::assertSentCount(1);
});

test('the GHL token is only sent to the GHL host itself', function () {
    configureGhl(['base_url' => 'https://ghl.test', 'api_key' => 'test-secret-key']);
    resolvesTo('ghl.test', ['93.184.216.34']);
    Http::fake(['ghl.test/*' => Http::response('img', 200, ['Content-Type' => 'image/png'])]);

    proxied('https://ghl.test/media/a.png');

    Http::assertSent(fn (Request $request) => $request->header('Authorization') === ['Bearer test-secret-key']);
});

test('the GHL token is never sent to any other host', function () {
    configureGhl(['base_url' => 'https://ghl.test', 'api_key' => 'test-secret-key']);
    resolvesTo('cdn.example.com', ['93.184.216.34']);
    Http::fake(['cdn.example.com/*' => Http::response('img', 200, ['Content-Type' => 'image/png'])]);

    proxied('https://cdn.example.com/a.png');

    Http::assertSent(fn (Request $request) => ! $request->hasHeader('Authorization'));
});

test('the public host resolver accepts public addresses only', function (string $host, bool $public) {
    expect((new PublicHostResolver)->resolve($host) !== [])->toBe($public);
})->with([
    'public ip' => ['93.184.216.34', true],
    'loopback' => ['127.0.0.1', false],
    'private' => ['10.1.2.3', false],
    'metadata' => ['169.254.169.254', false],
    'reserved' => ['240.0.0.1', false],
    'ipv6 loopback' => ['::1', false],
]);

test('the proxy needs a login and the inbox permission', function () {
    auth()->logout();

    $this->get(route('inbox.image-proxy', ['url' => 'https://cdn.example.com/a.png', 'sig' => 'x']))->assertRedirect(route('login.index'));
});

test('a redirect is followed when its target is public too, and refused when it leads to an internal host', function () {
    test()->mock(PublicHostResolver::class, function ($mock) {
        $mock->shouldReceive('resolve')->with('cdn.example.com')->andReturn(['93.184.216.34']);
        $mock->shouldReceive('resolve')->with('files.example.com')->andReturn(['93.184.216.35']);
        $mock->shouldReceive('resolve')->with('internal.local')->andReturn([]);
    });

    Http::fake([
        'cdn.example.com/a.png' => Http::response('', 302, ['Location' => 'https://files.example.com/real.png']),
        'files.example.com/real.png' => Http::response(placeholderBytes(), 200, ['Content-Type' => 'image/png']),
        'cdn.example.com/b.png' => Http::response('', 302, ['Location' => 'http://internal.local/secret.png']),
    ]);

    expect(proxied('https://cdn.example.com/a.png')->getContent())->toBe(placeholderBytes());

    // The placeholder is the same image, so the redirect to the internal host is told apart by what was requested.
    proxied('https://cdn.example.com/b.png');

    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'internal.local'));
});

test('a picture a storage serves as application/octet-stream is recognised by its first bytes', function () {
    resolvesTo('cdn.example.com', ['93.184.216.34']);
    Http::fake(['cdn.example.com/*' => Http::response(placeholderBytes(), 200, ['Content-Type' => 'application/octet-stream'])]);

    proxied('https://cdn.example.com/foto')->assertOk()->assertHeader('Content-Type', 'image/png');
});

test('a file attachment is fetched with the GHL token through the server, a pdf opens inline and anything else downloads', function (string $type, string $disposition) {
    resolvesTo('ghl.test', ['93.184.216.34']);
    Http::fake(['ghl.test/*' => Http::response('%PDF-1.4 isi', 200, ['Content-Type' => $type])]);
    $url = 'https://ghl.test/attachments/dokumen.pdf';

    $response = test()->actingAs(test()->agent)->get(route('inbox.attachment', ['url' => $url, 'sig' => EmailImageProxy::sign($url), 'name' => 'Tagihan "Des".pdf']));

    $response->assertOk()->assertHeader('Content-Type', $type);
    expect($response->headers->get('Content-Disposition'))->toStartWith($disposition.'; filename="Tagihan _Des_.pdf"');

    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization'));
})->with([
    'pdf' => ['application/pdf', 'inline'],
    'html is never rendered from our address' => ['text/html', 'attachment'],
    'other file' => ['application/zip', 'attachment'],
]);

test('the attachment route refuses a wrong signature and a file that cannot be fetched', function () {
    $url = 'https://ghl.test/attachments/a.pdf';

    test()->actingAs(test()->agent)->get(route('inbox.attachment', ['url' => $url, 'sig' => 'salah']))->assertNotFound();

    resolvesTo('ghl.test', ['93.184.216.34']);
    Http::fake(['ghl.test/*' => Http::response('', 401)]);
    test()->actingAs(test()->agent)->get(route('inbox.attachment', ['url' => $url, 'sig' => EmailImageProxy::sign($url)]))->assertNotFound();
});

test('a pdf asked with download=1 is a download, not shown inline', function () {
    resolvesTo('ghl.test', ['93.184.216.34']);
    Http::fake(['ghl.test/*' => Http::response('%PDF', 200, ['Content-Type' => 'application/pdf'])]);
    $url = 'https://ghl.test/attachments/a.pdf';

    $response = test()->actingAs(test()->agent)->get(route('inbox.attachment', ['url' => $url, 'sig' => EmailImageProxy::sign($url), 'name' => 'a.pdf', 'download' => 1]));

    expect($response->headers->get('Content-Disposition'))->toStartWith('attachment;');
});

test('a picture downloaded from a link without extension gets the extension of its real type', function (string $declared, string $name, string $expected) {
    resolvesTo('ghl.test', ['93.184.216.34']);
    Http::fake(['ghl.test/*' => Http::response(placeholderBytes(), 200, ['Content-Type' => $declared])]);
    $url = 'https://ghl.test/attachments/3f2a9c';

    $response = test()->actingAs(test()->agent)->get(route('inbox.attachment', ['url' => $url, 'sig' => EmailImageProxy::sign($url), 'name' => $name, 'download' => 1]));

    expect($response->headers->get('Content-Disposition'))->toBe('attachment; filename="'.$expected.'"')
        ->and($response->headers->get('Content-Type'))->toStartWith('image/png');
})->with([
    'png without extension' => ['image/png', '3f2a9c', '3f2a9c.png'],
    'octet-stream sniffed from the bytes' => ['application/octet-stream', '3f2a9c', '3f2a9c.png'],
    'already right' => ['image/png', 'foto.png', 'foto.png'],
]);
