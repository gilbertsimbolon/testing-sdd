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
     * Fetches the image, following at most three redirects by hand: every hop is checked (public host, resolved
     * once and pinned) so a redirect can never lead to an internal address. Storage links of GHL often redirect.
     *
     * @return ?array{body: string, type: string}
     */
    private function fetch(string $url): ?array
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

            if (! $response->successful() || strlen($body) > self::MAX_BYTES) {
                return null;
            }

            $type = $this->imageType(strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0])), $body);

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

    private function placeholder(): Response
    {
        return response(base64_decode(self::PLACEHOLDER_PNG), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age='.self::FAILURE_TTL_SECONDS,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
