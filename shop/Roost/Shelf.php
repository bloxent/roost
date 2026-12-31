<?php

namespace Paymenter\Extensions\Others\Roost;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Collection;

/** What stands in the shop, one plain row for each thing, so that every design draws from the same list. */
final class Shelf
{
    /** Those that take memory and disk in MiB and the processor in percent. */
    private const array PANELS = ['Pterodactyl', 'BloxentBridge'];

    /** @var array<string, float>|null the largest there is, for how full a line is */
    private static ?array $most = null;

    /**
     * The categories. A shop with a single one shows what is in it instead.
     *
     * @return list<array{name: string, line: string, price: ?string, url: string, hero: ?string, tall: ?string, wide: ?string, logo: ?string, words: string, sold: bool, key: string}>
     */
    public static function of(Collection $categories): array
    {
        $categories = $categories->loadMissing(['children.products.plans.prices', 'products.plans.prices']);
        while ($categories->count() === 1 && ($only = $categories->first())->children->isNotEmpty() && $only->products->where('hidden', false)->isEmpty()) {
            $categories = $only->children->loadMissing(['children.products.plans.prices', 'products.plans.prices']);
        }

        return $categories->count() === 1 ? self::products($categories->first()->products->where('hidden', false)) : $categories->map(self::category(...))->values()->all();
    }

    /** @param iterable<Product> $products */
    public static function products(iterable $products): array
    {
        return collect($products)->map(self::product(...))->values()->all();
    }

    public static function category(Category $one): array
    {
        $first = Ui::cheapest($one);

        return self::row($one, $first ? __('roost::shop.from', ['price' => self::price($first)]) : null, route('category.show', ['category' => $one->slug]), $first !== null, $first);
    }

    public static function product(Product $one): array
    {
        $open = $one->stock !== 0 && $one->price()->available;

        return self::row($one, $one->price()->available ? self::price($one) : null, route('products.show', ['category' => $one->category, 'product' => $one->slug]), $open, $one->price()->available ? $one : null);
    }

    /** Seven steps from the cheapest to the dearest, for "what does it cost?". @return list<array{name: string, price: string, url: string}> */
    public static function steps(Collection $categories): array
    {
        $all = $categories->flatMap(fn (Category $one) => Ui::sold($one))->filter(fn (Product $one): bool => $one->stock !== 0 && $one->price()->available)
            ->sortBy(fn (Product $one): float => (float) $one->price()->price)->unique(fn (Product $one): string => (string) $one->price()->price)->values();
        $most = min(7, $all->count());

        return $most < 3 ? [] : array_map(function (int $at) use ($all, $most): array {
            $one = $all[(int) round($at * ($all->count() - 1) / ($most - 1))];

            return ['name' => $one->name, 'price' => self::price($one), 'url' => route('products.show', ['category' => $one->category, 'product' => $one->slug])];
        }, range(0, $most - 1));
    }

    /** "$8" for "$8.00", because that is how a price is said. */
    private static function amount(Product $one): string
    {
        return (string) preg_replace('/[.,]00(?=\D*$)/u', '', (string) $one->price()->formatted->price);
    }

    /** "a month" */
    private static function each(Product $one): string
    {
        return trim(str_replace((string) $one->price()->formatted->price, '', self::price($one)));
    }

    /** "$8.00 a month", as the first way to pay says. */
    private static function price(Product $one): string
    {
        $price = $one->price()->formatted->price;
        $plan = $one->plans->first();
        if ($plan?->type !== 'recurring') {
            return $price;
        }
        $times = (int) $plan->billing_period;

        return trans_choice("roost::shop.each.{$plan->billing_unit}", $times, ['price' => $price, 'count' => $times]);
    }

    /**
     * What a server of this kind gets, for the numbers under its picture: only where the shop itself says it to the panel.
     *
     * @return list<array{id: string, label: string, text: string, share: float}>
     */
    public static function facts(?Product $one): array
    {
        if ($one === null || ! in_array($one->server?->extension, self::PANELS, true)) {
            return [];
        }
        self::$most ??= Setting::query()->where('settingable_type', $one->getMorphClass())->whereIn('key', ['cpu', 'memory', 'disk'])
            ->whereIn('settingable_id', Product::query()->where('hidden', false)->whereHas('server', fn ($query) => $query->whereIn('extension', self::PANELS))->select('id'))
            ->get(['key', 'value'])->groupBy('key')->map(fn (Collection $all): float => (float) $all->max(fn (Setting $row): float => (float) $row->value))->all();
        $facts = [];
        foreach (['cpu', 'memory', 'disk'] as $key) {
            $value = (float) $one->settings->firstWhere('key', $key)?->value;
            if ($value > 0) {
                $facts[] = ['id' => $key, 'label' => __("roost::shop.facts.$key"), 'text' => $key === 'cpu' ? round($value).'%' : ($value >= 1024 ? round($value / 1024, 1).' GiB' : round($value).' MiB'), 'share' => min(100, 100 * $value / max($value, self::$most[$key] ?? $value))];
            }
        }

        return $facts;
    }

    private static function row(Category|Product $one, ?string $price, string $url, bool $sold, ?Product $asked = null): array
    {
        return ['amount' => $asked ? self::amount($asked) : null, 'each' => $asked ? self::each($asked) : null, 'key' => class_basename($one).$one->id, 'name' => $one->name, 'line' => Ui::line($one->description), 'price' => $price, 'url' => $url, 'sold' => $sold, 'words' => $one->name, 'facts' => self::facts($asked),
            'hero' => Ui::picture($one), 'tall' => Ui::picture($one, 'tall'), 'wide' => Ui::picture($one, 'wide'), 'logo' => $one->image ? null : Ui::picture($one, 'logo'), 'game' => Ui::game($one) !== null];
    }
}
