<?php

namespace Paymenter\Extensions\Others\Roost;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Loupe in the shop: its page, and what it reads and saves. Every address here is for the owner only (see routes/web.php). */
final class Loupe
{
    public function page(Request $request, Panel $panel): View
    {
        return view('roost::loupe', ['given' => self::given() + ['pages' => self::pages($request), 'back' => url('/'), 'joined' => $panel->known()]]);
    }

    /** @return array<string, mixed> what Loupe and its preview start with */
    public static function given(): array
    {
        return [
            'url' => url('/roost/loupe'), 'token' => csrf_token(), 'name' => config('app.name'),
            'logo' => Design::get('logo') ?: (config('settings.logo') ? Storage::url(config('settings.logo')) : null),
            'settings' => Design::values(), 'content' => Own::content(),
        ];
    }

    public function look(Request $request, Panel $panel): Response
    {
        $given = $request->validate(['settings' => ['present', 'array', 'max:400']])['settings'];
        $values = array_filter($given, fn (mixed $value, string|int $key): bool => (Design::declared()[$key]['type'] ?? 'image') !== 'image' && Design::fits((string) $key, $value), ARRAY_FILTER_USE_BOTH);
        abort_if(count($values) !== count($given), 422, 'A setting does not take this value.');
        // The panel holds the design. Joined, it is asked first: either both change, or none does.
        if ($panel->known()) {
            abort_unless($panel->change($values), 502, 'The panel did not answer. Nothing was changed on either side.');
        } else {
            $kept = Design::kept();
            Design::keep(['from' => 'shop', 'design' => null, 'settings' => $values + (array) ($kept['settings'] ?? [])] + $kept);
        }

        return response()->noContent();
    }

    public function content(Request $request): JsonResponse
    {
        return response()->json(Own::keep($request->all()));
    }

    /** A picture of the shop. It lies in the shop, also when the panel has the design. */
    public function picture(Request $request, string $setting): JsonResponse
    {
        abort_unless((Design::declared()[$setting]['type'] ?? null) === 'image', 404);
        $store = app(Store::class);
        $all = (array) $store->get('pictures', []);
        $old = $all[$setting] ?? null;
        unset($all[$setting]);
        if ($request->isMethod('POST')) {
            // No SVG: it could carry a script, and it would lie on the address of the shop.
            $request->validate(['file' => ['required', 'file', 'max:8192', 'mimes:png,jpg,jpeg,webp,gif,avif', 'dimensions:max_width=8000,max_height=8000']]);
            $file = $request->file('file');
            $path = $file->storeAs('roost', Str::random(40).'.'.$file->guessExtension(), 'public');
            abort_if($path === false, 500, 'The picture could not be kept.');
            $all[$setting] = $path;
        }
        $store->set('pictures', $all);
        if (is_string($old)) {
            Storage::disk('public')->delete($old);
        }

        return response()->json(['value' => isset($all[$setting]) ? url(Storage::disk('public')->url($all[$setting])) : null]);
    }

    /** @return list<array{0: string, 1: list<array{0: string, 1: string}>}> */
    private static function pages(Request $request): array
    {
        $path = fn (string $url): string => '/'.trim((string) parse_url($url, PHP_URL_PATH), '/');
        $to = fn (string $route, mixed $of, string $label): array => Route::has($route) ? [[$path(route($route, $of)), $label]] : [];
        $user = $request->user();
        $category = Category::whereHas('products', fn ($query) => $query->where('hidden', false))->first();
        $product = $category?->products()->where('hidden', false)->first();
        $service = $user->services()->latest('id')->first();
        $bill = $user->invoices()->latest('id')->first();
        $ticket = $user->tickets()->latest('id')->first();
        $words = fn (string $key): string => __("roost::shop.page.$key");
        $shop = [
            ...$to('home', [], $words('home')),
            ...($category ? $to('category.show', ['category' => $category->slug], $words('category')) : []),
            ...($product ? $to('products.show', ['category' => $category->slug, 'product' => $product->slug], $words('product')) : []),
            ...($product ? $to('products.checkout', ['category' => $category->slug, 'product' => $product->slug], $words('checkout')) : []),
            ...$to('cart', [], $words('cart')),
            ['/auth/login', $words('login')],
        ];
        $mine = [
            ...$to('dashboard', [], $words('dashboard')),
            ...$to('services', [], $words('services')), ...($service ? $to('services.show', $service, $words('service')) : []),
            ...$to('invoices', [], $words('invoices')), ...($bill ? $to('invoices.show', $bill, $words('invoice')) : []),
            ...$to('tickets', [], $words('tickets')), ...$to('tickets.create', [], $words('ask')), ...($ticket ? $to('tickets.show', $ticket, $words('ticket')) : []),
            ...$to('account', [], $words('account')), ...$to('account.security', [], $words('security')), ...$to('account.credits', [], $words('credits')), ...$to('account.payment-methods', [], $words('cards')), ...$to('account.notifications', [], $words('notices')),
        ];
        // Whatever else stands in the menu, for example pages of other extensions.
        $known = array_column([...$shop, ...$mine], 0);
        $more = collect([...\App\Classes\Navigation::getLinks(), ...\App\Classes\Navigation::getDashboardLinks()])->flatMap(fn (array $one): array => [$one, ...($one['children'] ?? [])])
            ->filter(fn (array $one): bool => isset($one['url'], $one['name']) && str_starts_with((string) $one['url'], url('/')))
            ->map(fn (array $one): array => [$path($one['url']), (string) $one['name']])->reject(fn (array $one): bool => in_array($one[0], $known, true))->unique(0)->take(40)->values()->all();

        return array_values(array_filter([[$words('shop'), $shop], [$words('mine'), $mine], [$words('more'), $more]], fn (array $group): bool => $group[1] !== []));
    }
}
