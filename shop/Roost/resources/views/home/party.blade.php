{{-- Party: the chosen game jumps out of the row. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width pb-8" x-data="{ on: 0 }">
    <header class="par-title"><h1>{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.party')) }}</h1></header>
    <div class="roost-shelf">
        <ul class="roost-covers">
            @foreach ($shelf as $at => $one)
            <li wire:key="{{ $one['key'] }}" data-on="{{ $at === 0 ? 'true' : 'false' }}" x-bind:data-on="on === {{ $at }}">
                <a href="{{ $one['url'] }}" wire:navigate class="roost-thing roost-cover" aria-label="{{ $one['name'] }}" x-on:mouseenter.debounce.120ms="on = {{ $at }}" x-on:focus="on = {{ $at }}">@include('roost::parts.art', ['src' => $one['tall'], 'width' => 400, 'class' => 'absolute inset-0 size-full object-cover'])</a>
                <span class="roost-thing-name block truncate text-sm" aria-hidden="true">{{ $one['name'] }}</span>
            </li>
            @endforeach
        </ul>
        @foreach ($shelf as $at => $one)
        <section class="roost-about" aria-label="{{ $one['name'] }}" x-show="on === {{ $at }}" @if ($at) x-cloak @endif>@include('roost::parts.offer')</section>
        @endforeach
    </div>
</div>
