{{-- Cobble: slots like in a bag of blocks, and beside them what the chosen thing is and costs. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width py-8" x-data="{ on: 0 }">
    <header class="mb-6 max-w-2xl"><h1 class="text-4xl leading-tight font-bold">{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.cobble')) }}</h1><p class="mt-2 text-muted-foreground">{{ Design::get('shopText') ?: __('roost::shop.soon') }}</p></header>
    <div class="roost-bag">
        <ul class="roost-slots">
            @foreach ($shelf as $at => $one)
            <li wire:key="{{ $one['key'] }}" data-on="{{ $at === 0 ? 'true' : 'false' }}" x-bind:data-on="on === {{ $at }}">
                <a href="{{ $one['url'] }}" wire:navigate class="roost-thing roost-slot" aria-label="{{ $one['name'] }}" x-on:mouseenter.debounce.120ms="on = {{ $at }}" x-on:focus="on = {{ $at }}">@include('roost::parts.art', ['src' => $one['tall'], 'width' => 400, 'class' => 'absolute inset-0 size-full object-cover'])</a>
                <span class="roost-thing-name block truncate text-sm" aria-hidden="true">{{ $one['name'] }}</span>
            </li>
            @endforeach
        </ul>
        <div>
            @foreach ($shelf as $at => $one)
            <section class="roost-about" aria-label="{{ $one['name'] }}" x-show="on === {{ $at }}" @if ($at) x-cloak @endif>
                <span class="roost-picture relative block aspect-video overflow-hidden">@include('roost::parts.art', ['src' => $one['hero'], 'width' => 900, 'class' => 'absolute inset-0 size-full object-cover'])</span>
                @include('roost::parts.offer')
            </section>
            @endforeach
        </div>
    </div>
</div>
