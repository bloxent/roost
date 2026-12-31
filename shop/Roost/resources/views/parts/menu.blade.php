{{-- The menu of the panel, with the places of the shop. The same classes, so the same shapes in every design. --}}
@use('App\Classes\Navigation')
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php
    $shop = collect(Navigation::getLinks())->reject(fn ($one) => isset($one['children']) && count($one['children']) === 0);
    $mine = auth()->check() ? collect(Navigation::getDashboardLinks()) : collect();
    $menu = Design::get('menu');
    $dock = $menu === 'dock';
    $rail = ! $top && $menu === 'rail';
    $one = ! $top && $menu === 'stack';
    $tiles = ! $top && ($rail || $one || $menu === 'tiles');
    $shape = $rail ? 'roost-tiles roost-one' : ($tiles ? 'roost-tiles '.($one ? 'roost-one' : '') : 'flex flex-col gap-(--roost-menu-gap)');
    $logo = Design::get('logo') ?: (config('settings.logo') ? Storage::url(config('settings.logo')) : null);
    $user = auth()->user();
    $flat = $shop->flatMap(fn ($one) => isset($one['children']) ? $one['children'] : [$one]);
@endphp
<header class="roost-phone-head sticky top-0 z-20 flex h-14 items-center border-b border-border bg-sidebar px-4 lg:hidden">
    <a href="{{ route('home') }}" wire:navigate class="flex min-w-0 flex-1 items-center text-lg font-bold text-foreground no-underline">@include('roost::parts.name')</a>
    <livewire:components.cart />
</header>
@if ($top)
<aside id="roost-menu" class="roost-top sticky top-0 z-20 hidden border-b border-border bg-sidebar lg:block">
    <div class="page-width flex h-14 items-center gap-1">
        <a href="{{ route('home') }}" wire:navigate class="me-3 flex min-w-0 items-center text-lg font-bold text-foreground no-underline">@include('roost::parts.name')</a>
        <nav aria-label="{{ __('roost::shop.menu') }}" class="roost-fits flex min-w-0 flex-1 items-center gap-1">
            @foreach ($dock ? [] : $shop as $nav)
                @if (isset($nav['children']))
                <x-dropdown>
                    <x-slot:trigger><span class="roost-name">{{ $nav['name'] }}</span></x-slot:trigger>
                    <x-slot:content>
                        @foreach ($nav['children'] as $child)
                        <x-navigation.link :href="$child['url']" :spa="$child['spa'] ?? true">{{ $child['name'] }}</x-navigation.link>
                        @endforeach
                    </x-slot:content>
                </x-dropdown>
                @elseif (($nav['url'] ?? '') !== route('home'))
                @include('roost::parts.item')
                @endif
            @endforeach
            {{-- What finds no room in one line. shop.ts fills it, as wide as the window is. --}}
            <div class="roost-surplus" hidden>
                <x-dropdown>
                    <x-slot:trigger><span class="roost-name">{{ __('roost::shop.others') }}</span></x-slot:trigger>
                    <x-slot:content><div class="roost-surplus-list contents" wire:ignore></div></x-slot:content>
                </x-dropdown>
            </div>
        </nav>
        <livewire:components.cart />
        <livewire:components.locale-switch />
        <x-theme-toggle />
        @auth
        <livewire:components.notifications />
        @include('roost::parts.person')
        @else
        <a href="{{ route('login') }}" wire:navigate class="roost-item roost-enter-here"><span class="roost-name">{{ __('navigation.login') }}</span></a>
        @endauth
    </div>
    @php $second = $mine->isNotEmpty() && ! request()->routeIs('home', 'category.*', 'products.*', 'cart'); @endphp
    @if ($second || $dock)
    <div class="{{ $dock ? 'roost-footmenu' : 'roost-second border-t border-border' }}">
        <nav class="{{ $dock ? 'flex flex-wrap justify-center gap-1' : 'page-width flex flex-wrap gap-1 py-1' }}" aria-label="{{ $dock ? __('roost::shop.menu') : __('navigation.dashboard') }}">
            @if ($dock)
                {{-- One bar for everything: what has pages below it opens the first of them. --}}
                @foreach ($shop->concat($mine) as $nav)
                @include('roost::parts.item', ['area' => $mine->contains($nav) ? 'account' : 'main', 'nav' => isset($nav['children']) ? ['url' => $nav['children'][0]['url'] ?? route('account')] + $nav : $nav])
                @endforeach
            @else
            @foreach ($mine as $nav)
                @include('roost::parts.item', ['area' => 'account', 'nav' => array_diff_key(isset($nav['children']) ? ['url' => $nav['children'][0]['url'] ?? route('account')] + $nav : $nav, ['icon' => 1])])
            @endforeach
            @endif
        </nav>
    </div>
    @endif
