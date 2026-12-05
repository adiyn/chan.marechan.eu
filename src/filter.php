<?php
declare(strict_types=1);

if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $string, ?string $encoding = null): string {
        return strtolower($string);
    }
}

if (!function_exists('mb_strlen')) {
    function mb_strlen(string $string, ?string $encoding = null): int {
        return strlen($string);
    }
}

final class ContentFilter
{
    private const BADWORDS_FILE = __DIR__ . '/badwords.txt';
    private const MAX_LENGTH = 2000;
    private const REGEX_CHUNK_SIZE = 60;

    // All TLDs when preceded by an actual dot or bracketed [dot]/[point]
    private const URL_TLDS = 'com|net|org|fr|xyz|ru|me|top|io|tv|biz|info|site|online|gg|co|uk|de|eu|ca|nl|es|it|pl|app|dev|link|live|cc|pw|su';

    // Web-only TLDs safe to match when separated only by spaces (avoids common words like "de", "me", "eu", "es", "ca")
    private const SPACED_URL_TLDS = 'com|net|org|xyz|io|gg|tv|biz|info|site|online|app|dev|link|live|cc|pw|top';

    /** @var array<string, array{
     *   short_exact: string[],
     *   short_dedup: string[],
     *   long_exact: string[],
     *   long_dedup: string[],
     *   patterns: array<string, string[]>
     * }> */
    private static array $compiledLists = [];

    private const CHAR_FOLD_MAP = [
        // Latin accents (upper + lower, works even without ext-intl or mbstring)
        'À' => 'a', 'Á' => 'a', 'Â' => 'a', 'Ã' => 'a', 'Ä' => 'a', 'Å' => 'a', 'Æ' => 'ae',
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'ae',
        'Ç' => 'c', 'ç' => 'c', 'Ć' => 'c', 'ć' => 'c', 'Č' => 'c', 'č' => 'c',
        'È' => 'e', 'É' => 'e', 'Ê' => 'e', 'Ë' => 'e',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'Ì' => 'i', 'Í' => 'i', 'Î' => 'i', 'Ï' => 'i', 'İ' => 'i', 'ı' => 'i',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'Ñ' => 'n', 'ñ' => 'n',
        'Ò' => 'o', 'Ó' => 'o', 'Ô' => 'o', 'Õ' => 'o', 'Ö' => 'o', 'Ø' => 'o', 'Œ' => 'oe',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'œ' => 'oe',
        'Ù' => 'u', 'Ú' => 'u', 'Û' => 'u', 'Ü' => 'u',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
        'Ý' => 'y', 'Ÿ' => 'y', 'ý' => 'y', 'ÿ' => 'y',
        'ß' => 'ss', 'Ł' => 'l', 'ł' => 'l', 'Š' => 's', 'š' => 's', 'Ž' => 'z', 'ž' => 'z',

        // Common Cyrillic & Greek homoglyphs
        'А' => 'a', 'а' => 'a', 'В' => 'b', 'в' => 'b', 'С' => 'c', 'с' => 'c',
        'Е' => 'e', 'е' => 'e', 'Н' => 'h', 'н' => 'h', 'І' => 'i', 'і' => 'i',
        'Ї' => 'i', 'ї' => 'i', 'Ј' => 'j', 'ј' => 'j', 'К' => 'k', 'к' => 'k',
        'М' => 'm', 'м' => 'm', 'О' => 'o', 'о' => 'o', 'Р' => 'p', 'р' => 'p',
        'Ѕ' => 's', 'ѕ' => 's', 'Т' => 't', 'т' => 't', 'У' => 'y', 'у' => 'y',
        'Х' => 'x', 'х' => 'x', 'П' => 'n', 'п' => 'n',
        'Α' => 'a', 'α' => 'a', 'Β' => 'b', 'β' => 'b', 'Ε' => 'e', 'ε' => 'e',
        'Ι' => 'i', 'ι' => 'i', 'Κ' => 'k', 'κ' => 'k', 'Ν' => 'v', 'ν' => 'v',
        'Ο' => 'o', 'ο' => 'o', 'Ρ' => 'p', 'ρ' => 'p', 'Τ' => 't', 'τ' => 't',
        'Υ' => 'u', 'υ' => 'u', 'Χ' => 'x', 'χ' => 'x',
    ];

    private const LEET_MAP = [
        '0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a',
        '5' => 's', '6' => 'g', '7' => 't', '8' => 'b', '9' => 'g',
        '@' => 'a', '$' => 's', '!' => 'i', '|' => 'i',
        '<' => 'c', '(' => 'c', '+' => 't', '€' => 'e',
    ];

    /**
     * Strips invisible characters (zero-width, Unicode formatting, and control chars).
     */
    private static function stripInvisible(string $text): string
    {
        $text = preg_replace('/\p{Cf}+/u', '', $text) ?? $text;
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/', '', $text) ?? $text;

        return $text;
    }

