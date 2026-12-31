<?php

namespace Paymenter\Extensions\Others\Roost;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

/** What the pages of the shop are put together from: the panel's pieces and icons, and the words and pictures of what is sold. */
final class Ui
{
    public static function data(string $name): array
    {
        static $read = [];

        return $read[$name] ??= json_decode((string) file_get_contents(__DIR__."/data/$name.json"), true, 16, JSON_THROW_ON_ERROR);
    }

    /** Class and data attributes of a part of one of the panel's pieces: Ui::piece('Button', ['color' => 'grey'], 'root', 'w-full'). */
    public static function piece(string $name, array $state = [], string $part = 'root', string $more = ''): array
    {
        $piece = self::data('pieces')[$name];
        $state = array_replace($piece['states'], array_intersect_key($state, $piece['states']));
        $classes = $piece['parts'][$part];
        if (is_array($classes)) {
            $classes = $classes[implode(',', array_map(fn ($one) => is_bool($one) ? ($one ? 'true' : 'false') : $one, $state))] ?? reset($classes);
        }
        $kebab = fn (string $word): string => strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $word));
        $at = ['class' => trim("$classes $more"), 'data-ui' => $kebab($name), 'data-part' => $part];
        foreach ($part === 'root' ? $state : [] as $key => $value) {
            if ($value !== false) {
                $at['data-'.$kebab($key)] = $value === true ? '' : $value;
            }
        }

        return $at;
    }

    public static function attributes(array $attributes): HtmlString
    {
        return new HtmlString(implode(' ', array_map(fn ($name, $value): string => $name.'="'.e($value).'"', array_keys($attributes), $attributes)));
    }

    public static function at(string $name, array $state = [], string $part = 'root', string $more = ''): HtmlString
    {
        return self::attributes(self::piece($name, $state, $part, $more));
    }

    public static function icon(string $name, string $class = 'size-4.5 shrink-0'): HtmlString
    {
        return new HtmlString('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="lucide '.e($class).'">'.(self::data('icons')[$name] ?? Own::line($name) ?? '').'</svg>');
    }

    /** Whether there is a drawing for this name. */
    public static function known(?string $name): bool
    {
        return $name !== null && (isset(self::data('icons')[$name]) || Own::line($name) !== null);
    }

    /** Paymenter names its icons "ri-home-2-fill". The panel's icon for the same thing, or null for one only an extension has. */
    public static function iconFor(?string $theirs): ?string
    {
        return ['home-2' => 'house', 'shopping-bag' => 'shopping-bag', 'function' => 'layout-dashboard', 'archive-stack' => 'layers', 'receipt' => 'receipt', 'customer-service' => 'life-buoy', 'settings-3' => 'user-round', 'megaphone' => 'megaphone'][preg_replace('/^ri-|-(?:fill|line)$/', '', (string) $theirs)] ?? null;
    }

    public static function style(): string
    {
        return (string) (Design::get('style') ?? 'roost');
    }

    public static function asset(string $name): string
    {
        return route('roost.file', ['version' => self::version(), 'name' => $name]);
    }

    /** Changes with every build, so that a browser may keep the files for good. */
    public static function version(): string
    {
        static $version = null;

        return $version ??= substr(md5(filesize(__DIR__.'/dist/shop.css').filemtime(__DIR__.'/dist/shop.css').filemtime(__DIR__.'/dist/shop.js').@filemtime(__DIR__.'/dist/admin.css').@filemtime(__DIR__.'/loupe/studio.js')), 0, 10);
    }

    /** The picture of a category or a product: the owner's own, the game's, or none (then a landscape is drawn). */
    public static function picture(Category|Product $of, string $kind = 'hero'): ?string
    {
        if ($of->image && $kind !== 'logo') {
            return Storage::url($of->image);
        }
        $app = Design::get('gameArt') === false ? null : self::game($of);

        return $app === null ? null : route('roost.game', ['app' => $app, 'kind' => $kind]);
    }

    public static function game(Category|Product $of): ?int
    {
        return GamePictures::find($of->name, $of instanceof Product ? $of->category?->name : null);
    }

    /** The cheapest thing that can be bought in a category, those inside it included. */
    public static function cheapest(Category $category): ?Product
    {
        return self::sold($category)->filter(fn (Product $one): bool => $one->stock !== 0 && $one->price()->available)->sortBy(fn (Product $one): float => (float) $one->price()->price)->first();
    }

    /** @return \Illuminate\Support\Collection<int, Product> */
    public static function sold(Category $category, int $deep = 3): \Illuminate\Support\Collection
    {
        $own = $category->products->where('hidden', false)->values();

        return $deep === 0 ? $own : $category->children->reduce(fn ($all, Category $child) => $all->concat(self::sold($child, $deep - 1)), $own->toBase());
    }

    /** One line out of a description the owner wrote with an editor. */
    public static function line(?string $html, int $most = 140): string
    {
        return \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', (string) $html)), ENT_QUOTES | ENT_HTML5))), $most);
    }
}
