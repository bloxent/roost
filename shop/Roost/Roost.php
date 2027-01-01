<?php

namespace Paymenter\Extensions\Others\Roost;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Helpers\ExtensionHelper;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Illuminate\Cache\RateLimiting\Limit;

/** The shop side of Roost: Paymenter wears the design of the Pterodactyl panel. Built from the same source, see shop/build. */
#[ExtensionMeta(
    name: 'Roost',
    description: 'One design for your shop and your panel. Choose it once, both wear it.',
    version: '3.0.3',
    author: 'Bloxent by Zrzur',
    url: 'https://github.com/bloxent/roost',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48bWFzayBpZD0iciI+PHJlY3Qgd2lkdGg9IjEyOCIgaGVpZ2h0PSIxMjgiIGZpbGw9IiNmZmYiLz48Y2lyY2xlIGN4PSI4OCIgY3k9Ijg4IiByPSIxMyIgZmlsbD0iIzAwMCIvPjwvbWFzaz48ZyBtYXNrPSJ1cmwoI3IpIj48cGF0aCBkPSJNNjQgMTBDMzMgMTAgMTAgMzQgMTAgNjRTMzMgMTE4IDY0IDExOEM3OCAxMTggNzQgMTA0IDc4IDk0QzgyIDgyIDExOCA5MiAxMTggNjJDMTE4IDMyIDk0IDEwIDY0IDEwWiIgZmlsbD0iIzhFODdFMCIvPjwvZz48Y2lyY2xlIGN4PSIzNyIgY3k9IjUwIiByPSIxMCIgZmlsbD0iI0YyQUI2MiIvPjxjaXJjbGUgY3g9IjY0IiBjeT0iMzQiIHI9IjEwIiBmaWxsPSIjRUFFNkZDIi8+PGNpcmNsZSBjeD0iOTEiIGN5PSI1MCIgcj0iMTAiIGZpbGw9IiM1NzUxOTkiLz48Y2lyY2xlIGN4PSIzNiIgY3k9IjgwIiByPSIxMCIgZmlsbD0iI0ZGRDhBRSIvPjwvc3ZnPg==',
)]
class Roost extends Extension
{
    public function getConfig($values = [])
    {
        $way = rescue(fn (): string => route('roost.loupe'), '', report: false);

        return [
            ['name' => 'panel', 'label' => 'Connection code', 'type' => 'password', 'required' => false, 'description' => 'In your panel: Loupe, Shop, Copy the code. With it the shop always wears the design of the panel. Without it the shop has a design of its own.'],
            ['name' => 'plain', 'type' => 'checkbox', 'label' => 'Keep the admin area as Paymenter made it', 'required' => false, 'default' => false, 'description' => 'Otherwise it takes the colours, letters and corners of your design.'],
            ['name' => 'way', 'type' => 'placeholder', 'label' => new HtmlString($way === '' ? 'Save and enable Roost, then choose a design here.' : '<a class="text-primary-600" href="'.e($way).'">Open Loupe: change every page by looking at it</a>')],
        ];
    }

    public function boot()
    {
        // Our pages first, those of the theme for everything we do not draw. The theme itself stays as it is.
        View::getFinder()->prependLocation(__DIR__.'/resources/theme');
        View::addNamespace('roost', __DIR__.'/resources/views');
        Lang::addNamespace('roost', __DIR__.'/lang');
        RateLimiter::for('roost-pictures', fn ($request): Limit => Limit::perMinute(600)->by($request->ip()));
        RateLimiter::for('roost-panel', fn ($request): Limit => Limit::perMinute(30)->by($request->ip()));
        // Loupe shows the shop inside itself. Only a page of this very shop may do that.
        Event::listen(RequestHandled::class, static function (RequestHandled $event): void {
            if ($event->request->isMethod('GET') && $event->request->query->has('roost-preview')) {
                $event->response->headers->set('X-Frame-Options', 'SAMEORIGIN');
                $event->response->headers->set('Content-Security-Policy', "frame-ancestors 'self'", false);
            }
        });
        if (! $this->config('plain')) {
            Admin::dress();
        }
        require __DIR__.'/routes/web.php';
    }

    public function installed()
    {
        ExtensionHelper::runMigrations('extensions/Others/Roost/database/migrations');
    }

    public function upgraded($old = null)
    {
        ExtensionHelper::runMigrations('extensions/Others/Roost/database/migrations');
    }

    public function uninstalled()
    {
        ExtensionHelper::rollbackMigrations('extensions/Others/Roost/database/migrations');
        Design::forget();
    }
}
