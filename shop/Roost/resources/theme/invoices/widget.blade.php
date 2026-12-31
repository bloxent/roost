<div>@if (count($invoices)) <div class="roost-rows">@include('roost::parts.bills')</div> @else @include('roost::parts.none', ['words' => __('invoices.no_invoices')]) @endif</div>
