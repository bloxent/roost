<div class="page-width space-y-5 py-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-navigation.breadcrumb />
    </div>
    @if (count($invoices)) <div class="roost-rows">@include('roost::parts.bills')</div> @else @include('roost::parts.none', ['words' => __('invoices.no_invoices')]) @endif
    {{ $invoices->links() }}
</div>
