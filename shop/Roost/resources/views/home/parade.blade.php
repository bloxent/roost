{{-- Parade: a colour for each thing, the price as large as a poster. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width pb-8">
    <header class="par-head"><h1>{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.parade')) }}</h1><p>{{ Design::get('shopText') ?: __('roost::shop.soon') }}</p></header>
    <div class="par-row">
        @foreach ($shelf as $one)
        <a href="{{ $one['url'] }}" wire:navigate>
            <span class="par-top">@if ($one['logo']) <img src="{{ $one['logo'] }}" alt="{{ $one['name'] }}"> @else <b>{{ $one['name'] }}</b> @endif</span>
            @if ($one['line']) <span class="par-line">{{ $one['line'] }}</span> @endif
            <span class="par-price">
                @if ($one['amount']) <b class="tabular-nums">{{ $one['amount'] }}</b> <span>{{ $one['each'] }}</span> @elseif (! $one['sold']) <span>{{ __('roost::shop.gone') }}</span> @endif
            </span>
        </a>
        @endforeach
    </div>
</div>
