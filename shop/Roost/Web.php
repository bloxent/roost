<?php

namespace Paymenter\Extensions\Others\Roost;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class Web
{
    /** Somebody's own picture: a PNG, or nothing to take it away. */
    public function face(Request $request): Response
    {
        $picture = $request->input('picture');
        if ($picture === null) {
            Faces::drop($request->user());
        } else {
            abort_unless(is_string($picture) && Faces::put($request->user(), $picture), 422);
        }

        return response()->json(['face' => Faces::of($request->user()), 'own' => Faces::own($request->user()) !== null]);
    }

    public function file(string $version, string $name): Response
    {
        // A page from before an update may still ask for the old address; it gets the new file, but does not keep it.
        $keep = $version === Ui::version() ? 'public, max-age=31536000, immutable' : 'no-store';
        $path = __DIR__.(str_starts_with($name, 'loupe/') ? '/' : '/dist/').$name;
        abort_unless(is_file($path), 404);
        $packed = is_file("$path.gz") && str_contains((string) request()->header('Accept-Encoding'), 'gzip');

        return response()->file($packed ? "$path.gz" : $path, ($packed ? ['Content-Encoding' => 'gzip'] : []) + ['Vary' => 'Accept-Encoding', 'Content-Type' => match (pathinfo($name, PATHINFO_EXTENSION)) { 'css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8', default => 'font/woff2' }, 'Cache-Control' => $keep, 'X-Content-Type-Options' => 'nosniff']);
    }

    public function changed(Request $request, Panel $panel): Response
    {
        abort_unless($panel->signed($request), 403);
        abort_unless($panel->fetch(), 502);

        return response()->noContent();
    }

    public function designs(Request $request, Panel $panel): View
    {
        self::owner($request);

        return view('roost::designs', ['designs' => Ui::data('designs'), 'on' => self::worn(), 'joined' => $panel->known()]);
    }

    public function choose(Request $request, Panel $panel): RedirectResponse
    {
        self::owner($request);
        $design = collect(Ui::data('designs'))->firstWhere('id', $request->validate(['design' => ['required', 'string', 'max:40']])['design']);
        abort_if($design === null, 404);
        // The panel holds the design. Joined, it is asked first: either both change, or none does.
        if ($panel->known()) {
            return back()->with('roost', $panel->choose($design) ? 'both' : 'silent');
        }
        Design::keep(['from' => 'shop', 'design' => $design['id'], 'settings' => $design['settings']]);

        return back()->with('roost', 'shop');
    }

    public function fetch(Request $request, Panel $panel): RedirectResponse
    {
        self::owner($request);

        return back()->with('roost', $panel->fetch() ? 'both' : 'silent');
    }

    /** The ready-made design the shop wears now, if every value of it is still the same. */
    private static function worn(): ?string
    {
        foreach (Ui::data('designs') as $design) {
            if (array_filter($design['settings'], fn ($value, $key): bool => Design::get($key) != $value, ARRAY_FILTER_USE_BOTH) === []) {
                return $design['id'];
            }
        }

        return null;
    }

    /** Whoever may change the extensions of the shop may change its design. */
    public static function owner(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('admin.extensions.update') === true, 403);
    }
}
