<?php

declare(strict_types=1);

namespace Roost;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The real pictures of a game, as its maker shows them on Steam. None of them is packed into Roost: this server fetches a picture when a page
 * first needs it and keeps it, so that no visitor's browser asks anybody else. Only games of games.json, only the four kinds below.
 */
final class GamePictures
{
    private const array KINDS = ['hero' => 'library_hero.jpg', 'tall' => 'library_600x900.jpg', 'logo' => 'logo.png', 'wide' => 'header.jpg'];

    private const int LARGEST = 8_000_000;

    /** @return list<array{0: string, 1: int, 2: string}> name, number on Steam (0: not there), words it is found by */
    public static function games(): array
    {
        static $games = null;

        return $games ??= json_decode((string) file_get_contents(is_file(__DIR__.'/games.json') ? __DIR__.'/games.json' : __DIR__.'/data/games.json'), true, 4, JSON_THROW_ON_ERROR);
    }

    /** The number of the game some words speak of, or null. */
    public static function find(?string ...$texts): ?int
    {
        foreach ($texts as $text) {
            $words = preg_split('/[^a-z0-9]+/', strtolower((string) $text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            // "7 Days to Die" and "Counter-Strike" are found by their joined words too.
            $pairs = array_map(fn (int $at): string => $words[$at].($words[$at + 1] ?? ''), array_keys($words));
            foreach (self::games() as [, $app, $names]) {
                if (array_intersect(explode(' ', $names), [...$words, ...$pairs]) !== []) {
                    return $app ?: null;
                }
            }
        }

        return null;
    }

    public static function answer(int $app, string $kind): BinaryFileResponse
    {
        $file = self::KINDS[$kind] ?? null;
        abort_unless($file !== null && $app > 0 && in_array($app, array_column(self::games(), 1), true), 404);
        $path = storage_path("app/roost-games/$app-$file");
        if (! is_file($path)) {
            // One asks, the others wait a moment; a picture that is not there is asked for again after an hour.
            abort_if(Cache::has("roost-game-gone:$app:$kind"), 404);
            Cache::lock("roost-game:$app:$kind", 20)->block(15, function () use ($app, $file, $kind, $path): void {
                if (is_file($path)) {
                    return;
                }
                $bytes = rescue(fn (): string => self::fetch($app, $file), '', report: false);
                if ($bytes === '') {
                    Cache::put("roost-game-gone:$app:$kind", true, 3600);
                    abort(404);
                }
                if (! is_dir(dirname($path))) {
                    mkdir(dirname($path), 0755, true);
                }
                $new = $path.'.'.bin2hex(random_bytes(4));
                file_put_contents($new, $bytes);
                rename($new, $path);
            });
        }

        return response()->file($path, ['Content-Type' => str_ends_with($file, '.png') ? 'image/png' : 'image/jpeg', 'Cache-Control' => 'public, max-age=2592000', 'X-Content-Type-Options' => 'nosniff']);
    }

    private static function fetch(int $app, string $file): string
    {
        $answer = Http::connectTimeout(4)->timeout(12)->withoutRedirecting()->get("https://cdn.cloudflare.steamstatic.com/steam/apps/$app/$file");
        $bytes = $answer->successful() ? $answer->body() : '';
        $about = $bytes === '' || strlen($bytes) > self::LARGEST ? false : getimagesizefromstring($bytes);

        return $about !== false && in_array($about[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true) ? $bytes : '';
    }
}
