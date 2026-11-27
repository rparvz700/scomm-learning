<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * The little formatting L&D may use in a letter: **bold**, *italic*, [text](https://link) and line breaks. Everything else is escaped,
 * and only http(s) links are kept, so a letter can never carry markup or scripts.
 */
class LightText
{
    public static function html(?string $text): HtmlString
    {
        $html = e(trim((string) $text));
        $html = preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', $html) ?? $html;
        $html = preg_replace('/(?<!\*)\*(?!\s)(.+?)(?<!\s)\*(?!\*)/su', '<em>$1</em>', $html) ?? $html;
        $html = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/u', fn ($m) => '<a href="'.$m[2].'" target="_blank" rel="noopener noreferrer" class="text-link underline">'.$m[1].'</a>', $html) ?? $html;

        return new HtmlString(nl2br($html, false));
    }

    /** The plain words without the marks, for card excerpts and the notice. */
    public static function plain(?string $text): string
    {
        $text = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/u', '$1', (string) $text) ?? '';

        return trim(str_replace(['**', '*'], '', $text));
    }
}
