{{-- One service: its picture as everywhere, what can be done with it, and what its extensions show. --}}
@use('Paymenter\Extensions\Others\Roost\Ui')
@php
    $of = $service->product?->category; $plan = $service->plan; $open = $service->invoices()->where('status', 'pending')->first(); $ends = $service->cancellation && $service->status === 'active'; $changing = $service->upgrade()->where('status', 'pending')->exists();
    $facts = array_filter([
        __('services.price') => (string) $service->formattedPrice,
        __('services.billing_cycle') => $plan?->type === 'recurring' ? __('services.every_period', ['period' => $plan->billing_period > 1 ? $plan->billing_period : '', 'unit' => trans_choice(__('services.billing_cycles.'.$plan->billing_unit), $plan->billing_period)]) : null,
        __('services.renews_on') => $plan?->type === 'recurring' && $service->expires_at ? $service->expires_at->translatedFormat('j M Y') : null,
    ]);
@endphp
<div class="page-width space-y-5 py-6">
    <header class="roost-head flex flex-col justify-end p-3 sm:p-4">
        @include('roost::parts.art', ['one' => ['words' => $of?->name ?? $service->label, 'key' => 'Service'.$service->id], 'src' => $of ? Ui::picture($of) : null, 'width' => 1900, 'lazy' => false, 'class' => 'absolute inset-0'])
        <div class="roost-plate relative flex flex-wrap items-center gap-x-8 gap-y-4 px-5 py-4">
            <div class="min-w-0 flex-1 basis-60">
                <h1 class="text-2xl leading-tight font-bold break-words sm:text-3xl"><bdi>{{ $service->label }}</bdi> <button type="button" wire:click="$set('editLabel', true)" class="ms-1 inline-flex size-8 items-center justify-center align-middle text-muted-foreground hover:text-foreground" aria-label="{{ __('services.update_label') }}">{{ Ui::icon('pencil', 'size-4') }}</button></h1>
                <p class="mt-1 text-sm text-muted-foreground"><span class="roost-sign px-0" data-tone="{{ $ends ? 'waiting' : (['active' => 'running', 'pending' => 'waiting'][$service->status] ?? 'off') }}">{{ __('services.statuses.'.($ends ? 'cancellation_pending' : $service->status)) }}</span>@if ($service->label !== $service->baseLabel) <bdi class="ms-2">{{ $service->baseLabel }}</bdi>@endif</p>
            </div>
            @if ($open) <a href="{{ route('invoices.show', $open) }}" wire:navigate {{ Ui::at('Button', ['color' => 'primary', 'size' => 'small']) }}>{{ __('invoices.pay_now') }}</a> @endif
        </div>
    </header>
    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_21rem]">
        <div class="min-w-0 space-y-5">
            @if (count($views))
            <section {{ Ui::at('Card', [], 'root', 'p-6') }}>
                @if (count($views) > 1)
                <div class="mb-5 flex flex-wrap gap-2" role="tablist">@foreach ($views as $view)<button type="button" role="tab" aria-selected="{{ $view['name'] == $currentView ? 'true' : 'false' }}" wire:click="changeView('{{ $view['name'] }}')" {{ Ui::at('Button', ['color' => $view['name'] == $currentView ? 'primary' : 'grey', 'size' => 'small']) }}>{{ $view['label'] }}</button>@endforeach</div>
                @endif
                <x-loading target="changeView" />
                <div class="w-full" wire:loading.remove wire:target="changeView">{!! $extensionView !!}</div>
            </section>
            @endif
            @if ($service->cancellable || $service->upgradable || $changing || count($buttons))
            <section {{ Ui::at('Card', [], 'root', 'p-6') }}>
                <h2 class="text-lg font-bold">{{ __('services.actions') }}</h2>
                <div class="mt-4 flex flex-wrap gap-2.5">
                    @foreach ($buttons as $button)
                    @if (isset($button['function'])) <x-button.primary wire:click="goto('{{ $button['function'] }}')">{{ $button['label'] }}</x-button.primary>
                    @else <a href="{{ $button['url'] }}" @if (! empty($button['target'])) target="{{ $button['target'] }}" @endif @if (($button['target'] ?? null) === '_blank') rel="noopener noreferrer" @endif {{ Ui::at('Button', ['color' => 'primary', 'size' => 'small']) }}>{{ $button['label'] }}</a> @endif
                    @endforeach
                    @if ($service->upgradable) <a href="{{ route('services.upgrade', $service->id) }}" wire:navigate {{ Ui::at('Button', ['color' => 'grey', 'size' => 'small']) }}>{{ __('services.upgrade') }}</a>
                    @elseif ($changing) <x-button.secondary x-on:click="Alpine.store('notifications').addNotification([{ message: {{ \Illuminate\Support\Js::from(__('services.upgrade_pending')) }}, type: 'error' }])">{{ __('services.upgrade') }}</x-button.secondary> @endif
                    @if ($service->cancellable) <x-button.danger wire:click="$set('showCancel', true)" wire:loading.attr="disabled" wire:target="showCancel">{{ __('services.cancel') }}</x-button.danger> @endif
                </div>
            </section>
            @endif
        </div>
        <aside {{ Ui::at('Card', [], 'root', 'space-y-3 p-6') }}>
            <h2 class="text-lg font-bold">{{ __('services.product_details') }}</h2>
            <dl class="space-y-2 text-sm">
                @foreach ($facts as $name => $value) <div class="flex justify-between gap-4"><dt class="text-muted-foreground">{{ $name }}</dt><dd class="text-end font-medium"><bdi>{{ $value }}</bdi></dd></div> @endforeach
                @foreach ($fields as $field) <div class="flex justify-between gap-4"><dt class="text-muted-foreground">{{ $field['label'] }}</dt><dd class="min-w-0 text-end font-medium break-words"><bdi>{{ $field['text'] }}</bdi></dd></div> @endforeach
            </dl>
            <div class="text-sm">@include('services.partials.billing-agreement')</div>
        </aside>
    </div>
    @if ($editLabel)
    <x-modal :title="__('services.label_modal_title')" open="true" width="max-w-lg">
        <x-slot name="closeTrigger"><button type="button" wire:click="$set('editLabel', false)" @click="open = false" aria-label="{{ __('roost::shop.close') }}">{{ Ui::icon('x', 'size-5') }}</button></x-slot>
        <form wire:submit="updateLabel" class="space-y-4"><x-form.input :label="__('services.label')" :placeholder="__('services.label_placeholder')" wire:model="label" name="label" /><div class="flex justify-end"><x-button.primary type="submit" wire:target="updateLabel">{{ __('services.update_label') }}</x-button.primary></div></form>
    </x-modal>
    @endif
    @if ($showCancel)
    <x-modal open="true" :title="__('services.cancellation', ['service' => $service->product->name])" width="max-w-3xl">
        <livewire:services.cancel :service="$service" />
        <x-slot name="closeTrigger"><button type="button" wire:click="$set('showCancel', false)" @click="open = false" aria-label="{{ __('roost::shop.close') }}">{{ Ui::icon('x', 'size-5') }}</button></x-slot>
    </x-modal>
    @endif
</div>
