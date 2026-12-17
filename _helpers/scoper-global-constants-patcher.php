<?php declare(strict_types=1);

/**
 * PHP-Scoper patcher: keep the constants that bundled packages define() out of the global namespace.
 *
 * PHP-Scoper moves functions and classes under Odigos\, but leaves `define('NAME', ...)` global. The agent's vendor
 * files then define global constants in the customer's process, and application libraries that feature-detect with
 * `defined('NAME')` take the wrong branch:
 *  - symfony/polyfill-intl-idn defines INTL_IDNA_VARIANT_UTS46 but only Odigos\idn_to_ascii(), so Symfony HttpClient on
 *    PHP without ext-intl sees the constant and calls a global idn_to_ascii() that does not exist (RUN-1928). The other
 *    polyfills (mbstring, grapheme, uuid, php80, php84) leak their constants the same way.
 *  - ezyang/htmlpurifier defines HTMLPURIFIER_PREFIX as the agent's own copy, which an application's HTMLPurifier then
 *    reads its config schema from.
 *
 * For each package, this collects every constant name the package itself defines with a literal name (test directories
 * excluded), then rewrites that package's files so the define(), defined() and every reference use Odigos\NAME instead.
 * Names are collected per package, not globally: polyfill-php84 must keep reading the real global MB_CASE_TITLE that
 * ext-mbstring defines, even though polyfill-mbstring defines its own.
 *
 * Constants from extensions PHP always has (Core, standard, pcre, SPL, …) are left alone: a package that guards one with
 * `defined('PHP_EOL') || define(...)` never defines it, so its references must keep reading the real constant.
 */

$alwaysBuiltIn = [];
foreach (get_defined_constants(true) as $extension => $constants) {
    if (in_array($extension, ['Core', 'standard', 'pcre', 'date', 'hash', 'json', 'random', 'Reflection', 'SPL'], true)) {
        $alwaysBuiltIn += $constants;
    }
}

/**
 * If $tokens[$i] is the function name of a define('NAME', ...) or defined('NAME') call with a literal identifier, returns
 * the function, the constant name and the index of the string literal token.
 *
 * @param list<PhpToken> $tokens
 * @return array{function: 'define'|'defined', name: string, index: int}|null
 */
$definedConstantCall = static function (array $tokens, int $i) use (&$significantIndex, &$significantToken): ?array {
    $token = $tokens[$i];
    if (!$token->is([T_STRING, T_NAME_FULLY_QUALIFIED])) {
        return null;
    }
    $function = strtolower(ltrim($token->text, '\\'));
    if ($function !== 'define' && $function !== 'defined') {
        return null;
    }
    $prev = $significantToken($tokens, $i, -1);
    if ($prev !== null && $prev->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_CONST])) {
        return null;
    }
    $open = $significantIndex($tokens, $i, 1);
    if ($open === null || $tokens[$open]->text !== '(') {
        return null;
    }
    $arg = $significantIndex($tokens, $open, 1);
    if ($arg === null || !$tokens[$arg]->is(T_CONSTANT_ENCAPSED_STRING)) {
        return null;
    }
    $name = substr($tokens[$arg]->text, 1, -1);
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
        return null;
    }
    return ['function' => $function, 'name' => $name, 'index' => $arg];
};

/**
 * Whether the name token at $i reads a constant, as opposed to declaring a class constant, calling a function, naming a
 * class, method or property, or being a `use` import.
 *
 * @param list<PhpToken> $tokens
 */
