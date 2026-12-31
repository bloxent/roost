{{-- What somebody is about to order, and what it costs. --}}
@use('App\Classes\Settings')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php $items = Cart::items(); @endphp
<div class="page-width space-y-5 py-6">
    <h1 class="text-[1.625rem] leading-tight font-bold">{{ __('roost::shop.page.cart') }}</h1>
    @if ($items->isEmpty())
    @include('roost::parts.none', ['words' => __('product.empty_cart')])
    <a href="{{ route('home') }}" wire:navigate {{ Ui::at('Button', ['color' => 'primary', 'size' => 'small'], 'root', 'no-underline') }}>{{ __('roost::shop.page.shop') }}</a>
    @else
    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_21rem]">
        <ul class="roost-rows">
            @foreach ($items as $item)
            @php $of = $item->product->category; @endphp
            <li wire:key="item-{{ $item->id }}" class="roost-ware">
                <span class="roost-ware-art">@include('roost::parts.art', ['one' => ['words' => $of?->name ?? $item->product->name, 'key' => 'Product'.$item->product->id], 'src' => $of ? Ui::picture($of) : null, 'width' => 400, 'class' => 'absolute inset-0 size-full object-cover'])</span>
                <div class="min-w-0 flex-[1_1_12rem]">
                    <h2 class="text-lg leading-tight font-bold break-words"><bdi>{{ $item->product->name }}</bdi></h2>
                    @if (count($item->config_options)) <p class="mt-1 text-sm text-muted-foreground">@foreach ($item->config_options as $option)<span class="block"><bdi>{{ $option['option_name'] }}: {{ $option['value_name'] }}</bdi></span>@endforeach</p> @endif
                </div>
                <div class="flex flex-[0_1_auto] flex-wrap items-center gap-2.5">
                    @if ($item->product->allow_quantity == 'combined')
                    <span class="flex items-center gap-1">
                        <x-button.secondary wire:click="updateQuantity({{ $item->id }}, {{ $item->quantity - 1 }})" wire:loading.attr="disabled" aria-label="{{ __('roost::shop.fewer') }}">{{ Ui::icon('minus', 'size-4') }}</x-button.secondary>
                        <span class="min-w-8 text-center font-semibold tabular-nums" aria-live="polite">{{ $item->quantity }}</span>
                        <x-button.secondary wire:click="updateQuantity({{ $item->id }}, {{ $item->quantity + 1 }})" wire:loading.attr="disabled" aria-label="{{ __('roost::shop.another') }}">{{ Ui::icon('plus', 'size-4') }}</x-button.secondary>
                    </span>
                    @endif
                    @if ($item->product->plans->count() > 1 || $item->product->configOptions->isNotEmpty() || ! empty($item->checkout_config))
                    <a href="{{ route('products.checkout', [$of, $item->product, 'edit' => $item->id]) }}" wire:navigate {{ Ui::at('Button', ['color' => 'grey', 'size' => 'small'], 'root', 'no-underline') }}>{{ __('product.edit') }}</a>
                    @endif
                    <x-button.secondary wire:click="removeProduct({{ $item->id }})" wire:loading.attr="disabled" wire:target="removeProduct({{ $item->id }})">{{ __('product.remove') }}</x-button.secondary>
                </div>
                <p class="ms-auto text-end text-lg font-bold tabular-nums"><bdi>{{ $item->price->format($item->price->total * $item->quantity) }}</bdi>@if ($item->quantity > 1)<span class="block text-sm font-normal text-muted-foreground"><bdi>{{ __('product.each', ['price' => $item->price]) }}</bdi></span>@endif</p>
            </li>
            @endforeach
        </ul>
        <aside {{ Ui::at('Card', [], 'root', 'space-y-5 p-6') }}>
            <h2 class="text-lg font-bold">{{ __('product.order_summary') }}</h2>
            @if ($coupon)
            <div class="flex items-center justify-between gap-3"><span class="min-w-0 truncate text-sm">{{ __('product.coupon') }} <bdi class="font-semibold">{{ $coupon->code }}</bdi></span><x-button.secondary wire:click="removeCoupon" wire:loading.attr="disabled" wire:target="removeCoupon">{{ __('product.remove') }}</x-button.secondary></div>
            @else
            <form wire:submit="applyCoupon" class="flex items-end gap-2"><x-form.input wire:model="coupon" name="coupon" :label="__('product.coupon')" autocomplete="off" /><x-button.secondary type="submit" class="mb-0.5" wire:loading.attr="disabled" wire:target="applyCoupon">{{ __('product.apply') }}</x-button.secondary></form>
            @endif
            <dl class="space-y-2 border-t border-border pt-5">
                @if ($total->tax > 0)
                @include('roost::parts.sum', ['name' => __('invoices.subtotal'), 'value' => $total->format($total->subtotal), 'big' => false])
                @include('roost::parts.sum', ['name' => Settings::tax()->name.' ('.Settings::tax()->rate.'%)', 'value' => $total->format($total->tax), 'big' => false])
                @endif
                @include('roost::parts.sum', ['name' => __('invoices.total'), 'value' => $total->format($total->total), 'big' => true])
            </dl>
            @if (config('settings.tos'))
            <x-form.checkbox wire:model="tos" name="tos">{{ __('product.tos') }} <a href="{{ config('settings.tos') }}" target="_blank" rel="noopener" class="text-accent underline underline-offset-4">{{ __('product.tos_link') }}</a></x-form.checkbox>
            @endif
            <x-button.primary wire:click="checkout" class="w-full" wire:loading.attr="disabled" wire:target="checkout">{{ __('product.checkout') }}</x-button.primary>
        </aside>
    </div>
    @endif
</div>
