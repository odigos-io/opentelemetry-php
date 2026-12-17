<?php

declare(strict_types=1);

/**
 * Runs with the Odigos agent auto-prepended, on PHP without ext-intl.
 *
 * 1. The agent must not define global constants. Libraries feature-detect with defined('INTL_IDNA_VARIANT_UTS46') and
 *    similar, so a constant leaked by the agent's bundled polyfills sends them down a branch that calls functions which
 *    do not exist globally (RUN-1928).
 * 2. A Symfony HttpClient request, which failed with "Call to undefined function
 *    Symfony\Component\HttpClient\idn_to_ascii()" while the agent leaked the IDN polyfill constants, must succeed.
 */

$fail = static function (string $message): never {
    fwrite(STDERR, "FAIL: {$message}\n");
    exit(1);
};

if (extension_loaded('intl')) {
    $fail('ext-intl is loaded; this check needs PHP without it');
}
if (!extension_loaded('opentelemetry') || !class_exists('Odigos\CustomInstrumentation\Registrar', false)) {
    $fail('the agent is not loaded');
}

// Checked before the application's own autoloader runs, so every user constant here came from the agent. Constants in
// the agent's own namespace (Odigos\INTL_IDNA_VARIANT_UTS46, …) are expected.
$leaked = array_values(array_filter(
    array_keys(get_defined_constants(true)['user'] ?? []),
    static fn (string $name): bool => !str_contains($name, '\\'),
));
if ($leaked !== []) {
    $fail('the agent defined global constants: ' . implode(', ', $leaked));
}
echo "OK: the agent defined no global constants\n";

require __DIR__ . '/vendor/autoload.php';

$url = $argv[1] ?? 'http://127.0.0.1:8099/';
$response = Symfony\Component\HttpClient\HttpClient::create()->request('GET', $url);
if ($response->getStatusCode() !== 200 || $response->getContent() !== 'ok') {
    $fail("unexpected response from {$url}: {$response->getStatusCode()}");
}
echo "OK: Symfony HttpClient GET {$url} returned 200\n";
