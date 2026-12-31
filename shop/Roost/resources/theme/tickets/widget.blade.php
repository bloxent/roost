<div>@if (count($tickets)) <div class="roost-rows">@include('roost::parts.asks')</div> @else @include('roost::parts.none', ['words' => __('ticket.no_tickets')]) @endif</div>
