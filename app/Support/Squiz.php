<?php

namespace App\Support;

/** The door to SQuiz (the separate quiz portal). Off until an admin switches it on and gives a web address; phase B (learner data) builds on this later. */
class Squiz
{
    public static function enabled(): bool
    {
        return (bool) get_option('lms_settings.squiz_enabled') && self::url() !== null;
    }

    /** The configured address, only when it is a plain http(s) link. */
    public static function url(): ?string
    {
        $url = trim((string) get_option('lms_settings.squiz_url'));

        return filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $url) ? $url : null;
    }

    public static function label(): string
    {
        return self::text('label') ?: __('ui.squiz.name');
    }

    public static function description(): string
    {
        return self::text('text') ?: __('ui.squiz.promise');
    }

    /** The admin's own wording in the reader's language, falling back to English. */
    private static function text(string $field): string
    {
        $bn = app()->getLocale() === 'bn' ? trim((string) get_option('lms_settings.squiz_'.$field.'_bn')) : '';

        return $bn !== '' ? $bn : trim((string) get_option('lms_settings.squiz_'.$field));
    }
}
