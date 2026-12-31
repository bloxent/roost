<?php

namespace Paymenter\Extensions\Others\Roost;

use App\Models\Setting;
use App\Providers\SettingsProvider;
use Illuminate\Support\Facades\Storage;

/** The design the shop wears: the values of settings.json, kept beside Paymenter's own settings, so that a page asks no database for them. */
final class Design
{
    private const string KEY = 'roost_design';

    /** What is kept: {from, version, scheme, settings, files}. Nothing in it is trusted: every value is checked again when it is written into a page. */
    public static function kept(): array
    {
        $kept = json_decode((string) config('settings.'.self::KEY), true);

        return is_array($kept) ? $kept : [];
    }

    /** @param array<string, mixed> $design */
    public static function keep(array $design): void
    {
        Setting::withoutAuditing(fn () => Setting::updateOrCreate(['key' => self::KEY, 'settingable_type' => null, 'settingable_id' => null], ['value' => json_encode($design, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'type' => 'string', 'encrypted' => false]));
        SettingsProvider::flushCache();
    }

    public static function forget(): void
    {
        Setting::withoutAuditing(fn () => Setting::where('key', self::KEY)->whereNull('settingable_type')->delete());
        SettingsProvider::flushCache();
    }

    /** @return array<string, array<string, mixed>> */
    public static function declared(): array
    {
        static $declared = null;

        return $declared ??= Ui::data('settings');
    }

    /** @return array<string, mixed> every setting with the value that counts */
    public static function values(): array
    {
        return once(function (): array {
            $kept = self::kept();
            // Pictures brought in here lie in the shop and count before those of the panel.
            $given = array_map(fn (string $path): string => url(Storage::disk('public')->url($path)), (array) app(Store::class)->near('pictures')) + (array) ($kept['settings'] ?? []);
            $values = [];
            foreach (self::declared() as $key => $setting) {
                $values[$key] = self::value($setting, $given[$key] ?? null) ?? $setting['default'] ?? null;
            }

            return $values;
        });
    }

    public static function get(string $key): mixed
    {
        return self::values()[$key] ?? null;
    }

    /** The settings that are written into the page, as the panel writes them. */
    public static function style(): string
    {
        $rules = '';
        foreach (self::declared() as $key => $setting) {
            if (isset($setting['token']) && ($value = self::token($setting, self::get($key))) !== null) {
                $rules .= $setting['token'].':'.$value.';';
            }
        }

        return ":root:root{{$rules}}";
    }

    /** @return array<string, string> the attributes of <html> */
    public static function attributes(): array
    {
        $found = [];
        foreach (self::declared() as $key => $setting) {
            $value = self::get($key);
            if (isset($setting['attribute']) && $value !== null) {
                $found[$setting['attribute']] = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
            }
        }

        return $found;
    }

    /** A value while it fits its setting. The same rules as the panel's ThemeSetting. */
    private static function value(array $setting, mixed $value): string|int|float|bool|null
    {
        return match ($setting['type']) {
            'color' => is_string($value) && preg_match('/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/iD', $value) ? $value : null,
            'select' => is_string($value) && isset($setting['options'][$value]) ? $value : null,
            'toggle' => is_bool($value) ? $value : null,
            'number' => (is_int($value) || is_float($value)) && $value >= ($setting['min'] ?? -INF) && $value <= ($setting['max'] ?? INF) ? $value : null,
            'image' => is_string($value) && preg_match('~^https?://[^\s"\\\\<>]{1,500}$~iD', $value) ? $value : null,
            default => is_string($value) ? mb_substr($value, 0, $setting['maxLength'] ?? 255) : null,
        };
    }

    /** Whether a setting can have this value. */
    public static function fits(string $key, mixed $value): bool
    {
        return isset(self::declared()[$key]) && self::value(self::declared()[$key], $value) !== null;
    }

    private static function token(array $setting, mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            $setting['type'] === 'number' => rtrim(rtrim(sprintf('%.6F', $value), '0'), '.').($setting['unit'] ?? ''),
            $setting['type'] === 'toggle' => $value ? '1' : '0',
            $setting['type'] === 'image' => 'url('.self::quoted($value).')',
            $setting['type'] === 'text' => self::quoted($value),
            default => (string) $value,
        };
    }

    /** A CSS text in which everything but a few safe signs is written as a number, so that it can never leave its quotes. */
    private static function quoted(string $value): string
    {
        return '"'.preg_replace_callback('/[^A-Za-z0-9 _.,:\/?=&%#@!+-]/u', fn (array $m): string => '\\'.dechex(mb_ord($m[0])).' ', $value).'"';
    }
}
