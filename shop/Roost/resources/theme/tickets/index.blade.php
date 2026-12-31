<div class="page-width space-y-5 py-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-navigation.breadcrumb />
        <a href="{{ route('tickets.create') }}" wire:navigate {{ \Paymenter\Extensions\Others\Roost\Ui::at('Button', ['size' => 'small'], 'root', 'no-underline') }}>{{ __('ticket.create_ticket') }}</a>
    </div>
    @if (count($tickets)) <div class="roost-rows">@include('roost::parts.asks')</div> @else @include('roost::parts.none', ['words' => __('ticket.no_tickets')]) @endif
    {{ $tickets->links() }}
</div>