    /**
     * Decomposes combining marks (Zalgo/accents) and folds homoglyphs to lowercase ASCII.
     */
    private static function foldChars(string $text): string
    {
        $text = self::stripInvisible($text);

        if (class_exists(\Normalizer::class)) {
            $decomposed = \Normalizer::normalize($text, \Normalizer::FORM_KD);
            if ($decomposed !== false) {
                $text = preg_replace('/\p{Mn}+/u', '', $decomposed) ?? $decomposed;
            }
        }

        $text = strtr($text, self::CHAR_FOLD_MAP);

        return mb_strtolower($text, 'UTF-8');
    }

    /**
     * Normalization tailored for detecting obfuscated URLs and domains.
     */
    private static function normalizeForUrls(string $text): string
    {
        $text = self::foldChars($text);

        // Defanged or spaced protocols: hxxp://, hxxps://, h t t p : / /
        $text = preg_replace('/\bh\s*[tx]{2}\s*p\s*(s)?\s*:\s*\/\s*\//iu', 'http$1://', $text) ?? $text;
        $text = preg_replace('/\bw\s*w\s*w\s*\./iu', 'www.', $text) ?? $text;

        // Bracketed or parenthesized tokens: [dot], (point), [slash], (at)
        $text = preg_replace('/\s*[\(\[\{]\s*(?:dot|point|\.)\s*[\)\]\}]\s*/iu', '.', $text) ?? $text;
        $text = preg_replace('/\s*[\(\[\{]\s*(?:slash|\/)\s*[\)\]\}]\s*/iu', '/', $text) ?? $text;
        $text = preg_replace('/\s*[\(\[\{]\s*(?:at|arobase)\s*[\)\]\}]\s*/iu', '@', $text) ?? $text;
        $text = str_replace(' arobase ', '@', $text);

        // Spaces around literal dots/slashes: "mysite . fr" -> "mysite.fr"
        $text = preg_replace('/([a-z0-9_-])\s*\.\s*([a-z0-9_-])/iu', '$1.$2', $text) ?? $text;
        $text = preg_replace('/\s*\/\s*/u', '/', $text) ?? $text;

        // "mysite dot fr" or "mysite point com" (unambiguous TLDs to avoid false positives like "point de vue")
        $text = preg_replace('/([a-z0-9_-]{2,})\s+dot\s+(' . self::URL_TLDS . ')\b/iu', '$1.$2', $text) ?? $text;
        $text = preg_replace('/([a-z0-9_-]{2,})\s+point\s+(' . self::SPACED_URL_TLDS . ')\b/iu', '$1.$2', $text) ?? $text;

        // Spaced TLD without dot: "mysite com" -> "mysite.com"
        $text = preg_replace('/([a-z0-9_-]{2,})\s+(' . self::SPACED_URL_TLDS . ')\b/iu', '$1.$2', $text) ?? $text;

        return $text;
    }

    /**
     * Normalization for slurs: returns both space-preserved and compact forms.
     * @return array{spaced_exact: string, spaced_dedup: string, compact_exact: string, compact_dedup: string}
     */
    private static function normalizeForSlurs(string $text): array
    {
        $text = self::foldChars($text);
        $text = strtr($text, self::LEET_MAP);

        // Space-preserved form (used to match short words on \b word boundaries)
        $spaced = trim(preg_replace('/[^a-z]+/', ' ', $text) ?? '');
        // Rejoin runs of 3+ isolated letters: "f d p" -> "fdp", "c o n" -> "con"
        $spaced = preg_replace_callback(
            '/\b(?:[a-z]\s+){2,}[a-z]\b/',
            static fn (array $m): string => preg_replace('/\s+/', '', $m[0]) ?? $m[0],
            $spaced
        ) ?? $spaced;

        $spacedExact = preg_replace('/([a-z])\1{2,}/', '$1$1', $spaced) ?? $spaced;
        $spacedDedup = preg_replace('/([a-z])\1+/', '$1', $spaced) ?? $spaced;

        // Fully compact form (catches concatenated bypasses for words >= 5 chars)
        $compact = str_replace(' ', '', $spaced);
        $compactExact = preg_replace('/([a-z])\1{2,}/', '$1$1', $compact) ?? $compact;
        $compactDedup = preg_replace('/([a-z])\1+/', '$1', $compact) ?? $compact;

        return [
            'spaced_exact'  => $spacedExact,
            'spaced_dedup'  => $spacedDedup,
            'compact_exact' => $compactExact,
            'compact_dedup' => $compactDedup,
        ];
    }

