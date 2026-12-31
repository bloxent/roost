{{-- Saga: an open book. The names on one page, the place itself on the other. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width py-5">
    <div class="sag-book" x-data="{ on: 0 }">
        <div class="sag-left">
            <h1>{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.saga')) }}</h1><p>{{ Design::get('shopText') ?: __('roost::shop.soon') }}</p>
            <ul>@foreach ($shelf as $at => $one)<li wire:key="{{ $one['key'] }}"><a href="{{ $one['url'] }}" wire:navigate x-on:mouseenter.debounce.90ms="on = {{ $at }}" x-on:focus="on = {{ $at }}" x-bind:data-on="on === {{ $at }}"><strong>{{ $one['name'] }}</strong><span class="tabular-nums">{{ $one['sold'] ? ($one['price'] ?? '') : __('roost::shop.gone') }}</span></a></li>@endforeach</ul>
        </div>
        <div class="sag-right">
            @foreach ($shelf as $at => $one)
            <section aria-label="{{ $one['name'] }}" x-show="on === {{ $at }}" @if ($at) x-cloak @endif><span class="roost-picture relative block overflow-hidden">@include('roost::parts.art', ['src' => $one['hero'], 'width' => 1200, 'lazy' => $at > 0, 'class' => 'absolute inset-0 size-full object-cover'])</span>@include('roost::parts.offer')</section>
            @endforeach
        </div>
    </div>
</div>
