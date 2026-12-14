<?php

namespace App\Services;

use App\Models\HotelSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class HotelPublication
{
    public const array FIELDS = [
        'general' => ['locale_mode', 'contacts'],
        'homepage' => ['highlights', 'hotel_name', 'tagline', 'promo_banner', 'hero_images', 'hero_crops', 'section_headings', 'about_stats', 'about_story'],
        'appearance' => ['seasonal_theme', 'preloader_style', 'preloader_phrases'],
        'texts' => ['site_texts'],
    ];

    /** @param array<string,mixed> $values */
    public static function fingerprint(string $section, array $values): string
    {
        $state = Arr::only($values, self::FIELDS[$section]);
        ksort($state);

        return hash('sha256', json_encode($state, JSON_THROW_ON_ERROR));
    }

    /** @return array<string,mixed> */
    public static function previous(string $section, int $id): array
    {
        $snapshot = DB::table('hotel_setting_versions')->where('section', $section)->where('id', $id)->value('snapshot');
        abort_unless(is_string($snapshot), 404);

        return Arr::only(json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR), self::FIELDS[$section]);
    }

    /** @param array<string,mixed> $values */
    public static function publish(string $section, array $values, string $expected, ?int $restoredFrom = null): string
    {
        return DB::transaction(function () use ($section, $values, $expected, $restoredFrom) {
            $fields = self::FIELDS[$section];
            $previous = HotelSetting::query()->whereIn('key', $fields)->lockForUpdate()->get()->pluck('value', 'key')->all();
            if (self::fingerprint($section, $previous) !== $expected) {
                throw ValidationException::withMessages(['publication' => __('This section has changed. Reload the page before publishing.')]);
            }
            $next = Arr::only($values, $fields);
            if ($restoredFrom === null) {
                $next += $previous;
            }
            $revision = self::fingerprint($section, $next);
            if ($revision === $expected) {
                return $expected;
            }

            DB::table('hotel_setting_versions')->insert([
                'section' => $section,
                'author' => auth()->user()?->name,
                'snapshot' => json_encode($previous, JSON_THROW_ON_ERROR),
                'restored_from' => $restoredFrom,
                'created_at' => now(),
            ]);
            HotelSetting::query()->whereIn('key', array_diff(array_keys($previous), array_keys($next)))->delete();
            foreach ($next as $key => $value) {
                HotelSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }

            return $revision;
        });
    }

    /** @param array<string,mixed> $values */
    public static function previewUrl(string $section, array $values): string
    {
        $id = (string) Str::uuid();
        $expires = now()->addMinutes(15);
        Cache::put('hotel-preview:'.$id, [
            'owner' => auth()->id(),
            'section' => $section,
            'values' => Arr::only($values, self::FIELDS[$section]),
        ], $expires);

        return URL::temporarySignedRoute('home', $expires, ['preview_settings' => $id]);
    }

    /**
     * @param  array<string,mixed>  $published
     * @return array<string,mixed>
     */
    public static function preview(Request $request, array $published): array
    {
        abort_unless($request->user() && $request->hasValidSignature(), 403);
        $draft = Cache::get('hotel-preview:'.$request->query->get('preview_settings'));
        abort_unless($draft && $draft['owner'] === $request->user()->getAuthIdentifier(), 403);

        if ($draft['section'] === 'appearance') {
            $request->attributes->set('preview_preloader', true);
        }

        return $draft['values'] + Arr::except($published, self::FIELDS[$draft['section']]);
    }
}
