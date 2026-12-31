@use('App\Enums\InvoiceTransactionStatus')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php $close = 'roost-press cursor-pointer text-muted-foreground hover:text-foreground'; @endphp
<div class="page-width space-y-5 py-6">
    @if ($setupModalVisible)
    <x-modal :title="__('account.add_payment_method')" open="true" width="max-w-lg">
        <x-slot name="closeTrigger"><button type="button" wire:click="$set('setupModalVisible', false)" class="{{ $close }}" aria-label="{{ __('roost::shop.close') }}">{{ Ui::icon('x', 'size-5') }}</button></x-slot>
        <div class="space-y-5">
            @if (count($this->gateways) > 1)
            <x-form.select name="gateway" :label="__('account.input.payment_gateway')" wire:model.live="gateway" required>@foreach ($this->gateways as $one)<option value="{{ $one->id }}">{{ $one->name }}</option>@endforeach</x-form.select>
            @elseif (count($this->gateways) === 0) <p class="text-sm text-destructive">{{ __('account.no_payment_gateways_available') }}</p> @endif
            <x-button.primary class="w-full" wire:click="createBillingAgreement" wire:loading.attr="disabled" wire:target="createBillingAgreement">{{ __('account.setup_payment_method') }}</x-button.primary>
        </div>
        @if ($this->setup)
        <x-modal :title="__('account.setup_payment_method')" open width="max-w-lg">
            {{ $this->setup }}
            <x-slot name="closeTrigger"><button type="button" wire:confirm="{{ __('roost::shop.sure') }}" wire:click="cancelSetup" wire:loading.attr="disabled" wire:target="cancelSetup" class="{{ $close }}" aria-label="{{ __('roost::shop.close') }}">{{ Ui::icon('x', 'size-5') }}</button></x-slot>
        </x-modal>
        @endif
    </x-modal>
    @endif
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-navigation.breadcrumb />
        @if (count($this->gateways) > 0) <x-button.primary wire:click="$set('setupModalVisible', true)" wire:loading.attr="disabled" wire:target="setupModalVisible">{{ __('account.add_payment_method') }}</x-button.primary> @endif
    </div>
    @if (count($billingAgreements))
    <ul class="roost-rows">
        @foreach ($billingAgreements as $one)
        <li class="roost-ware" wire:key="way-{{ $one->ulid }}">
            @include('roost::parts.kind', ['kind' => $one->type])
            <p class="min-w-0 flex-[1_1_12rem]"><bdi class="block truncate font-semibold">{{ $one->name }}</bdi><span class="text-sm text-muted-foreground"><bdi>{{ implode(' · ', array_filter([$one->gateway?->name, $one->expiry ? __('account.expires', ['date' => \Illuminate\Support\Carbon::parse($one->expiry)->format('m/Y')]) : null, ($used = $one->services()->count()) ? __('account.services_linked', ['count' => $used]) : null])) }}</bdi></span></p>
            <x-button.secondary x-on:click="$store.confirmation.confirm({ title: {{ Js::from(__('account.remove_payment_method')) }}, message: {{ Js::from(__('account.remove_payment_method_confirm', ['name' => $one->name])) }}, confirmText: {{ Js::from(__('account.confirm')) }}, cancelText: {{ Js::from(__('account.cancel')) }}, callback: () => $wire.removePaymentMethod('{{ $one->ulid }}') })">{{ __('product.remove') }}</x-button.secondary>
        </li>
        @endforeach
    </ul>
    @else @include('roost::parts.none', ['words' => __('account.no_saved_payment_methods')]) @endif
    @if (count($transactions))
    <h2 class="pt-3 text-lg font-bold">{{ __('account.recent_transactions') }}</h2>
    <div class="roost-rows">
        @foreach ($transactions as $one)
        @php $state = $one->status->value ?? $one->status; @endphp
        @include('roost::parts.line', ['to' => route('invoices.show', $one->invoice), 'name' => $one->is_credit_transaction ? __('invoices.paid_with_credits') : ($one->gateway?->name ?? '#'.$one->id), 'words' => [$one->created_at->translatedFormat('j M Y'), $one->transaction_id], 'amount' => (string) $one->formattedAmount, 'state' => [['succeeded' => 'running', 'processing' => 'waiting'][$state] ?? 'off', __("invoices.transaction_statuses.$state")]])
        @endforeach
    </div>
    {{ $transactions->links() }}
    @endif
</div>
