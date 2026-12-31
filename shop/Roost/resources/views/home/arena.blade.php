{{-- Arena: slices over the whole window. The one somebody is on opens. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width" x-data="{ on: 0 }">
    <header class="are-head"><h1>{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.arena')) }}</h1><p class="text-muted-foreground">{{ Design::get('shopText') ?: __('roost::shop.soon') }}</p></header>
    <ul class="roost-slices roost-bleed">
        @foreach ($shelf as $at => $one)
        <li class="roost-slice" wire:key="{{ $one['key'] }}" data-on="{{ $at === 0 ? 'true' : 'false' }}" x-bind:data-on="on === {{ $at }}" x-on:mouseenter.debounce.90ms="on = {{ $at }}">
            @include('roost::parts.art', ['src' => $one['hero'], 'width' => 1000, 'class' => 'roost-slice-art'])
            <a href="{{ $one['url'] }}" wire:navigate class="roost-slice-name" x-on:focus="on = {{ $at }}"><span class="truncate text-sm text-muted-foreground tabular-nums">{{ $one['sold'] ? ($one['amount'] ?? '') : __('roost::shop.gone') }}</span><strong class="truncate">{{ $one['name'] }}</strong></a>
            <section class="roost-about" x-show="on === {{ $at }}" @if ($at) x-cloak @endif>@include('roost::parts.offer')</section>
        </li>
        @endforeach
    </ul>
</div>
