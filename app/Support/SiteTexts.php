<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

final class SiteTexts
{
    /** @return array<string,array{group:string,ru:string,en:string}> */
    public static function catalog(): array
    {
        return File::json(resource_path('js/data/siteTexts.json'), JSON_THROW_ON_ERROR);
    }

    /** @return array<string,array<string,string>> */
    public static function values(mixed $stored): array
    {
        $values = [];
        foreach (self::catalog() as $key => $entry) {
            foreach (['ru', 'en'] as $lang) {
                $values[$key][$lang] = $stored[$key][$lang] ?? $entry[$lang];
            }
        }

        return $values;
    }

    /** @return array<string,array<string,string>> */
    public static function overrides(mixed $input): array
    {
        $changed = [];
        foreach (self::catalog() as $key => $entry) {
            foreach (['ru', 'en'] as $lang) {
                $text = $input[$key][$lang] ?? null;
                if (! is_string($text) || blank($text) || mb_strlen($text) > 500 || self::tokens($text) !== self::tokens($entry[$lang])) {
                    throw ValidationException::withMessages([
                        'data.site_texts' => __('Check the text and placeholders for :label (:language).', ['label' => $entry[app()->getLocale() === 'ru' ? 'ru' : 'en'], 'language' => strtoupper($lang)]),
                    ]);
                }
                if (trim($text) !== $entry[$lang]) {
                    $changed[$key][$lang] = trim($text);
                }
            }
        }

        return $changed;
    }

    /** @return list<string> */
    private static function tokens(string $text): array
    {
        preg_match_all('/\{\w+\}/', $text, $matches);
        $tokens = $matches[0];
        sort($tokens);

        return $tokens;
    }
}
