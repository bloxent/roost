@use('Paymenter\Extensions\Others\Roost\App')
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Own')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php
    $locale = str_replace('_', '-', app()->getLocale());
    $name = config('app.name', 'Paymenter');
    $enter = request()->routeIs('login', 'register', '2fa', 'password.*', 'verification.*');
    $top = in_array(Design::get('menu'), ['top', 'dock'], true);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" @if(in_array(app()->getLocale(), config('app.rtl_locales'))) dir="rtl" @endif class="{{ Design::get('firstLook') }}" data-theme="roost" data-side="shop" data-roost-page="{{ Own::page() }}" data-first="{{ Design::get('firstLook') }}" {{ Ui::attributes(Design::attributes()) }}>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? "$title · $name" : $name }}</title>
    {{-- Light or dark, before anything is painted. --}}
    <script data-navigate-once>(function(r){var k=(localStorage.getItem('theme_mode')||'').replace(/"/g,'')||'{{ Design::get('firstLook') }}';var d=k==='dark'||(k==='system'&&matchMedia('(prefers-color-scheme: dark)').matches);r.classList.toggle('dark',d);r.classList.toggle('light',!d)})(document.documentElement)</script>
    @livewireStyles
    <link rel="stylesheet" href="{{ Ui::asset('shop.css') }}" data-navigate-track>
    {{-- Paymenter's own script: Livewire, Alpine, notices, questions. --}}
    @vite(['themes/default/js/app.js'], 'default')
    <script type="module" src="{{ Ui::asset('shop.js') }}" data-navigate-once></script>
    @if (config('settings.favicon'))
    <link rel="icon" href="{{ Storage::url(config('settings.favicon')) }}">
    @endif
    @if (App::$on)
    <link rel="manifest" href="{{ route('roost.app') }}" crossorigin="use-credentials">
    <link rel="apple-touch-icon" href="{{ App::picture()[0] }}">
    <meta name="theme-color" content="{{ App::colour('Background') }}" data-dark="{{ App::colour('Background', true) }}" data-light="{{ App::colour('Background', false) }}">
    @endif
    @isset($title)
    <meta content="{{ "$name - $title" }}" property="og:title">
    @endisset
    @isset($description)
    <meta content="{{ $description }}" property="og:description">
    <meta content="{{ $description }}" name="description">
    @endisset
    @isset($image)
    <meta content="{{ $image }}" property="og:image">
    @endisset
    {!! hook('head') !!}
</head>
<body class="min-h-dvh bg-background font-sans text-foreground antialiased" x-data>
    {{-- In the body, because Livewire keeps every <style> of the head when somebody goes on: colours of two designs would be mixed. --}}
    <style id="theme-settings">{!! Design::style() !!}</style>
    {{ Own::style() }}
    <script type="application/json" id="roost-words" data-page="{{ Own::page() }}">{!! json_encode(Own::words(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
    @if (request()->user()?->hasPermission('admin.extensions.update'))
    {{-- Read only inside Loupe. --}}
    <script type="application/json" id="roost-loupe" data-src="{{ Ui::asset('loupe/preview.js') }}" data-css="{{ Ui::asset('loupe/loupe.css') }}">{!! json_encode(\Paymenter\Extensions\Others\Roost\Loupe::given(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
    {!! hook('body') !!}
    @if ($enter)
        @include('roost::parts.enter')
    @else
    <div class="roost roost-frame flex min-h-dvh {{ $top ? 'flex-col' : 'max-lg:flex-col' }}" data-page="{{ str_replace('.', '-', (string) request()->route()?->getName()) }}">
        <div class="roost-back" aria-hidden="true"></div>
        @include('roost::parts.menu', ['top' => $top, 'name' => $name])
        <div class="flex min-w-0 flex-1 flex-col max-lg:pb-16">
            <main class="flex-1">
                @if ($blocks = Own::blocks())
                <div class="roost-around page-width"><div class="@container"><div class="roost-board" data-board="{{ Own::page() }}">
                    @foreach ($blocks as $block)
                    <div class="roost-cell" data-id="{{ $block['id'] }}" data-kind="{{ $block['kind'] }}" data-span="{{ $block['w'] <= 3 ? 's' : 'l' }}" @if (in_array($block['kind'], ['page', 'text'], true)) data-auto @endif style="--w:{{ $block['w'] }};--m:{{ $block['w'] < 6 ? 4 : ($block['w'] < 7 ? 6 : ($block['w'] < 10 ? 8 : 12)) }};--h:{{ $block['h'] ?: 8 }}">
                        @if ($block['kind'] === 'page') <div class="flow-root"><div class="roost-inside contents">@include('roost::parts.mine')</div></div> @else @include('roost::parts.block') @endif
                    </div>
                    @endforeach
                </div></div></div>
                @else
                <div class="roost-inside contents">@include('roost::parts.mine')</div>
                @endif
            </main>
            @include('roost::parts.foot')
        </div>
    </div>
    @endif
    <x-notification />
    <x-confirmation />
    <x-impersonating />
    @livewireScriptConfig
    {!! hook('footer') !!}
</body>
</html>
