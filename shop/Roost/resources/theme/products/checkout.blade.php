{{-- The questions before something goes into the cart. --}}
@use('App\Classes\Settings')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php $plans = $product->availablePlans(); $more = $this->getCheckoutConfig(); @endphp
<div class="page-width space-y-5 py-6">
    <h1 class="text-[1.625rem] leading-tight font-bold break-words"><bdi>{{ $product->name }}</bdi></h1>
    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_21rem]">
        <div class="min-w-0 space-y-5">
            @if ($product->image || trim(strip_tags((string) $product->description)) !== '')
            <section {{ Ui::at('Card', [], 'root', 'flex flex-wrap items-start gap-5 p-6') }}>
                @if ($product->image) <img src="{{ Storage::url($product->image) }}" alt="" class="max-h-40 max-w-40 rounded-lg object-cover"> @endif
                <div class="prose min-w-0 flex-[1_1_14rem]">{!! $product->description !!}</div>
            </section>
            @endif
            @if ($plans->count() > 1 || $product->configOptions->isNotEmpty() || count($more))
            <section {{ Ui::at('Card', [], 'root', 'space-y-5 p-6') }}>
                @if ($plans->count() > 1)
                <fieldset>
                    <legend class="mb-1.5 text-sm font-medium">{{ __('general.select_plan') }}</legend>
                    <div class="grid gap-2.5 sm:grid-cols-2">
                        @foreach ($plans as $one)
                        <label class="roost-choose"><input type="radio" class="sr-only" name="plan_id" value="{{ $one->id }}" wire:model.live="plan_id"><span class="min-w-0 flex-1 font-semibold break-words"><bdi>{{ $one->name }}</bdi></span><span class="shrink-0 text-end text-sm tabular-nums"><bdi class="font-semibold">{{ $one->price()->formatted->price }}</bdi>@if ($one->price()->has_setup_fee)<bdi class="block text-muted-foreground">+ {{ $one->price()->formatted->setup_fee }} {{ __('product.setup_fee') }}</bdi>@endif</span></label>
                        @endforeach
                    </div>
                </fieldset>
                @endif
                @include('roost::parts.options', ['options' => $product->configOptions, 'plan' => $plan])
                @foreach ($more as $option)
                @php $option = (object) $option; @endphp
                @include('roost::parts.option', ['config' => $option, 'name' => 'checkoutConfig.'.$option->name, 'plan' => null, 'priced' => false, 'list' => array_map(fn ($words) => [$words, null], (array) ($option->options ?? []))])
                @endforeach
            </section>
            @endif
        </div>
        <aside {{ Ui::at('Card', [], 'root', 'space-y-5 p-6 lg:sticky lg:top-6') }}>
            <h2 class="text-lg font-bold">{{ __('product.order_summary') }}</h2>
            <dl class="space-y-2">
                @if ($total->total_tax > 0)
                @include('roost::parts.sum', ['name' => __('invoices.subtotal'), 'value' => $total->format($total->subtotal), 'big' => false])
                @include('roost::parts.sum', ['name' => Settings::tax()->name.' ('.Settings::tax()->rate.'%)', 'value' => $total->formatted->total_tax, 'big' => false])
                @endif
                @include('roost::parts.sum', ['name' => __('product.total_today'), 'value' => (string) $total, 'big' => true])
                @if ($total->setup_fee > 0 && $plan->type == 'recurring')
                @include('roost::parts.sum', ['name' => __('product.then_after_x', ['time' => $plan->billing_period.' '.trans_choice(__('services.billing_cycles.'.$plan->billing_unit), $plan->billing_period)]), 'value' => $total->format($total->price), 'big' => false])
                @endif
            </dl>
            @if (($product->stock > 0 || ! $product->stock) && $product->price()->available)
            <x-button.primary wire:click="checkout" class="w-full" wire:loading.attr="disabled" wire:target="checkout">{{ __('product.checkout') }}</x-button.primary>
            @else <p class="text-sm text-muted-foreground">{{ __('roost::shop.gone') }}</p> @endif
        </aside>
    </div>
</div>
