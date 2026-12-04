<?php
declare(strict_types=1);

function sanitize_tui_css(string $rawCss): ?string
{
    if (strlen($rawCss) > 16384) {
        return null;
    }

    // Normalize line endings and block dangerous constructs
    $css = str_replace(["\r\n", "\r"], "\n", $rawCss);
    $forbidden = [
        '/<\/style/i',
        '/@import/i',
        '/expression\s*\(/i',
        '/javascript\s*:/i',
        '/vbscript\s*:/i',
        '/data\s*:/i',
        '/url\s*\(/i',
    ];
    foreach ($forbidden as $pattern) {
        if (preg_match($pattern, $css)) {
            return null;
        }
    }

    // Extract declarations inside :root { ... } and keep only --tui-* custom properties
    if (!preg_match_all('/:root\s*\{([^}]*)\}/i', $css, $blocks)) {
        return null;
    }

    $cleanVars = [];
    foreach ($blocks[1] as $body) {
        foreach (explode(';', $body) as $decl) {
            $decl = trim($decl);
            if ($decl === '' || !str_contains($decl, ':')) {
                continue;
            }
            [$prop, $val] = array_map('trim', explode(':', $decl, 2));

            // Only allow --tui-<alphanumeric/hyphen> variables
            if (!preg_match('/^--tui-[a-z0-9-]+$/', $prop)) {
                continue;
            }
            // Allow safe CSS values (hex, rgb/hsl/oklch, named colors, numbers/units, font names)
            if ($val === '' || !preg_match('/^[a-zA-Z0-9#(),.%+\-\s"\']+$/', $val)) {
                continue;
            }

            $cleanVars[$prop] = $val;
        }
    }

    if ($cleanVars === []) {
        return null;
    }

    $lines = [':root {'];
    foreach ($cleanVars as $prop => $val) {
        $lines[] = "    {$prop}: {$val};";
    }
    $lines[] = '}';

    return implode("\n", $lines) . "\n";
}
