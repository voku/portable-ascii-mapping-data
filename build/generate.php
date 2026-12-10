<?php

declare(strict_types=1);

/**
 * Rewrites data/x*.php as minified plain array literals.
 *
 * Plain literals are stored by OPcache as immutable arrays, so loading a bank
 * costs no CPU on any PHP version (explode()/array_map()/closures are executed
 * again on every request). Keys, values and order are kept exactly; the script
 * verifies that every rewritten file loads to the same array as before.
 *
 * Usage:
 *   php build/generate.php          rewrite data/x*.php
 *   php build/generate.php --check  exit 1 if a file is not in generated form
 */

$check = \in_array('--check', $argv, true);
$outdated = [];

foreach (\glob(\dirname(__DIR__) . '/data/x*.php') as $file) {
    $data = include $file;
    $php = "<?php\nreturn " . export_array($data) . ";\n";

    if (\file_get_contents($file) === $php) {
        continue;
    }

    $outdated[] = \basename($file);
    if ($check) {
        continue;
    }

    if (!write_verified($file, $php, $data)) {
        \fwrite(\STDERR, \basename($file) . " was not rewritten: the generated file does not round-trip.\n");
        exit(1);
    }
}

if ($check) {
    echo $outdated === [] ? "All banks are in generated form.\n" : \count($outdated) . " bank(s) are not in generated form, run: php build/generate.php\n";
    exit($outdated === [] ? 0 : 1);
}

echo 'Rewrote ' . \count($outdated) . " bank(s).\n";

/**
 * Writes to a temporary file next to $file, checks that it loads to $expected,
 * and only then replaces $file, so a failed or short write never destroys it.
 *
 * @param array<array-key, mixed> $expected
 */
function write_verified(string $file, string $php, array $expected): bool
{
    $tmp = $file . '.tmp';
    if (\file_put_contents($tmp, $php) !== \strlen($php) || (include $tmp) !== $expected || !\rename($tmp, $file)) {
        @\unlink($tmp);

        return false;
    }

    return true;
}

/**
 * @param array<array-key, mixed> $data
 */
function export_array(array $data): string
{
    $isList = $data === [] || \array_keys($data) === \range(0, \count($data) - 1);
    $parts = [];
    foreach ($data as $key => $value) {
        $parts[] = ($isList ? '' : \var_export($key, true) . '=>') . export_string((string) $value);
    }

    return '[' . \implode(',', $parts) . ']';
}

function export_string(string $value): string
{
    if (\preg_match('/[^\x20-\x7E\x80-\xFF]/', $value) === 0 && \preg_match('//u', $value) === 1) {
        return "'" . \str_replace(['\\', "'"], ['\\\\', "\\'"], $value) . "'";
    }

    // control chars or invalid UTF-8: escaped double-quoted string
    $out = '';
    foreach (\str_split($value) as $char) {
        $ord = \ord($char);
        $out .= ($ord < 0x20 || $ord >= 0x7F || $char === '"' || $char === '\\' || $char === '$') ? \sprintf('\\x%02X', $ord) : $char;
    }

    return '"' . $out . '"';
}
