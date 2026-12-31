<?php

namespace Roost;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Request;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as Page;
use Pterodactyl\Extensions\ExtensionProvider;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Extensions\ExtensionSettingDefinition;
use Pterodactyl\Services\Extensions\ExtensionSettingsDefinition;

class RoostProvider extends ExtensionProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Named::orStop($this->id(), $this->extensionPath());
        // Colours and layout are ours to keep and to put into the page (see Look). After everybody else has booted, so that
        // this runs after the panel's own composer, which is for every view too.
        $this->app->booted(function (): void {
            $look = null;
            View::composer('*', function (Page $page) use (&$look): void {
                rescue(function () use ($page, &$look): void {
                    ($look ??= $this->app->make(Look::class))->paint($page);
                });
            });
        });
        $this->app->scoped(Mine::class);
        // These are the lists the designer edits.
        $this->registerSettings(new ExtensionSettingsDefinition($this->settings(), [
            ExtensionSettingDefinition::make('content', 'content', Content::EMPTY, ['array'])->frontend()->frontendType('object'),
            // Anybody can read this one, signed in or not: only what is meant for the sign-in page.
            ExtensionSettingDefinition::make('guest', 'guest', Content::EMPTY, ['array'])->frontend()->public()->frontendType('object'),
            // Country and region of the locations: only the machines somebody has servers on are told to them, see Mine::page().
            ExtensionSettingDefinition::make('places', 'places', [], ['array']),
            // Own icons and fonts by number. The sign-in page needs them too.
            ExtensionSettingDefinition::make('files', 'files', Files::EMPTY, ['array'])->frontend()->public()->frontendType('object'),
        ]));
        $this->loadExtensionTranslations();
        // Only for our own addresses: routes nobody asks for make every page of the panel slower.
        if (OwnRoutes::needed($this->id())) {
            RateLimiter::for('roost-pictures', fn (Request $request): Limit => Limit::perMinute(600)->by('roost-pictures|'.$request->ip()));
            RateLimiter::for('roost-shop', fn (Request $request): Limit => Limit::perMinute(30)->by('roost-shop|'.$request->ip()));
            $this->registerWebRoutes($this->extensionPath('routes', 'guest.php'));
            $this->registerApiRoutes();
        }

        // Everybody's own order of servers. The list comes in pages, so the panel sorts it: only for this one question, and only while it is answered.
        $before = null;
        Event::listen(RouteMatched::class, function (RouteMatched $event) use (&$before): void {
            if ($event->route->getName() === 'api:client.index') {
                $before = Server::getAllGlobalScopes();
                Server::addGlobalScope('roost-order', fn (Builder $query) => rescue(fn () => $this->app->make(Mine::class)->listed($query)));
            }
        });
        Event::listen(RequestHandled::class, static function () use (&$before): void {
            if ($before !== null) {
                Server::setAllGlobalScopes($before);
                $before = null;
            }
        });

        // The studio shows the panel inside itself. Only a page of this very panel may do that, and only for an administrator who asks.
        Event::listen(RequestHandled::class, static function (RequestHandled $event): void {
            if ($event->request->isMethod('GET') && $event->request->query->has('roost-preview') && $event->request->user()?->root_admin) {
                $event->response->headers->set('X-Frame-Options', 'SAMEORIGIN');
                $event->response->headers->set('Content-Security-Policy', "frame-ancestors 'self'", false);
            }
            // A floating window holds a page of this very panel for whoever is signed in. A page of another address still cannot.
            if ($event->request->isMethod('GET') && $event->request->headers->get('Sec-Fetch-Dest') === 'iframe' && $event->request->headers->get('Sec-Fetch-Site') === 'same-origin' && $event->request->hasSession() && $event->request->user() !== null) {
                $event->response->headers->set('X-Frame-Options', 'SAMEORIGIN');
                $event->response->headers->set('Content-Security-Policy', "frame-ancestors 'self'", false);
            }
        });
    }
}
