{{-- Lobby: a room for every game, with its price where the players of a server stand in the panel. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width py-8">
    <header class="mb-7 flex flex-wrap items-end justify-between gap-x-12 gap-y-3"><h1 class="max-w-3xl text-5xl leading-none font-bold">{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.lobby')) }}</h1><p class="max-w-sm text-muted-foreground">{{ Design::get('shopText') ?: __('roost::shop.soon') }}</p></header>
    <ul class="roost-rooms">
        @foreach ($shelf as $one)
        <li class="roost-room roost-line-of" wire:key="{{ $one['key'] }}">
            <span class="roost-room-band relative block overflow-hidden">@include('roost::parts.art', ['src' => $one['hero'], 'width' => 900, 'class' => 'absolute inset-0 size-full object-cover'])</span>
            <div class="roost-room-in">
                <div class="min-w-0 flex-1"><a href="{{ $one['url'] }}" wire:navigate class="roost-row-link block truncate text-xl font-bold text-foreground no-underline">{{ $one['name'] }}</a>@if ($one['line']) <p class="mt-1 line-clamp-2 text-sm text-muted-foreground">{{ $one['line'] }}</p> @endif</div>
                @if ($one['sold'] && $one['amount']) <p class="roost-crowd"><b class="tabular-nums">{{ $one['amount'] }}</b><span>{{ $one['each'] }}</span></p> @endif
            </div>
            <div class="roost-room-foot"><span class="flex-1 text-sm text-muted-foreground">{{ $one['sold'] ? '' : __('roost::shop.gone') }}</span><span class="font-bold text-accent">{{ __('roost::shop.choose') }}</span></div>
        </li>
        @endforeach
    </ul>
</div>
