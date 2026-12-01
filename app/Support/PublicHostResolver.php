<?php

namespace App\Support;

/**
 * Resolves a host to its IPv4 addresses and says whether all of them are
 * public. A host with any private or reserved address, or without an IPv4
 * address at all, is refused (SSRF protection for the image proxy).
 */
class PublicHostResolver
{
    /**
     * @return array<int, string> the public IPv4 addresses, or [] when the host must be refused
     */
    public function resolve(string $host): array
    {
        $host = trim($host, '[]');

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            $ips = [$host];
        } else {
            $ips = gethostbynamel($host) ?: [];
        }

        if ($ips === []) {
            return [];
        }

        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return [];
            }
        }

        return array_values($ips);
    }
}
