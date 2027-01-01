{{-- Trail: a path goes from place to place, every offer is a stop on it. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width pt-6 pb-10">
    <header class="tra-head"><h1>{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.trail')) }}</h1><p>{{ Design::get('shopText') ?: __('roost::shop.soon') }}</p></header>
    <ol class="roost-trail">
        @foreach ($shelf as $at => $one)
        <li wire:key="{{ $one['key'] }}" class="roost-stop"><div class="roost-stop-box roost-line-of">
            <span class="roost-stop-art">@include('roost::parts.art', ['src' => $one['hero'], 'width' => 640, 'lazy' => $at > 3, 'class' => 'absolute inset-0 size-full object-cover'])</span>
            <div class="roost-stop-in">
                <a href="{{ $one['url'] }}" wire:navigate class="roost-row-link block font-bold text-foreground no-underline">{{ $one['name'] }}</a>
                @if ($one['line']) <p class="text-sm text-muted-foreground"><bdi>{{ $one['line'] }}</bdi></p> @endif
                <p class="roost-offer-price tabular-nums">@if ($one['sold'] && $one['amount']) <b>{{ $one['amount'] }}</b> <span>{{ $one['each'] }}</span> @else <span>{{ __('roost::shop.gone') }}</span> @endif</p>
            </div>
        </div></li>
        @endforeach
    </ol>
</div>
