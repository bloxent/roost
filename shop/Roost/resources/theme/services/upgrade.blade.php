@use('Paymenter\Extensions\Others\Roost\Ui')
@php
    $old = $service->product; $plan = $service->plan;
    $cost = fn ($product) => $plan->type === 'recurring'
        ? __('services.price_every_period', ['price' => $product->price(null, $plan->billing_period, $plan->billing_unit, $service->currency_code), 'period' => $plan->billing_period > 1 ? $plan->billing_period : '', 'unit' => trans_choice(__('services.billing_cycles.'.$plan->billing_unit), $plan->billing_period)])
        : __('services.price_one_time', ['price' => $product->price(null, null, null, $service->currency_code)]);
    $asks = $upgradeProduct && $step == 1 && $upgradeProduct->upgradableConfigOptions()->count() > 0;
@endphp
<div class="page-width space-y-5 py-6">
    <div>
        <h1 class="text-[1.625rem] leading-tight font-bold break-words">{{ __('services.upgrade_service', ['service' => $old->name]) }}</h1>
        <p class="mt-1 text-muted-foreground">{{ $step == 1 ? __('services.upgrade_choose_product') : __('services.upgrade_choose_config') }}</p>
    </div>
    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_21rem]">
        @if ($step == 1)
        <div class="grid min-w-0 gap-4 sm:grid-cols-2" role="radiogroup" aria-label="{{ __('services.upgrade_choose_product') }}">
            @foreach (collect([$old])->concat($service->productUpgrades()) as $one)
            <label class="roost-choose flex-col items-stretch p-5" wire:key="to-{{ $one->id }}">
                <input type="radio" name="upgrade" value="{{ $one->id }}" wire:model.live="upgrade" class="sr-only">
                <span class="flex flex-wrap items-baseline justify-between gap-x-3"><span class="text-lg font-bold break-words"><bdi>{{ $one->name }}</bdi></span>@if ($one->is($old))<span class="text-sm text-muted-foreground">{{ __('services.current_plan') }}</span>@endif</span>
                <span class="font-semibold tabular-nums"><bdi>{{ $cost($one) }}</bdi></span>
                @if (trim(strip_tags((string) $one->description)) !== '') <span class="prose mt-1 block text-sm text-muted-foreground">{!! $one->description !!}</span> @endif
            </label>
            @endforeach
        </div>
        @else
        <section {{ Ui::at('Card', [], 'root', 'min-w-0 space-y-5 p-6') }}>@include('roost::parts.options', ['options' => $upgradeProduct->upgradableConfigOptions, 'plan' => $plan])</section>
        @endif
        <aside {{ Ui::at('Card', [], 'root', 'space-y-5 p-6 lg:sticky lg:top-6') }}>
            <h2 class="text-lg font-bold">{{ __('services.upgrade_summary') }}</h2>
            <dl class="space-y-2">
                @include('roost::parts.sum', ['name' => __('services.current_plan'), 'value' => $old->name, 'big' => false])
                @if ($upgrade != $old->id) @include('roost::parts.sum', ['name' => __('services.new_plan'), 'value' => $upgradeProduct?->name ?? __('general.select_plan'), 'big' => false]) @endif
                @include('roost::parts.sum', ['name' => __('services.total_today'), 'value' => (string) $this->totalToday(), 'big' => true])
            </dl>
            <x-button.primary class="w-full" wire:click="{{ $asks ? 'nextStep' : 'doUpgrade' }}" wire:loading.attr="disabled">{{ $asks ? __('services.next_step') : __('services.upgrade') }}</x-button.primary>
        </aside>
    </div>
</div>
