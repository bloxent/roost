{{-- Somebody's services, arranged like the servers in the panel. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@php $as = ['covers' => 'covers', 'bag' => 'slots', 'rooms' => 'rooms', 'column' => 'column', 'list' => 'lines', 'table' => 'lines', 'rows' => 'column', 'split' => 'column', 'slices' => 'rooms', 'cinema' => 'rooms', 'lanes' => 'lanes', 'trail' => 'trail'][Design::get('servers')] ?? null; @endphp
@if ($as) <ul class="roost-{{ $as }} roost-mine" @if ($as === 'lines') style="--n:1" @endif>@foreach ($services as $service) @include('roost::parts.service', ['as' => $as]) @endforeach</ul>
@else <ul class="roost-worlds">@foreach ($services as $service) @include('roost::parts.service', ['as' => null]) @endforeach</ul> @endif
