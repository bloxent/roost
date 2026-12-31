{{-- The panel's page of worlds, with what is sold in place of the servers: the chosen one large, all of them below. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php
    $title = str_replace(':name', $shelf[0]['name'] ?? config('app.name'), Design::get('shopTitle') ?: config('app.name'));
    $text = Design::get('shopText') ?: Ui::line(theme('home_page_text') ? Str::markdown(theme('home_page_text'), ['allow_unsafe_links' => false]) : null);
    $stage = $shelf && Design::get('stage');
@endphp
<div class="page-width py-6" x-data="{ on: 0, seen: [0], wait: null, pick(at, later) { clearTimeout(this.wait); this.wait = setTimeout(() => { if (! this.seen.includes(at)) this.seen.push(at); this.on = at }, later) } }">
    <div class="mb-5 flex flex-wrap items-baseline gap-x-3 gap-y-1">
        <h1 class="text-[1.625rem] leading-tight font-bold">{{ $title }}</h1>
        @if ($text) <p class="text-base text-muted-foreground">{{ $text }}</p> @endif
    </div>
    @if ($stage)
    <section class="roost-stage mb-(--roost-gap) flex flex-col max-lg:hidden">
        <div class="relative min-h-40 flex-1">
            @foreach ($shelf as $at => $one)
            @if ($at === 0) <div class="roost-appear absolute inset-0" x-show="on === 0">@include('roost::parts.art', ['src' => $one['hero'], 'width' => 1900, 'lazy' => false, 'class' => 'absolute inset-0'])</div>
            @else <template x-if="seen.includes({{ $at }})"><div class="roost-appear absolute inset-0" x-show="on === {{ $at }}">@include('roost::parts.art', ['src' => $one['hero'], 'width' => 1900, 'lazy' => false, 'class' => 'absolute inset-0'])</div></template> @endif
            <span class="roost-sign roost-plate absolute start-5 top-5 text-sm" data-tone="{{ $one['sold'] ? 'running' : 'off' }}" x-show="on === {{ $at }}" @if ($at) x-cloak @endif>{{ __('roost::shop.'.($one['sold'] ? 'here' : 'gone')) }}</span>
            @endforeach
        </div>
        @foreach ($shelf as $at => $one)
        <div class="roost-stage-foot relative flex items-center gap-x-8 gap-y-4 bg-card px-6 pt-4.5 pb-5 max-lg:flex-wrap" x-show="on === {{ $at }}" @if ($at) x-cloak @endif>
            <div class="min-w-0 flex-1 max-lg:basis-full">
                <h2 class="truncate text-3xl leading-tight font-bold">{{ $one['name'] }}</h2>
                <p class="mt-1 truncate text-sm text-muted-foreground">@if ($one['price']) <b class="font-medium text-accent tabular-nums">{{ $one['price'] }}</b> @endif @if ($one['line']) <span class="ps-3">{{ $one['line'] }}</span> @endif</p>
            </div>
            @if ($one['facts']) @include('roost::parts.facts', ['facts' => $one['facts'], 'large' => true, 'class' => 'w-lg max-w-[42%] gap-6 max-xl:hidden']) @endif
            <a href="{{ $one['url'] }}" wire:navigate class="roost-key" data-shape="square" data-tone="main">{{ Ui::icon('shopping-cart', 'size-5') }} {{ __('roost::shop.start') }}</a>
        </div>
        @endforeach
    </section>
    @endif
    @include('roost::parts.tiles', ['rows' => $shelf, 'picks' => (bool) $stage])
</div>
