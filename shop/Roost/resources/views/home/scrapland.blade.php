{{-- Scrapland: a wall of pictures from edge to edge. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width">
    <header class="scr-top"><h1>{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.scrapland')) }}</h1><p>{{ Design::get('shopText') ?: __('roost::shop.soon') }}</p></header>
    <ul class="roost-wall roost-bleed">
        @foreach ($shelf as $one)
        <li class="roost-brick roost-line-of" wire:key="{{ $one['key'] }}">
            <span class="roost-brick-art">@include('roost::parts.art', ['src' => $one['hero'], 'width' => 1000, 'class' => 'absolute inset-0 size-full object-cover'])</span>
            <div class="roost-brick-foot"><a href="{{ $one['url'] }}" wire:navigate class="roost-row-link min-w-0 flex-1 truncate font-bold text-foreground no-underline">{{ $one['name'] }}</a><b class="text-xl text-accent tabular-nums">{{ $one['sold'] ? ($one['amount'] ?? '') : __('roost::shop.gone') }}</b></div>
        </li>
        @endforeach
    </ul>
</div>
