<?php

namespace App\Support;

use App\Models\Brand;

/**
 * Colours and custom CSS of a Brand, served as its own stylesheet.
 */
class BrandStyle
{
    /** @var array<string, string> CSS variable => label */
    public const COLOURS = [
        'page' => 'Background',
        'ink' => 'Text',
        'muted' => 'Secondary text',
        'line' => 'Lines',
        'accent' => 'Accent',
        'accent-ink' => 'Text on accent',
    ];

    public static function css(Brand $brand): string
    {
        $variables = '';

        foreach (array_intersect_key($brand->theme ?? [], self::COLOURS) as $name => $value) {
            $variables .= "    --{$name}: {$value};\n";
        }

        if (isset($brand->theme['page'])) {
            $variables .= '    color-scheme: '.(self::isDark($brand->theme['page']) ? 'dark' : 'light').";\n";
        }

        return ($variables === '' ? '' : "[data-brand] {\n{$variables}}\n").$brand->custom_css;
    }

    /** Tells the browser which look its own controls need, such as the date picker. */
    private static function isDark(string $colour): bool
    {
        [$red, $green, $blue] = array_map(hexdec(...), str_split(substr($colour, 1), 2));

        return 0.299 * $red + 0.587 * $green + 0.114 * $blue < 128;
    }

    /** Null when the Brand uses the standard look. */
    public static function url(Brand $brand): ?string
    {
        $css = self::css($brand);

        return $css === '' ? null : '/brand.css?v='.substr(sha1($css), 0, 12);
    }
}
