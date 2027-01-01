<?php
/**
 * Polyfills for hosts still on PHP 7.x (arrow functions avoided in app code; str_* from PHP 8).
 */
declare(strict_types=1);

if (!function_exists('array_key_last')) {
    /**
     * @param array<mixed> $array
     */
    function array_key_last(array $array)
    {
        if ($array === []) {
            return null;
        }
        end($array);
        return key($array);
    }
}

if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        if ($needle === '') {
            return true;
        }
        return strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

if (!function_exists('str_ends_with')) {
    function str_ends_with(string $haystack, string $needle): bool
    {
        if ($needle === '') {
            return true;
        }
        $len = strlen($needle);
        if ($len > strlen($haystack)) {
            return false;
        }
        return substr($haystack, -$len) === $needle;
    }
}

/**
 * json_encode that throws on failure (PHP 7.2 has no JSON_THROW_ON_ERROR).
 *
 * @param mixed $value
 */
function json_encode_compat($value, int $flags = 0): string
{
    $json = json_encode($value, $flags);
    if ($json === false) {
        throw new RuntimeException('json_encode failed: ' . json_last_error_msg());
    }
    return $json;
}