<?php

return [
    // Set TRUSTED_PROXIES=* only when the app can be reached through the proxy alone, as in compose.prod.yaml.
    'proxies' => env('TRUSTED_PROXIES'),
];
