@use('Paymenter\Extensions\Others\Roost\Ui')
<x-modal :title="config('settings.invoice_proforma', false) ? __('invoices.payment_for_proforma_invoice', ['id' => $invoice->id]) : __('invoices.payment_for_invoice', ['number' => $invoice->number ?: $invoice->id])" open width="max-w-xl">
    <x-slot name="closeTrigger"><button type="button" @if ($this->pay) wire:confirm="{{ __('roost::shop.sure') }}" @endif wire:click="exitPay" class="roost-press cursor-pointer text-muted-foreground hover:text-foreground" aria-label="{{ __('roost::shop.close') }}">{{ Ui::icon('x', 'size-5') }}</button></x-slot>
    <p class="text-muted-foreground">{{ __('invoices.amount_due', ['amount' => $invoice->formattedRemaining]) }}</p>
    <div class="mt-5">@if ($this->pay) {{ $this->pay }} @else @include('invoices.partials.payment-options') @endif</div>
</x-modal>
