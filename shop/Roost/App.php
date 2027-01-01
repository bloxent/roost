<?php

namespace Paymenter\Extensions\Others\Roost;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/** The shop on the home screen of a phone or computer, with a window of its own. */
final class App
{
    public static bool $on = true;

    /** The owner's square picture, a path on the public disk. */
    public static ?string $picture = null;

    /** @return array{0: string, 1: string, 2: string} address, kind, size */
    public static function picture(): array
    {
        if (self::$picture && ! is_array(config('roost.own'))) {
            $is = rescue(fn () => getimagesize(Storage::disk('public')->path((string) self::$picture)), false, report: false);
            if (is_array($is)) {
                return [url(Storage::disk('public')->url(self::$picture)), (string) $is['mime'], "$is[0]x$is[1]"];
            }
        }

        return [route('roost.app.picture'), 'image/svg+xml', 'any'];
    }

    public static function colour(string $name, ?bool $dark = null): string
    {
        $dark ??= Design::get('firstLook') !== 'light';

        return (string) Design::get(($dark ? 'dark' : 'light').$name);
    }

    public static function card(): JsonResponse
    {
        abort_unless(self::$on, 404);
        [$address, $kind, $size] = self::picture();
        $name = (string) config('app.name', 'Paymenter');
        $short = collect(['services' => 'navigation.services', 'invoices' => 'navigation.invoices', 'tickets' => 'navigation.tickets'])->filter(fn (string $word, string $route): bool => Route::has($route))
            ->map(fn (string $word, string $route): array => ['name' => __($word), 'url' => route($route)])->values()->all();

        return response()->json([
            'id' => '/', 'name' => $name, 'short_name' => mb_strlen($name) > 14 ? (string) strtok($name, ' ') : $name, 'start_url' => url('/dashboard'), 'scope' => url('/').'/', 'display' => 'standalone',
            'lang' => str_replace('_', '-', app()->getLocale()), 'dir' => in_array(app()->getLocale(), (array) config('app.rtl_locales'), true) ? 'rtl' : 'ltr',
            'background_color' => self::colour('Background'), 'theme_color' => self::colour('Background'),
            'icons' => [['src' => $address, 'type' => $kind, 'sizes' => $size, 'purpose' => 'any']], 'shortcuts' => $short,
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'private, max-age=300'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /** Without a picture of the owner: the first letter of the shop in the colours of its design. */
    public static function drawn(): \Illuminate\Http\Response
    {
        abort_unless(self::$on, 404);
        $letter = mb_strtoupper(mb_substr(trim((string) config('app.name', 'P')), 0, 1));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="512" height="512" viewBox="0 0 512 512"><path fill="'.e(self::colour('Surface')).'" d="M0 0h512v512H0z"/><text x="256" y="268" fill="'.e(self::colour('Primary')).'" font-family="Rubik,system-ui,sans-serif" font-weight="700" font-size="300" text-anchor="middle" dominant-baseline="central">'.e($letter).'</text></svg>';

        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'public, max-age=3600', 'Content-Security-Policy' => "default-src 'none'"]);
    }
}
