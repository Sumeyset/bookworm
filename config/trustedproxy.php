<?php

/*
 * Which proxies may tell Bookworm the visitor's real address (X-Forwarded-For).
 *
 *   TRUSTED_PROXIES=              a plain server, visitors connect directly (default)
 *   TRUSTED_PROXIES=cloudflare    behind Cloudflare's orange-cloud proxy (only Cloudflare's own addresses are trusted)
 *   TRUSTED_PROXIES=10.0.0.1,...  a load balancer with known addresses
 *   TRUSTED_PROXIES=*             a host's load balancer whose address you don't know (only if visitors can't reach the server directly)
 *
 * Getting this wrong behind a proxy makes every visitor look like the proxy: sign-in rate limits then
 * lock out everyone at once, and sign-in alerts show the wrong place.
 */

// Cloudflare's published ranges (https://www.cloudflare.com/ips/) — check them once a year.
$cloudflare = [
    '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
    '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
    '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
    '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
    '2a06:98c0::/29', '2c0f:f248::/32',
];

$setting = trim((string) env('TRUSTED_PROXIES', ''));

return [
    'proxies' => match (true) {
        $setting === '' => null,
        $setting === '*' => '*',
        strtolower($setting) === 'cloudflare' => $cloudflare,
        default => array_values(array_filter(array_map('trim', explode(',', $setting)))),
    },
];
