{{-- One bill: what it is for on one side, what is to do on the other. --}}
@use('App\Enums\AdjustmentNoteStatus')
@use('App\Enums\InvoiceTransactionStatus')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php
    $proforma = ! $invoice->number && config('settings.invoice_proforma', false);
    $goes = $invoice->transactions->where('status', InvoiceTransactionStatus::Processing); $wait = $checkPayment || $goes->where('created_at', '>=', now()->subDay())->isNotEmpty();
    $sum = $invoice->formattedItemsTotal; $adjusted = $invoice->adjustmentNotes->filter(fn ($note) => $note->status === AdjustmentNoteStatus::Active)->sum('amount');
    $day = fn ($date) => $date->translatedFormat('j M Y');
    $facts = array_filter([$proforma ? __('invoices.proforma_invoice_date') : __('invoices.invoice_date') => $day($invoice->created_at), __('invoices.due_date') => $invoice->due_at ? $day($invoice->due_at) : null]);
    $people = array_filter([__('invoices.issued_to') => implode("\n", array_filter([$invoice->user_name, ...array_values($invoice->user_properties ?? [])], fn ($one) => is_scalar($one) && trim((string) $one) !== '')), __('invoices.bill_to') => trim((string) $invoice->bill_to)]);
@endphp
<div class="page-width space-y-5 py-6">
    <div @if ($checkPayment) wire:poll.5s="checkPaymentStatus" @endif></div>
    @if ($this->pay || $showPayModal) @include('invoices.partials.payment-modal') @endif
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl leading-tight font-bold sm:text-3xl">{{ $proforma ? __('invoices.proforma_invoice', ['id' => $invoice->id]) : __('invoices.invoice', ['id' => $invoice->number ?: $invoice->id]) }}</h1>
        <x-button.secondary wire:click="downloadPDF" wire:loading.attr="disabled" wire:target="downloadPDF">{{ Ui::icon('download', 'size-4') }} {{ __('invoices.download_pdf') }}</x-button.secondary>
    </div>
    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_21rem]">
        <aside {{ Ui::at('Card', [], 'root', 'order-first space-y-5 p-6 lg:order-last') }}>
            <div>
                <p class="text-3xl leading-tight font-bold tabular-nums"><bdi>{{ $invoice->status === 'pending' ? $invoice->formattedRemaining : $invoice->formattedTotal }}</bdi></p>
                <p class="mt-1.5"><span class="roost-sign px-0" data-tone="{{ ['paid' => 'running', 'pending' => 'waiting'][$invoice->status] ?? 'off' }}">{{ $invoice->status === 'pending' && $goes->isNotEmpty() ? __('invoices.payment_processing') : __('roost::shop.state.'.$invoice->status) }}</span></p>
                @if ($invoice->status === 'pending' && ! $wait && $goes->isNotEmpty()) <p class="mt-1.5 text-sm text-muted-foreground">{{ __('invoices.duplicate_payment') }}</p> @endif
            </div>
            @if ($invoice->status === 'pending' && ! $wait) <x-button.primary wire:click="$set('showPayModal', true)" wire:loading.attr="disabled" wire:target="$set('showPayModal')" class="w-full">{{ __('invoices.pay_now') }}</x-button.primary> @endif
            <dl class="space-y-2 text-sm">@foreach ($facts as $name => $value)<div class="flex justify-between gap-4"><dt class="text-muted-foreground">{{ $name }}</dt><dd class="text-end font-medium"><bdi>{{ $value }}</bdi></dd></div>@endforeach</dl>
            @foreach ($people as $name => $value) <div class="text-sm"><p class="text-muted-foreground">{{ $name }}</p><p class="mt-0.5 font-medium break-words">{!! nl2br(e($value)) !!}</p></div> @endforeach
        </aside>
        <div class="min-w-0 space-y-5">
            <section {{ Ui::at('Card', [], 'root', 'p-6') }}>
                <ul class="space-y-4">
                    @foreach ($invoice->items as $item)
                    @php $to = match ($item->reference_type) { 'App\Models\Service' => $item->reference_id, 'App\Models\ServiceUpgrade' => $item->reference?->service_id, default => null }; $label = $item->reference?->label; @endphp
                    <li class="flex items-start gap-4">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold break-words">@if ($to)<a href="{{ route('services.show', $to) }}" wire:navigate class="text-foreground underline-offset-4 hover:underline"><bdi>{{ $item->description }}</bdi></a>@else<bdi>{{ $item->description }}</bdi>@endif</p>
                            <p class="mt-0.5 text-sm text-muted-foreground tabular-nums">@if ($label && $label !== $item->description)<bdi>{{ $label }}</bdi> · @endif<bdi>{{ $item->quantity }} × {{ $item->formattedPrice }}</bdi></p>
                        </div>
                        <span class="shrink-0 font-semibold tabular-nums"><bdi>{{ $item->formattedTotal }}</bdi></span>
                    </li>
                    @endforeach
                </ul>
                <dl class="mt-6 space-y-2 border-t border-border pt-5 tabular-nums">
                    @if ($sum->tax > 0)
                    <div class="flex justify-between gap-4 text-sm"><dt class="text-muted-foreground">{{ __('invoices.subtotal') }}</dt><dd><bdi>{{ $sum->format($sum->subtotal) }}</bdi></dd></div>
                    <div class="flex justify-between gap-4 text-sm"><dt class="text-muted-foreground"><bdi>{{ $invoice->tax->name }} ({{ $invoice->tax->rate }}%)</bdi></dt><dd><bdi>{{ $sum->formatted->tax }}</bdi></dd></div>
                    @endif
                    @if ($adjusted != 0) <div class="flex justify-between gap-4 text-sm"><dt class="text-muted-foreground">{{ __('invoices.ledger_adjustments') }}</dt><dd><bdi>{{ $sum->format($adjusted) }}</bdi></dd></div> @endif
                    <div class="flex justify-between gap-4 text-lg font-bold"><dt>{{ __('invoices.total') }}</dt><dd><bdi>{{ $invoice->formattedTotal }}</bdi></dd></div>
                </dl>
            </section>
            @if ($invoice->transactions->isNotEmpty())
            <section {{ Ui::at('Card', [], 'root', 'p-6') }}>
                <h2 class="text-lg font-bold">{{ __('invoices.transactions') }}</h2>
                <ul class="mt-4 space-y-4">
                    @foreach ($invoice->transactions->sortByDesc('created_at') as $one)
                    @php $state = $one->status->value ?? $one->status; @endphp
                    <li class="flex flex-wrap items-start gap-x-4 gap-y-1">
                        <div class="min-w-0 flex-[1_1_12rem]"><p class="font-semibold"><bdi>{{ $one->is_credit_transaction ? __('invoices.paid_with_credits') : ($one->gateway?->name ?? __('invoices.transactions')) }}</bdi></p><p class="mt-0.5 text-sm break-all text-muted-foreground"><bdi>{{ $one->created_at->translatedFormat('j M Y H:i') }}</bdi>@if ($one->transaction_id) · <bdi>{{ $one->transaction_id }}</bdi>@endif</p></div>
                        <div class="text-end tabular-nums"><p class="font-semibold"><bdi>{{ $one->formattedAmount }}</bdi></p>@if ($one->refunded_amount > 0)<p class="text-sm text-muted-foreground">{{ __('invoices.refunded_amount') }} <bdi>{{ $one->formattedRefundedAmount }}</bdi></p>@endif<span class="roost-sign px-0" data-tone="{{ ['succeeded' => 'running', 'processing' => 'waiting'][$state] ?? 'off' }}">{{ __('invoices.transaction_statuses.'.$state) }}</span></div>
                    </li>
                    @endforeach
                </ul>
            </section>
            @endif
            @if (config('settings.notes_client_visible', false) && $invoice->adjustmentNotes->isNotEmpty())
            <section {{ Ui::at('Card', [], 'root', 'p-6') }}>
                <h2 class="text-lg font-bold">{{ __('invoices.ledger_adjustments') }}</h2>
                <ul class="mt-4 space-y-4">
                    @foreach ($invoice->adjustmentNotes as $note)
                    <li class="flex items-start gap-4">
                        <div class="min-w-0 flex-1"><p class="font-semibold">{{ __('invoices.'.($note->type->value ?? $note->type).'_note') }}</p><p class="mt-0.5 text-sm text-muted-foreground"><bdi>{{ $note->created_at->translatedFormat('j M Y') }}</bdi>@if ($note->description) · <bdi>{{ $note->description }}</bdi>@endif</p></div>
                        <span @class(['shrink-0 font-semibold tabular-nums', 'line-through text-muted-foreground' => $note->status !== AdjustmentNoteStatus::Active])><bdi>{{ $note->formattedAmount }}</bdi></span>
                    </li>
                    @endforeach
                </ul>
            </section>
            @endif
        </div>
    </div>
</div>
