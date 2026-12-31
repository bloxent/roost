<?php

namespace Paymenter\Extensions\Others\Roost;

use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;

/** The admin area of Paymenter in the colours, letters and corners of the design. Nothing of its structure is touched. */
class Admin
{
    public static function dress(): void
    {
        FilamentView::registerRenderHook(PanelsRenderHook::HEAD_START, self::first(...));
        FilamentView::registerRenderHook(PanelsRenderHook::HEAD_END, self::last(...));
    }

    /** Before anything is painted: light or dark as in the shop, kept on both sides, and what the design says about <html>. */
    public static function first(): string
    {
        // A fault of the look must never close the admin area: it is where one repairs it.
        return (string) rescue(function (): string {
            $says = json_encode(['first' => Design::get('firstLook') ?? 'dark', 'set' => (object) Design::attributes()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);

            return <<<HTML
                <script data-navigate-once>(function (says, root) {
                    var shop = 'theme_mode', here = 'filament:theme:mode';
                    var put = function () { for (var name in says.set) root.setAttribute(name, says.set[name]); };
                    try { localStorage.setItem(here, (localStorage.getItem(shop) || '').replace(/"/g, '') || says.first); } catch (e) {}
                    addEventListener('theme-changed', function (event) { try { localStorage.setItem(shop, JSON.stringify(event.detail)); } catch (e) {} });
                    document.addEventListener('livewire:navigated', put); put();
                })({$says}, document.documentElement)</script>
                HTML;
        }, '');
    }

    public static function last(): string
    {
        return (string) rescue(fn (): string => '<link rel="stylesheet" href="'.e(Ui::asset('admin.css')).'" data-navigate-track><style id="roost-admin">'.Design::style().'</style>', '');
    }
}
