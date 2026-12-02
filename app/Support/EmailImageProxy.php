<?php

namespace App\Support;

/**
 * Signs and verifies the URL of an email image that is fetched through our own
 * proxy, so a message can never make the browser contact a third party.
 */
class EmailImageProxy
{
    /**
     * Only http(s) (and protocol-relative) URLs are proxied; cid:, data: and
     * relative sources are left as they are.
     */
    public static function proxiedSrc(string $url): string
    {
        $url = trim($url);

        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }

        if (! preg_match('#^https?://#i', $url)) {
            return $url;
        }

        return route('inbox.image-proxy', ['url' => $url, 'sig' => self::sign($url)]);
    }

    /**
     * The link of an attachment that is not a picture: opened through our own server, which adds the GHL token.
     */
    public static function proxiedFile(string $url, string $name, bool $download = false): string
    {
        $url = trim($url);

        if (! preg_match('#^https?://#i', $url)) {
            return $url;
        }

        return route('inbox.attachment', array_filter(['url' => $url, 'sig' => self::sign($url), 'name' => $name, 'download' => $download ? 1 : null]));
    }

    public static function sign(string $url): string
    {
        return hash_hmac('sha256', $url, (string) config('app.key'));
    }

    public static function verify(string $url, ?string $signature): bool
    {
        return $url !== '' && is_string($signature) && hash_equals(self::sign($url), $signature);
    }
}
