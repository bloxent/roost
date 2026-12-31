{{-- Departures: what is sold is on a board, and leaves in a minute. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width pb-8">
    <header class="dep-head"><h1>{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.departures')) }}</h1><p>{{ Design::get('shopText') ?: __('roost::shop.soon') }}</p></header>
    <div class="dep">
        <div class="dep-row dep-names" aria-hidden="true"><span>{{ __('roost::shop.what') }}</span><span></span><span>{{ __('roost::shop.price') }}</span><span></span></div>
        @foreach ($shelf as $row => $one)
        <a href="{{ $one['url'] }}" wire:navigate class="dep-row" data-gone="{{ $one['sold'] ? 'false' : 'true' }}">
            @if (preg_match('/^[\x20-\x7E]{1,22}$/D', $one['name']))
            @php $long = strlen($one['name']); @endphp
            <span class="dep-room" role="img" aria-label="{{ $one['name'] }}" dir="ltr" style="--n:{{ max(14, $long) }};--m:{{ max(10, $long) }}"><span class="dep-flip" aria-hidden="true">@foreach (str_split(str_pad(strtoupper($one['name']), 14)) as $at => $letter)<i style="--at:{{ $row * 3 + $at }}" @if ($at >= max(10, $long)) data-spare @endif>{{ trim($letter) }}</i>@endforeach</span></span>
            @else <span class="dep-plain">{{ $one['name'] }}</span> @endif
            <span>{{ $one['line'] }}</span>
            <span class="tabular-nums" title="{{ $one['price'] }}">{{ $one['amount'] }}</span>
            <span class="dep-go">{{ $one['sold'] ? __('roost::shop.board') : __('roost::shop.gone') }}</span>
        </a>
        @endforeach
    </div>
</div>
