{{-- Mosaic: tiles of every size; one of them answers what a certain amount buys. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php
    $steps = \Paymenter\Extensions\Others\Roost\Shelf::steps($categories);
    // Rows of twelve: the first two have their places beside the greeting and the prices, the last one is always full.
    $cost = count($steps) > 2 && count($shelf) > 1;
    $wide = $cost ? [4, 3, 4] : [4, 3, 5, 4];
    for ($left = count($shelf) - count($wide), $row = 0; $left > 0; $left -= 3, $row++) {
        $wide = [...$wide, ...($left === 1 ? [12] : ($left === 2 ? [7, 5] : ($left === 4 ? [7, 5, 7, 5] : [[3, 5, 4], [5, 4, 3], [4, 3, 5]][$row % 3])))];
        if ($left === 4) break;
    }
@endphp
<div class="page-width pb-8">
    <div class="mos">
        <div class="mos-hello">
            <h1>{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.mosaic')) }}</h1><p>{{ Design::get('shopText') ?: __('roost::shop.soon') }}</p>
            @if ($shelf) <div class="mt-auto pt-6"><a href="{{ $shelf[0]['url'] }}" wire:navigate {{ Ui::at('Button', ['size' => 'large']) }}>{{ __('roost::shop.start') }}</a></div> @endif
        </div>
        @foreach ($shelf as $at => $one)
        @php $size = $at === 1 ? 'tall' : ''; @endphp
        <a href="{{ $one['url'] }}" wire:navigate data-size="{{ $size }}" style="--w:{{ $wide[$at] ?? 4 }}">
            @include('roost::parts.art', ['src' => $size === 'tall' ? $one['tall'] : $one['hero'], 'width' => $size === 'tall' ? 400 : 900])
            <span class="mos-cap"><span>{{ $one['name'] }}</span><span class="tabular-nums">{{ $one['amount'] }}</span></span>
        </a>
        @if ($at === 1 && $cost)
        <div class="mos-cost" x-data="{ on: 1, all: @js($steps) }">
            <h2>{{ __('roost::shop.cost') }}</h2>
            <div class="mos-bars" role="group" aria-label="{{ __('roost::shop.cost') }}">
                @foreach ($steps as $n => $step)
                <button type="button" style="height:{{ 34 + (int) (66 * $n / (count($steps) - 1)) }}%" x-bind:data-on="{{ $n }} <= on" x-bind:aria-pressed="on === {{ $n }}" aria-label="{{ $step['name'] }}, {{ $step['price'] }}" x-on:click="on = {{ $n }}" x-on:pointerenter="on = {{ $n }}"></button>
                @endforeach
            </div>
            <a class="mos-pick" href="{{ $steps[1]['url'] }}" x-bind:href="all[on].url"><span x-text="all[on].name">{{ $steps[1]['name'] }}</span><span class="tabular-nums" x-text="all[on].price">{{ $steps[1]['price'] }}</span></a>
        </div>
        @endif
        @endforeach
    </div>
</div>
