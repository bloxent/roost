{{-- Homestead: one calm column. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width py-10">
    <header class="mb-8 text-center"><h1 class="text-4xl leading-tight font-bold text-balance">{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.homestead')) }}</h1><p class="mt-2 text-lg text-muted-foreground">{{ Design::get('shopText') ?: __('roost::shop.soon') }}</p></header>
    <ul class="roost-column">
        @foreach ($shelf as $one)
        <li class="roost-entry roost-line-of" wire:key="{{ $one['key'] }}">
            <span class="roost-entry-picture roost-picture relative block shrink-0 overflow-hidden">@include('roost::parts.art', ['src' => $one['wide'], 'class' => 'absolute inset-0 size-full object-cover'])</span>
            <div class="min-w-0 flex-[1_1_12rem]"><a href="{{ $one['url'] }}" wire:navigate class="roost-row-link block text-xl font-bold text-foreground no-underline">{{ $one['name'] }}</a>@if ($one['line']) <p class="mt-1 text-sm text-muted-foreground">{{ $one['line'] }}</p> @endif</div>
            <p class="text-lg font-bold tabular-nums">{{ $one['sold'] ? ($one['price'] ?? '') : __('roost::shop.gone') }}</p>
        </li>
        @endforeach
    </ul>
</div>
