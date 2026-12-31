{{-- Coin-op: one screen, and the list with the prices below it. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width py-6" x-data="{ on: 0 }">
    <div class="coi-screen" aria-hidden="true">@foreach ($shelf as $at => $one)<span x-show="on === {{ $at }}" @if ($at) x-cloak @endif>@include('roost::parts.art', ['src' => $one['hero'], 'width' => 1900, 'lazy' => $at > 0, 'class' => 'absolute inset-0 size-full object-cover'])</span>@endforeach</div>
    <header class="coi-insert"><h1>{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.coinop')) }}</h1><p class="text-muted-foreground">{{ Design::get('shopText') ?: __('roost::shop.soon') }}</p></header>
    <ul class="coi-list">
        @foreach ($shelf as $at => $one)
        <li wire:key="{{ $one['key'] }}" data-on="{{ $at === 0 ? 'true' : 'false' }}" x-bind:data-on="on === {{ $at }}"><a href="{{ $one['url'] }}" wire:navigate x-on:mouseenter.debounce.90ms="on = {{ $at }}" x-on:focus="on = {{ $at }}"><span class="roost-picture relative block overflow-hidden">@include('roost::parts.art', ['src' => $one['wide'], 'width' => 400, 'class' => 'absolute inset-0 size-full object-cover'])</span><strong>{{ $one['name'] }}</strong><span class="truncate text-muted-foreground">{{ $one['line'] }}</span><b class="tabular-nums">{{ $one['sold'] ? ($one['amount'] ?? '') : __('roost::shop.gone') }}</b></a></li>
        @endforeach
    </ul>
</div>
