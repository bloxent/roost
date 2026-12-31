@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="contents">
@if ($cartCount > 0)
<a href="{{ route('cart') }}" wire:navigate class="roost-item" aria-label="{{ __('roost::shop.cart') }}: {{ $cartCount }}">{{ Ui::icon('shopping-cart') }}<span class="font-bold text-accent tabular-nums">{{ $cartCount }}</span></a>
@endif
</div>
