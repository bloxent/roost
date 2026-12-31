@php $tones = ['paid' => 'running', 'pending' => 'waiting']; @endphp
@foreach ($invoices as $invoice)
@include('roost::parts.line', ['to' => route('invoices.show', $invoice), 'name' => ! $invoice->number && config('settings.invoice_proforma', false) ? __('invoices.proforma_invoice', ['id' => $invoice->id]) : __('invoices.invoice', ['id' => $invoice->number]), 'words' => [$invoice->items->pluck('description')->join(', '), $invoice->created_at->translatedFormat('j M Y')], 'amount' => $invoice->formattedTotal, 'state' => [$tones[$invoice->status] ?? 'off', __('roost::shop.state.'.$invoice->status)]])
@endforeach
