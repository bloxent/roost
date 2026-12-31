{{-- Orbit: the window is one picture, the others wait below as stills. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width" x-data="{ on: 0 }">
    <h1 class="sr-only">{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.orbit')) }}</h1>
    <div class="roost-cinema roost-bleed">
        <span class="roost-cinema-art">@foreach ($shelf as $at => $one)<span x-show="on === {{ $at }}" x-transition.opacity.duration.300ms @if ($at) x-cloak @endif>@include('roost::parts.art', ['src' => $one['hero'], 'width' => 1900, 'lazy' => $at > 0, 'class' => 'absolute inset-0 size-full object-cover'])</span>@endforeach</span>
        <div class="roost-cinema-about">
            <p class="text-lg font-semibold">{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.orbit')) }}</p>
            @foreach ($shelf as $at => $one)
            <section class="grid gap-4" aria-label="{{ $one['name'] }}" x-show="on === {{ $at }}" @if ($at) x-cloak @endif>@include('roost::parts.offer')</section>
            @endforeach
        </div>
        <ul class="roost-stills">
            @foreach ($shelf as $at => $one)
            <li wire:key="{{ $one['key'] }}" data-on="{{ $at === 0 ? 'true' : 'false' }}" x-bind:data-on="on === {{ $at }}"><a href="{{ $one['url'] }}" wire:navigate class="roost-thing roost-still" aria-label="{{ $one['name'] }}" x-on:mouseenter.debounce.90ms="on = {{ $at }}" x-on:focus="on = {{ $at }}">@include('roost::parts.art', ['src' => $one['wide'], 'width' => 400, 'class' => 'absolute inset-0 size-full object-cover'])</a><span class="roost-thing-name block truncate text-sm" aria-hidden="true">{{ $one['name'] }}</span></li>
            @endforeach
        </ul>
    </div>
</div>
