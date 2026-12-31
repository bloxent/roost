{{-- Premiere: what is chosen fills the wall. Another poster, another film. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php
    $say = fn (array $one): string => str_replace(':name', $one['name'], Design::get('shopTitle') ?: ($one['game'] ? __('roost::shop.own') : ':name'));
@endphp
<section class="prem" x-data="{ on: 0, seen: [0], show(at) { this.on = at; if (! this.seen.includes(at)) this.seen.push(at) } }">
    @foreach ($shelf as $at => $one)
    <div class="prem-wall" x-bind:data-on="on === {{ $at }}" @if ($at === 0) data-on="true" @endif aria-hidden="true">
        @if ($at === 0) @include('roost::parts.art', ['src' => $one['hero'], 'width' => 1900, 'lazy' => false]) @else
        <template x-if="seen.includes({{ $at }})"><div class="contents">@include('roost::parts.art', ['src' => $one['hero'], 'width' => 1900, 'lazy' => false])</div></template> @endif
    </div>
    @endforeach
    <div class="prem-front page-width">
        <div class="prem-words">
            @foreach ($shelf as $at => $one)
            <div class="prem-word" x-show="on === {{ $at }}" @if ($at) x-cloak @endif>
                <div class="min-w-0">
                    @if ($one['logo']) <img src="{{ $one['logo'] }}" alt="{{ $one['name'] }}" class="prem-logo" @if ($at) loading="lazy" @endif onerror="this.remove()"> @endif
                    <{{ $at ? 'h2' : 'h1' }} class="prem-title">{{ $say($one) }}</{{ $at ? 'h2' : 'h1' }}>
                    <p class="prem-line">{{ $one['line'] ?: Design::get('shopText') }} @if ($one['price']) <b class="tabular-nums">{{ $one['price'] }}</b> @endif</p>
                </div>
                <a href="{{ $one['url'] }}" wire:navigate {{ Ui::at('Button', ['size' => 'large'], 'root', 'prem-key') }}><span class="inline-flex items-center gap-2.5">{{ __('roost::shop.start') }} {{ Ui::icon('arrow-right', 'size-4.5 rtl:-scale-x-100') }}</span></a>
            </div>
            @endforeach
        </div>
        @if (count($shelf) > 1)
        <div class="prem-row" role="group" aria-label="{{ __('roost::shop.choose') }}">
            @foreach ($shelf as $at => $one)
            <button type="button" class="prem-poster" x-bind:aria-pressed="on === {{ $at }}" aria-pressed="{{ $at ? 'false' : 'true' }}" aria-label="{{ $one['name'] }}" x-on:click="show({{ $at }})">
                @include('roost::parts.art', ['src' => $one['tall'], 'width' => 400])
                @unless ($one['game'] && $one['logo']) <span class="prem-name">{{ $one['name'] }}</span> @endunless
            </button>
            @endforeach
        </div>
        @endif
    </div>
</section>
