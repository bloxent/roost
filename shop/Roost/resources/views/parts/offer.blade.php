{{-- What the chosen thing is, costs, and the way in. --}}
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="roost-about-name min-w-0">
    <h2 class="leading-tight font-bold">{{ $one['name'] }}</h2>
    @if ($one['line']) <p class="mt-1.5 text-muted-foreground">{{ $one['line'] }}</p> @endif
</div>
<p class="roost-offer-price tabular-nums">@if ($one['sold'] && $one['amount']) <b>{{ $one['amount'] }}</b> <span>{{ $one['each'] }}</span> @else <span>{{ __('roost::shop.gone') }}</span> @endif</p>
<div class="roost-about-keys"><a href="{{ $one['url'] }}" wire:navigate {{ Ui::at('Button', ['size' => 'large'], 'root', 'text-center') }}>{{ __('roost::shop.choose') }}</a></div>