    /**
     * Detects URLs, domains, and raw IPv4 addresses.
     */
    public static function hasLinks(string $text): bool
    {
        $n = self::normalizeForUrls($text);

        $patterns = [
            '/(?:https?:\/\/|ftp:\/\/|mailto:|www\.)[^\s]+/iu',
            '/[a-z0-9-]+(?:\.[a-z0-9-]+)*\.(?:' . self::URL_TLDS . ')(?:\b|\/)/iu',
            '/\b(?:25[0-5]|2[0-4]\d|1?\d?\d)(?:\.(?:25[0-5]|2[0-4]\d|1?\d?\d)){3}\b/',
        ];

        foreach ($patterns as $p) {
            if (preg_match($p, $n) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Loads the raw wordlist from disk (kept for backward compatibility).
     * @return string[]
     */
    public static function loadWordlist(string $path = self::BADWORDS_FILE): array
    {
        if (!is_file($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', $lines),
            static fn (string $line): bool => $line !== '' && !str_starts_with($line, '#')
        ));
    }

    /**
     * Compiles and caches chunked regex patterns to avoid PCRE limits.
     * Prefixing a word with "*" in badwords.txt forces substring matching even for short words.
     */
    private static function getCompiledWordlist(string $path): array
    {
        if (isset(self::$compiledLists[$path])) {
            return self::$compiledLists[$path];
        }

        $shortExact = [];
        $shortDedup = [];
        $longExact = [];
        $longDedup = [];

        foreach (self::loadWordlist($path) as $raw) {
            $forceSubstring = str_starts_with($raw, '*');
            $word = $forceSubstring ? substr($raw, 1) : $raw;

            $folded = strtr(self::foldChars($word), self::LEET_MAP);
            $clean = preg_replace('/[^a-z]+/', '', $folded) ?? '';
            if ($clean === '') {
                continue;
            }

            $exact = preg_replace('/([a-z])\1{2,}/', '$1$1', $clean) ?? $clean;
            $dedup = preg_replace('/([a-z])\1+/', '$1', $clean) ?? $clean;
            $hasDouble = ($exact !== $dedup);

            if (!$forceSubstring && strlen($exact) <= 4) {
                if ($hasDouble) {
                    $shortExact[$exact] = true;
                } else {
                    $shortDedup[$dedup] = true;
                }
            } else {
                if (strlen($dedup) >= 4) {
                    $longDedup[$dedup] = true;
                } else {
                    $longExact[$exact] = true;
                }
            }
        }

        $buckets = [
            'short_exact' => array_keys($shortExact),
            'short_dedup' => array_keys($shortDedup),
            'long_exact'  => array_keys($longExact),
            'long_dedup'  => array_keys($longDedup),
        ];

        $patterns = [];
        foreach ($buckets as $key => $words) {
            $isBounded = str_starts_with($key, 'short_');
            $patterns[$key] = [];

            foreach (array_chunk($words, self::REGEX_CHUNK_SIZE) as $chunk) {
                $escaped = array_map(static fn (string $w): string => preg_quote($w, '/'), $chunk);
                $body = implode('|', $escaped);
                $patterns[$key][] = $isBounded ? '/\b(?:' . $body . ')\b/' : '/(?:' . $body . ')/';
            }
        }

        return self::$compiledLists[$path] = [
            ...$buckets,
            'patterns' => $patterns,
        ];
    }

    /**
     * Runs a batch of regexes with a safe fallback if PCRE fails.
     */
    private static function matchBucket(array $patterns, array $words, string $haystack, bool $bounded): bool
    {
        if ($haystack === '' || $patterns === []) {
            return false;
        }

        foreach ($patterns as $pattern) {
            $result = preg_match($pattern, $haystack);
            if ($result === 1) {
                return true;
            }
            if ($result === false) {
                // Fallback if PCRE hits its limits: never fail open silently
                if ($bounded) {
                    $tokens = array_flip(explode(' ', $haystack));
                    foreach ($words as $w) {
                        if (isset($tokens[$w])) {
                            return true;
                        }
                    }
                } else {
                    foreach ($words as $w) {
                        if (str_contains($haystack, $w)) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }

    /**
     * Detects forbidden terms using the compiled blacklist.
     */
    public static function hasSlurs(string $text, string $wordlistPath = self::BADWORDS_FILE): bool
    {
        $compiled = self::getCompiledWordlist($wordlistPath);
        $norm = self::normalizeForSlurs($text);

        return self::matchBucket($compiled['patterns']['short_exact'], $compiled['short_exact'], $norm['spaced_exact'], true)
            || self::matchBucket($compiled['patterns']['short_dedup'], $compiled['short_dedup'], $norm['spaced_dedup'], true)
            || self::matchBucket($compiled['patterns']['long_exact'], $compiled['long_exact'], $norm['compact_exact'], false)
            || self::matchBucket($compiled['patterns']['long_dedup'], $compiled['long_dedup'], $norm['compact_dedup'], false);
    }

    /**
     * Validates a message or nickname: returns null if clean, or a rejection reason.
     */
    public static function check(string $text, int $maxLength = self::MAX_LENGTH): ?string
    {
        if (mb_strlen($text, 'UTF-8') > $maxLength) {
            return 'Message too long.';
        }

        if (self::hasLinks($text) || self::hasSlurs($text)) {
            return 'Forbidden message or nickname content.';
        }

        return null;
    }
}
