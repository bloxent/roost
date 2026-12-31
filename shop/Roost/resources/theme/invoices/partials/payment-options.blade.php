{{-- How to pay. What is chosen has a border in the colour of the shop. --}}
@use('Paymenter\Extensions\Others\Roost\Ui')
@php
    $credit = Auth::user()->credits()->where('currency_code', $invoice->currency_code)->where('amount', '>', 0)->first();
    if ($invoice->items()->where('reference_type', App\Models\Credit::class)->exists()) $credit = null;
    $kept = $this->savedPaymentMethods; $ways = $this->gateways ?: [];
@endphp
<div class="space-y-5">
    <div class="space-y-2.5" role="radiogroup" aria-label="{{ __('product.payment_method') }}" wire:loading.class="opacity-60 pointer-events-none" wire:target="selectedMethod,processPayment">
        @if ($credit)
        <label class="roost-choose"><input type="radio" class="sr-only" name="way" value="credit" wire:model.live="selectedMethod">{{ Ui::icon('wallet', 'size-6 shrink-0 text-muted-foreground') }}<span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ __('invoices.account_credits') }}</span><span class="block text-sm text-muted-foreground">{{ __('invoices.available_credits', ['amount' => $credit->formattedAmount]) }}</span></span></label>
        @endif
        @foreach ($kept as $one)
        <label class="roost-choose" wire:key="way-{{ $one->ulid }}"><input type="radio" class="sr-only" name="way" value="{{ $one->ulid }}" wire:model.live="selectedMethod">@include('roost::parts.kind', ['kind' => $one->type])<span class="min-w-0 flex-1"><bdi class="block truncate font-semibold">{{ $one->name }}</bdi>@if ($one->expiry)<span class="block text-sm text-muted-foreground">{{ __('account.expires', ['date' => \Illuminate\Support\Carbon::parse($one->expiry)->format('m/Y')]) }}</span>@endif</span></label>
        @endforeach
        @foreach ($ways as $one)
        <label class="roost-choose" wire:key="gateway-{{ $one->id }}"><input type="radio" class="sr-only" name="way" value="gateway-{{ $one->id }}" wire:model.live="selectedMethod">@if ($one->meta?->icon)<img src="{{ $one->meta->icon }}" alt="" class="size-7 shrink-0 object-contain">@else{{ Ui::icon('credit-card', 'size-6 shrink-0 text-muted-foreground') }}@endif<span class="min-w-0 flex-1"><bdi class="block truncate font-semibold">{{ $one->name }}</bdi>@if (count($kept))<span class="block text-sm text-muted-foreground">{{ __('invoices.one_time_payment') }}</span>@endif</span></label>
        @endforeach
    </div>
    @if ($selectedMethod && $selectedMethod !== 'credit' && ! str_starts_with($selectedMethod, 'gateway-') && $this->recurringServices()->exists())
    <x-form.checkbox name="setAsDefault" :label="__('invoices.use_for_recurring')" wire:model.live="setAsDefault" />
    @endif
    <x-button.primary class="w-full" wire:click="processPayment" wire:loading.attr="disabled" wire:target="selectedMethod,processPayment" :disabled="! $selectedMethod">
        @if ($selectedMethod === 'credit' && $credit) {{ $credit->amount >= $invoice->formattedRemaining->total ? __('invoices.apply_credits_and_pay') : __('invoices.apply_credits_and_continue', ['amount' => $credit->formattedAmount]) }} @else {{ __('invoices.pay_now', ['amount' => $invoice->formattedRemaining]) }} @endif
    </x-button.primary>
    @if (count($this->paymentMethods)) <a href="{{ route('account.payment-methods') }}" wire:navigate class="block text-center text-sm text-accent underline-offset-4 hover:underline">{{ __('account.add_payment_method') }}</a> @endif
</div>