</aside>
@else
<aside id="roost-menu" style="--n:{{ ($rail ? $shop : $flat)->count() + $mine->count() + 1 }}" class="roost-side sticky top-0 z-20 hidden h-dvh shrink-0 flex-col gap-3 border-e border-border bg-sidebar py-3.5 lg:flex {{ $rail ? 'roost-rail w-(--roost-rail) px-2.5' : ($one ? 'w-30 px-2.5' : 'w-sidebar px-3') }}">
    <a href="{{ route('home') }}" wire:navigate class="flex min-h-9 shrink-0 items-center text-lg font-bold text-foreground no-underline {{ $rail ? 'roost-item roost-home justify-center' : ($one ? 'justify-center text-sm' : 'px-3') }}">
        @if ($rail && ! $logo) <span aria-label="{{ $name }}">{{ mb_substr($name, 0, 1) }}</span> @else @include('roost::parts.name') @endif
    </a>
    <div class="roost-scroll -mx-1.5 flex min-h-0 flex-1 flex-col gap-4 overflow-x-hidden overflow-y-auto px-1.5 py-1">
        <nav aria-label="{{ __('roost::shop.menu') }}" class="{{ $shape }}">
            @foreach ($shop as $nav)
                @include('roost::parts.item', ['nav' => isset($nav['children']) ? ['url' => $nav['children'][0]['url']] + $nav : $nav])
            @endforeach
        </nav>
        @if ($mine->isNotEmpty())
        <nav aria-label="{{ __('navigation.dashboard') }}" class="{{ $shape }}">
            @foreach ($mine as $nav)
                @include('roost::parts.item', ['area' => 'account', 'nav' => isset($nav['children']) ? ['url' => $nav['children'][0]['url'] ?? route('account')] + $nav : $nav])
            @endforeach
        </nav>
        @endif
    </div>
    <div class="mt-auto flex shrink-0 flex-col gap-0.5 border-t border-border pt-3">
        <div class="flex flex-wrap items-center justify-center gap-1">
            <livewire:components.cart />
            <x-theme-toggle />
            @if ($rail) <div class="roost-tongue">{{ Ui::icon('languages', 'size-4') }}<livewire:components.locale-switch /></div> @else <livewire:components.locale-switch /> @endif
        </div>
        @auth @include('roost::parts.person') @else
        <a href="{{ route('login') }}" wire:navigate class="roost-item">{{ Ui::icon('log-in') }}<span class="roost-name min-w-0 flex-1 truncate">{{ __('navigation.login') }}</span></a>
        @endauth
    </div>
</aside>
@endif
<div x-data="{ open: false }" class="lg:hidden" x-on:livewire:navigated.window="open = false">
    <aside x-show="open" x-cloak class="roost-enter fixed inset-x-0 top-0 bottom-16 z-40 flex flex-col gap-5 overflow-y-auto border-border bg-sidebar p-4">
        <nav aria-label="{{ __('roost::shop.menu') }}" class="roost-tiles">
            @foreach ($flat as $nav) @include('roost::parts.item', ['nav' => $nav + ['icon' => 'ri-shopping-bag-line']]) @endforeach
        </nav>
        @if ($mine->isNotEmpty())
        <nav aria-label="{{ __('navigation.dashboard') }}" class="roost-tiles">
            @foreach ($mine as $nav) @include('roost::parts.item', ['area' => 'account', 'nav' => isset($nav['children']) ? ['url' => $nav['children'][0]['url'] ?? route('account')] + $nav : $nav]) @endforeach
        </nav>
        @endif
        <div class="mt-auto flex items-center gap-1 border-t border-border pt-3">
            <x-theme-toggle />
            <livewire:components.locale-switch />
            @auth <livewire:auth.logout /> @endauth
        </div>
    </aside>
    @php $quick = 'roost-press flex cursor-pointer flex-col items-center justify-center gap-1 text-muted-foreground no-underline transition-[color,scale] data-[status=active]:text-foreground data-[status=active]:[&_svg]:text-accent'; @endphp
    <nav aria-label="{{ __('roost::shop.quick') }}" class="fixed inset-x-0 bottom-0 z-40 grid h-16 grid-cols-4 border-t border-border bg-sidebar text-xs">
        <a href="{{ route('home') }}" wire:navigate class="{{ $quick }}" @if(request()->routeIs('home')) data-status="active" @endif>{{ Ui::icon('house', 'size-5') }} {{ __('navigation.home') }}</a>
        <a href="{{ route('cart') }}" wire:navigate class="{{ $quick }}" @if(request()->routeIs('cart')) data-status="active" @endif>{{ Ui::icon('shopping-cart', 'size-5') }} {{ __('roost::shop.cart') }}</a>
        <a href="{{ $user ? route('dashboard') : route('login') }}" wire:navigate class="{{ $quick }}" @if(request()->routeIs('dashboard')) data-status="active" @endif>{{ Ui::icon('user-round', 'size-5') }} {{ $user ? __('navigation.dashboard') : __('navigation.login') }}</a>
        <button type="button" x-bind:aria-expanded="open" x-on:click="open = ! open" class="{{ $quick }}">{{ Ui::icon('menu', 'size-5') }} {{ __('roost::shop.menu') }}</button>
    </nav>
</div>
