{{-- Overtake: a lane for every game. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width space-y-3 py-4">
    <header class="ove-top"><div><h1>{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.overtake')) }}</h1><p>{{ Design::get('shopText') ?: __('roost::shop.soon') }}</p></div>@php $one = $shelf[0] ?? null; @endphp<span aria-hidden="true">@if ($one) @include('roost::parts.art', ['src' => $one['hero'], 'width' => 1200, 'lazy' => false, 'class' => 'absolute inset-0 size-full object-cover']) @endif</span></header>
    <ul class="roost-lanes">
        @foreach ($shelf as $one)
        <li class="roost-lane roost-line-of" wire:key="{{ $one['key'] }}">
            <span class="roost-lane-art">@include('roost::parts.art', ['src' => $one['hero'], 'width' => 1000, 'class' => 'absolute inset-0 size-full object-cover'])</span>
            <a href="{{ $one['url'] }}" wire:navigate class="roost-row-link min-w-0 truncate font-bold text-foreground no-underline">{{ $one['name'] }}</a>
            <p class="roost-lane-facts text-muted-foreground">{{ $one['line'] }}</p>
            <b class="text-2xl tabular-nums">{{ $one['sold'] ? ($one['amount'] ?? '') : __('roost::shop.gone') }}</b>
        </li>
        @endforeach
    </ul>
</div>