$isConstantFetch = static function (array $tokens, int $i) use (&$significantToken): bool {
    $prev = $significantToken($tokens, $i, -1);
    if ($prev !== null && $prev->is([
        T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_CONST, T_FUNCTION, T_CLASS, T_INTERFACE,
        T_TRAIT, T_ENUM, T_NEW, T_INSTANCEOF, T_EXTENDS, T_IMPLEMENTS, T_GOTO, T_NAMESPACE, T_USE, T_AS, T_INSTEADOF,
        T_CASE, T_ATTRIBUTE,
    ])) {
        // `case NAME:` in a switch is a constant read; `case NAME;` / `case NAME =` in an enum is a declaration.
        if (!($prev->is(T_CASE) && !in_array($significantToken($tokens, $i, 1)?->text, [';', '='], true))) {
            return false;
        }
    }
    $next = $significantToken($tokens, $i, 1);
    if ($next !== null && ($next->text === '(' || $next->text === '=' || $next->is([T_DOUBLE_COLON, T_VARIABLE, T_ELLIPSIS]))) {
        return false;
    }
    return true;
};

/** @param list<PhpToken> $tokens */
$significantIndex = static function (array $tokens, int $i, int $step): ?int {
    for ($j = $i + $step; isset($tokens[$j]); $j += $step) {
        if (!$tokens[$j]->isIgnorable()) {
            return $j;
        }
    }
    return null;
};

/** @param list<PhpToken> $tokens */
$significantToken = static function (array $tokens, int $i, int $step) use (&$significantIndex): ?PhpToken {
    $j = $significantIndex($tokens, $i, $step);
    return $j === null ? null : $tokens[$j];
};

return static function (string $filePath, string $prefix, string $content) use ($definedConstantCall, $isConstantFetch, $alwaysBuiltIn): string {
    static $namesByPackage = [];

    $normalized = str_replace('\\', '/', $filePath);
    if (!preg_match('#^(.*?(?:^|/)vendor/[^/]+/[^/]+)/#', $normalized, $m)) {
        return $content;
    }
    $packageDir = $m[1];

    if (!isset($namesByPackage[$packageDir])) {
        $names = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($packageDir, FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $relPath = substr(str_replace('\\', '/', $file->getPathname()), strlen($packageDir) + 1);
            if ($file->getExtension() !== 'php' || preg_match('#(^|/)(tests?|Tests?)/#', $relPath)) {
                continue;
            }
            $source = file_get_contents($file->getPathname());
            if ($source === false) {
                throw new RuntimeException("Cannot read {$file->getPathname()} while collecting defined constants.");
            }
            if (stripos($source, 'define') === false) {
                continue;
            }
            $tokens = PhpToken::tokenize($source);
            foreach ($tokens as $i => $token) {
                $call = $definedConstantCall($tokens, $i);
                if ($call !== null && $call['function'] === 'define' && !array_key_exists($call['name'], $alwaysBuiltIn)) {
                    $names[$call['name']] = true;
                }
            }
        }
        $namesByPackage[$packageDir] = $names;
    }

    $names = $namesByPackage[$packageDir];
    if ($names === [] || !str_ends_with($normalized, '.php')) {
        return $content;
    }

    $tokens = PhpToken::tokenize($content);
    $changed = false;
    foreach ($tokens as $i => $token) {
        // define('NAME', ...) / defined('NAME') → 'Odigos\NAME'
        $call = $definedConstantCall($tokens, $i);
        if ($call !== null && isset($names[$call['name']])) {
            $tokens[$call['index']]->text = "'" . $prefix . '\\\\' . $call['name'] . "'";
            $changed = true;
            continue;
        }

        // \NAME → \Odigos\NAME
        if ($token->id === T_NAME_FULLY_QUALIFIED && isset($names[substr($token->text, 1)]) && $isConstantFetch($tokens, $i)) {
            $token->text = '\\' . $prefix . $token->text;
            $changed = true;
            continue;
        }

        // NAME (unqualified; falls back to the global constant) → \Odigos\NAME
        if ($token->id === T_STRING && isset($names[$token->text]) && $isConstantFetch($tokens, $i)) {
            $token->text = '\\' . $prefix . '\\' . $token->text;
            $changed = true;
        }
    }

    return $changed ? implode('', array_map(static fn (PhpToken $t): string => $t->text, $tokens)) : $content;
};
