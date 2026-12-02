<?php

namespace App\Http\Controllers;

use App\Support\EmailImageProxy;
use App\Support\PublicHostResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class InboxImageProxyController extends Controller
{
    private const PLACEHOLDER_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private const SUCCESS_TTL_SECONDS = 604800;

    private const FAILURE_TTL_SECONDS = 300;

    private const MAX_BYTES = 8 * 1024 * 1024;

    private const MAX_REDIRECTS = 3;

    private const MAX_FILE_BYTES = 25 * 1024 * 1024;

    public function __construct(private PublicHostResolver $resolver) {}

    public function show(Request $request): Response
    {
        $url = (string) $request->query('url', '');

        if (! EmailImageProxy::verify($url, $request->query('sig'))) {
            return $this->placeholder();
        }

        $cacheKey = 'email_image_proxy:'.hash('sha256', $url);
        $cached = Cache::get($cacheKey);

        if (! is_array($cached)) {
            $image = $this->fetch($url);

            Cache::put($cacheKey, $image ?? ['failed' => true], $image === null ? self::FAILURE_TTL_SECONDS : self::SUCCESS_TTL_SECONDS);

            $cached = $image ?? ['failed' => true];
        }

        if (isset($cached['failed'])) {
            return $this->placeholder();
        }

        return response($cached['body'], 200, [
            'Content-Type' => $cached['type'],
            'Cache-Control' => 'public, max-age='.self::SUCCESS_TTL_SECONDS,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    /**
     * An attachment that is not a picture (a PDF, a document). The link GHL gives often needs the GHL token, so
     * the browser cannot open it directly ("Authentication required"): it is fetched here with the token, only for
     * the GHL host, and handed over. A PDF opens in the browser; everything else is a download, never rendered by
     * us (no HTML or SVG served from our own address).
     */
    public function file(Request $request): Response
    {
        $url = (string) $request->query('url', '');

        if (! EmailImageProxy::verify($url, $request->query('sig'))) {
            abort(404);
        }

        $file = $this->fetch($url, imagesOnly: false);

        if ($file === null) {
            abort(404, 'Lampiran tidak dapat diambil dari GoHighLevel.');
        }

        // GHL links often have no file extension, and a download without one is not recognised as a picture.
        $sniffed = $this->imageType($file['type'], $file['body']);
        $file['type'] = in_array($file['type'], ['application/octet-stream', 'binary/octet-stream'], true) && $sniffed !== null ? $sniffed : $file['type'];

        $name = preg_replace('/[^\w.\- ]+/u', '_', (string) $request->query('name', 'lampiran')) ?: 'lampiran';
        $name = $this->withExtension($name, $file['type']);
        $inline = $file['type'] === 'application/pdf' && ! $request->boolean('download');

        return response($file['body'], 200, [
            'Content-Type' => $file['type'],
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.str_replace('"', '', $name).'"',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    /**
     * Fetches the image, following at most three redirects by hand: every hop is checked (public host, resolved
     * once and pinned) so a redirect can never lead to an internal address. Storage links of GHL often redirect.
     *
     * @return ?array{body: string, type: string}
     */
    private function fetch(string $url, bool $imagesOnly = true): ?array
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $parts = parse_url($url);
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            $host = (string) ($parts['host'] ?? '');

            if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
                return null;
            }

            $ips = $this->resolver->resolve($host);

            if ($ips === []) {
                Log::info('Email image refused: host is not public', ['host' => $host]);

                return null;
            }

            $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
            $headers = [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
                'Accept' => 'image/*,*/*;q=0.8',
            ];

            // The GHL token only ever goes to the GHL host itself.
            if (strcasecmp($host, (string) parse_url((string) config('ghl.base_url'), PHP_URL_HOST)) === 0 && filled(config('ghl.api_key'))) {
                $headers['Authorization'] = 'Bearer '.config('ghl.api_key');
            }

            try {
                $response = Http::withHeaders($headers)
                    ->timeout(10)
                    ->withOptions(['curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ips[0]}"]], 'allow_redirects' => false])
                    ->get($url);
            } catch (Throwable $e) {
                Log::info('Email image could not be fetched', ['host' => $host, 'message' => $e->getMessage()]);

                return null;
            }

            if ($response->redirect()) {
                $location = trim((string) $response->header('Location'));
                $url = $this->absoluteLocation($url, $location);

                if ($url === null) {
                    return null;
                }

                continue;
            }

            $body = $response->body();

            if (! $response->successful() || strlen($body) > ($imagesOnly ? self::MAX_BYTES : self::MAX_FILE_BYTES)) {
                return null;
            }

            $declared = strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0]));
            $type = $imagesOnly ? $this->imageType($declared, $body) : ($declared !== '' ? $declared : 'application/octet-stream');

            return $type === null ? null : ['body' => $body, 'type' => $type];
        }

        return null;
    }

    /**
     * The declared type when it is an image; otherwise the type read from the first bytes (some storages answer
     * `application/octet-stream` for a picture).
     */
    private function imageType(string $declared, string $body): ?string
    {
        if (str_starts_with($declared, 'image/') && $declared !== 'image/svg+xml') {
            return $declared;
        }

        return match (true) {
            str_starts_with($body, "\x89PNG") => 'image/png',
            str_starts_with($body, "\xFF\xD8\xFF") => 'image/jpeg',
            str_starts_with($body, 'GIF8') => 'image/gif',
            str_starts_with($body, 'RIFF') && substr($body, 8, 4) === 'WEBP' => 'image/webp',
            default => null,
        };
    }

    private function absoluteLocation(string $current, string $location): ?string
    {
        if ($location === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $location) === 1) {
            return $location;
        }

        $parts = parse_url($current);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $origin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($location, '//')) {
            return $parts['scheme'].':'.$location;
        }

        return str_starts_with($location, '/') ? $origin.$location : $origin.'/'.ltrim($location, '/');
    }

    /**
     * The file name with the extension of its type when it has none (or a different one for a picture).
     */
    private function withExtension(string $name, string $type): string
    {
        $extensions = [
            'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp', 'image/bmp' => 'bmp',
            'image/avif' => 'avif', 'application/pdf' => 'pdf', 'application/zip' => 'zip', 'text/plain' => 'txt', 'text/csv' => 'csv',
        ];
        $extension = $extensions[$type] ?? null;
        $current = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if ($extension === null) {
            return $name;
        }

        $same = $current === $extension || ($extension === 'jpg' && $current === 'jpeg');

        return $same || ($current !== '' && ! str_starts_with($type, 'image/')) ? $name : $name.'.'.$extension;
    }

    private function placeholder(): Response
    {
        return response(base64_decode(self::PLACEHOLDER_PNG), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age='.self::FAILURE_TTL_SECONDS,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
