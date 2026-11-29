<?php

return [
    // Behind a host's load balancer or proxy (most hosts): TRUSTED_PROXIES=* (or a comma-separated list of IPs).
    // Leave empty on a plain server so visitors can't fake their address.
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
