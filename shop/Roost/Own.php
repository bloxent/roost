<?php

namespace Paymenter\Extensions\Others\Roost;

use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;

/** What the owner changed on single pages of the shop: parts, words, blocks and the menu. Loupe writes it, every page reads it. */
final class Own
{
    private const int BYTES = 1_500_000;

    /** @return array<string, mixed> */
    public static function content(): array
    {
        return array_replace(Content::EMPTY, (array) app(Store::class)->near('content'));
    }

    /** @param array<string, mixed> $data what Loupe sends: the lists, and the styles it made of them */
    public static function keep(array $data): array
    {
        $content = Content::check($data);
        $css = array_values((array) ($data['css'] ?? []));
        abort_if(count($css) > 3000 || array_filter($css, fn (mixed $one): bool => ! self::good($one)) !== [], 422, 'These styles are not from Loupe.');
        abort_if(strlen((string) json_encode([$content, $css])) > self::BYTES, 422, 'This design is too large to keep.');
        // The drawings of the icons on the blocks, so that no page has to read the whole set.
        $names = array_filter(array_unique(array_map(fn (array $block): ?string => $block['icon'] ?? null, array_merge(...array_values($content['boards'])))));
        $lines = array_intersect_key((array) json_decode((string) file_get_contents(__DIR__.'/data/lines.json'), true), array_flip($names));
        app(Store::class)->setMany(['content' => $content, 'css' => $css, 'lines' => $lines]);

        return $content;
    }

    /**
     * One rule as src/rules.ts and shop/loupe/menu.ts write it. It never leaves its <style>, loads no file of somebody else, and is one rule only,
     * so that a broken one takes no other with it.
     */
    public static function good(mixed $css): bool
    {
        if (! is_string($css) || strlen($css) > 20_000 || preg_match('~^(?::root[ .\[]|@layer base\{:root|@media \(width (?:<|>=) 64rem\)\{(?::root|@layer base\{:root))~D', $css) !== 1) {
            return false;
        }
        // Icons are pictures inside the text; everything else may only name what the page already has.
        $rest = preg_replace('~url\("data:image/svg\+xml,[A-Za-z0-9%._\~!*;:@&=+$,/?-]*"\)~', '', $css);
        if (preg_match('~[\\\\]|</|<!|/\*|url\(|@import|expression\(|image-set\(|src\(~i', (string) $rest) === 1) {
            return false;
        }
        $deep = 0;
        foreach (str_split((string) $rest) as $at => $letter) {
            $deep += $letter === '{' ? 1 : ($letter === '}' ? -1 : 0);
            if ($deep < 0 || $letter === ';' && $deep === 0) {
                return false;
            }
        }

        return $deep === 0;
    }

    public static function line(string $name): ?string
    {
        return app(Store::class)->near('lines')[$name] ?? null;
    }

    public static function style(): HtmlString
    {
        $css = array_filter((array) app(Store::class)->near('css'), self::good(...));

        return new HtmlString($css === [] ? '' : '<style id="roost-own">'.implode("\n", $css).'</style>');
    }

    /** The own words of this page, for shop.js. They are written as text there, never as HTML. */
    public static function words(): array
    {
        return array_map(fn (array $one): array => ['name' => ''] + $one, self::content()['words']);
    }

    /** The name of this page for changes that only count on it. The same as pageOf() in src/rules.ts. */
    public static function page(?Request $request = null): string
    {
        $parts = array_slice(array_values(array_filter(explode('/', strtolower(($request ?? request())->path())), fn (string $one): bool => $one !== '')), 0, 6);
        $alike = in_array($parts[0] ?? '', ['products', 'blog', 'help', 'try'], true);
        $name = [];
        foreach ($parts as $at => $part) {
            $name[] = ctype_digit($part) || ($alike && $at > 0 && $part !== 'checkout') ? 'one' : substr((string) preg_replace('/[^a-z0-9_-]/', '-', $part), 0, 40);
        }

        return implode('/', $name) ?: 'home';
    }

    /** @return list<array<string, mixed>> the blocks of this page with the page itself between them, or nothing when nobody put any */
    public static function blocks(): array
    {
        $blocks = array_values((array) (self::content()['boards'][self::page()] ?? []));
        if ($blocks !== [] && ! in_array('page', array_column($blocks, 'kind'), true)) {
            $blocks[] = ['id' => 'thepage', 'kind' => 'page', 'w' => 12, 'h' => 0];
        }

        return $blocks;
    }

    /** An uploaded picture by its number, or an address. */
    public static function picture(?string $picture): ?string
    {
        return $picture !== null && preg_match('/^shot:(\d\d)$/D', $picture, $number) === 1 ? Design::get("shot$number[1]") : $picture;
    }

    /** Bold, italic, code, links and lists, as src/words.tsx draws them. Everything else stays text. */
    public static function text(string $text): HtmlString
    {
        $html = '';
        foreach (preg_split('/\n\s*\n/', trim(str_replace("\r", '', $text))) ?: [] as $block) {
            $lines = explode("\n", $block);
            $list = count(array_filter($lines, fn (string $line): bool => preg_match('/^\s*[-*]\s+/', $line) !== 1)) === 0;
            $html .= $list
                ? '<ul>'.implode('', array_map(fn (string $line): string => '<li>'.self::inline((string) preg_replace('/^\s*[-*]\s+/', '', $line)).'</li>', $lines)).'</ul>'
                : '<p>'.implode('<br>', array_map(self::inline(...), $lines)).'</p>';
        }

        return new HtmlString('<div class="roost-words">'.$html.'</div>');
    }

    private static function inline(string $text): string
    {
        if (preg_match('/\*\*(.+?)\*\*|\*(.+?)\*|`([^`]+)`|\[([^\]]+)\]\(([^)\s]+)\)/u', $text, $m, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL) !== 1) {
            return e($text);
        }
        [$all, $at] = $m[0];
        $url = $m[5][0] ?? null;
        $inner = match (true) {
            isset($m[1][0]) => '<strong>'.self::inline($m[1][0]).'</strong>',
            isset($m[2][0]) => '<em>'.self::inline($m[2][0]).'</em>',
            isset($m[3][0]) => '<code>'.e($m[3][0]).'</code>',
            preg_match('~^(?:https?://\S+|mailto:\S+|/(?![/\\\\])\S*)$~iD', (string) $url) === 1 => '<a href="'.e($url).'"'.(str_starts_with((string) $url, '/') ? '' : ' target="_blank" rel="noreferrer noopener"').'>'.e($m[4][0]).'</a>',
            default => e($m[4][0]),
        };

        return e(substr($text, 0, $at)).$inner.self::inline(substr($text, $at + strlen($all)));
    }

    /** What an entry of the menu is called in a design: the same whatever its words are and in every language. */
    public static function entry(array $nav): string
    {
        $path = trim((string) parse_url((string) ($nav['url'] ?? ''), PHP_URL_PATH), '/');

        return substr((string) preg_replace('/[^\w.\/-]/', '', $path), 0, 80) ?: 'home';
    }
}
