<?php

declare(strict_types=1);

/**
 * Runs with the Odigos agent auto-prepended, on PHP without ext-intl.
 *
 * 1. The agent must not define global constants. Libraries feature-detect with defined('INTL_IDNA_VARIANT_UTS46') and
 *    similar, so a constant leaked by the agent's bundled polyfills sends them down a branch that calls functions which
 *    do not exist globally (RUN-1928).
 * 2. The agent must not declare global classes, interfaces, traits or class aliases either. An application that ships its
 *    own copy of a bundled library (openai-php/client's global OpenAI class, HTMLPurifier, the Symfony polyfill stubs, …)
 *    would otherwise fatal with "Cannot redeclare class" when its autoloader reaches it (RUN-1933). Only the agent's own
 *    Odigos\, the shared OpenTelemetry\, Psr\ and Composer\ namespaces are allowed.
 * 3. A Symfony HttpClient request, which failed with "Call to undefined function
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

$leakedClasses = [];
foreach ([...get_declared_classes(), ...get_declared_interfaces(), ...get_declared_traits()] as $name) {
    $reflection = new ReflectionClass($name);
    if ($reflection->isInternal() || preg_match('/^(Odigos|OpenTelemetry|Psr|Composer)\\\\/i', $name) || str_starts_with($name, 'ComposerAutoloaderInit')) {
        continue;
    }
    // A class_alias() keeps the target's name in the reflection, so it shows up with a different declared name.
    $leakedClasses[] = $reflection->getName() === $name ? $name : "{$name} (alias of {$reflection->getName()})";
}
if ($leakedClasses !== []) {
    $fail('the agent declared global classes: ' . implode(', ', $leakedClasses));
}
echo "OK: the agent declared no global classes or class aliases\n";

require __DIR__ . '/vendor/autoload.php';

// The application's own copy of openai-php/client declares a global OpenAI class. It needs PHP 8.2+, so it is only
// installed there.
if (is_dir(__DIR__ . '/vendor/openai-php/client')) {
    $client = OpenAI::client('sk-test');
    if (!$client instanceof OpenAI\Client) {
        $fail('OpenAI::client() returned ' . get_debug_type($client));
    }
    echo 'OK: ' . get_class($client) . "\n";
}

$url = $argv[1] ?? 'http://127.0.0.1:8099/';
$response = Symfony\Component\HttpClient\HttpClient::create()->request('GET', $url);
if ($response->getStatusCode() !== 200 || $response->getContent() !== 'ok') {
    $fail("unexpected response from {$url}: {$response->getStatusCode()}");
}
echo "OK: Symfony HttpClient GET {$url} returned 200\n";
