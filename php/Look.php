<?php

namespace Roost;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Extensions\ExtensionRepository;
use Pterodactyl\Services\Extensions\ExtensionSettingsDefinition;
use Pterodactyl\Services\Themes\ThemeDocument;
use Pterodactyl\Services\Themes\ThemeResolver;
use Pterodactyl\Services\Themes\ThemeSetting;
use WeakMap;

/**
 * Colours and layout, listed in settings.json. They are not `theme.settings` of extension.json, because the panel checks
 * each of those on every request. So we do for them what the panel does for its own: the same rows of the database, the
 * same rules, the same escaping, and the same tokens and attributes in the page before anything is painted.
 */
final class Look
{
    /** @var WeakMap<ThemeDocument, ThemeDocument> what the panel's document became, once for all views of a page */
    private WeakMap $painted;

    public function __construct(private readonly ExtensionRepository $extensions)
    {
        $this->painted = new WeakMap;
    }

    /** @return array<string, array<string, mixed>> settings.json, read when somebody first asks */
    public static function declared(): array
    {
        static $declared = null;

        return $declared ??= json_decode((string) file_get_contents(__DIR__.'/settings.json'), true, 8, JSON_THROW_ON_ERROR);
    }

    /** @return array<string, ThemeSetting> */
    private static function settings(): array
    {
        $settings = [];
        foreach (self::declared() as $key => $setting) {
            $settings[$key] = ThemeSetting::fromValidatedData($key, $setting);
        }

        return $settings;
    }

    /** What the panel builds for `theme.settings`: it reads, checks and stores the values of rows named `theme.<key>`. */
    public function definition(): ExtensionSettingsDefinition
    {
        return new ExtensionSettingsDefinition($this->extensions->settings('roost'), array_values(array_map(fn (ThemeSetting $one) => $one->definition(), self::settings())));
    }

    /** @return array<string, mixed> every setting with the value that counts now */
    public function values(): array
    {
        $stored = $this->definition();

        return array_combine(array_keys(self::settings()), array_map(fn (string $key, ThemeSetting $setting): mixed => $setting->value(rescue(fn (): mixed => $stored->get(ThemeSetting::KEY_PREFIX.$key), report: false)), array_keys(self::settings()), self::settings()));
    }

    /** Gives a page that renders with Roost its values. Views without the theme's document are left alone. */
    public function paint(View $view): void
    {
        $theme = $view->getData()['theme'] ?? null;
        if (! $theme instanceof ThemeDocument || $theme->safeMode || ! in_array('roost', array_column($theme->chain, 'id'), true)) {
            return;
        }

        $theme = $this->painted[$theme] ??= $this->document($theme);
        $view->with('theme', $theme);
        $more = ['theme' => $theme->bootstrap()];
        // What this person arranged for themselves comes with the page: nothing has to ask for it, and nothing moves when it arrives.
        if (($user = Auth::user()) instanceof User && ($mine = rescue(fn (): array => app(Mine::class)->page($user), [])) !== []) {
            $more['roost'] = $mine;
        }
        $view->with('siteConfiguration', array_replace((array) ($view->getData()['siteConfiguration'] ?? []), $more));
    }

    private function document(ThemeDocument $theme): ThemeDocument
    {
        $stored = $this->definition();
        $values = $tokens = $attributes = [];
        foreach (self::settings() as $key => $setting) {
            $value = $setting->value(rescue(fn (): mixed => $stored->get(ThemeSetting::KEY_PREFIX.$key), report: false));
            $values[$key] = $value;
            if ($setting->token !== null && ($token = $setting->tokenValue($value)) !== null) {
                $tokens[$setting->token] = $token;
            }
            if ($setting->attribute !== null && ($attribute = $setting->attributeValue($value)) !== null) {
                $attributes[$setting->attribute] = $attribute;
            }
        }

        // Nobody chose between light and dark yet: the owner's first look.
        $first = $values['firstLook'] ?? 'dark';
        $open = ! request()->hasCookie(ThemeResolver::SCHEME_COOKIE) && in_array($first, $theme->schemes, true);

        // A theme built on Roost that has a setting of the same name keeps its own.
        return new ThemeDocument(...array_replace(get_object_vars($theme), [
            'scheme' => $open ? $first : $theme->scheme,
            'settings' => array_replace($values, $theme->settings),
            'tokens' => array_replace($tokens, $theme->tokens),
            'attributes' => array_replace($attributes, $theme->attributes),
        ]));
    }
}
