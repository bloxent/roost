{{-- Vista: one half is the world of what is chosen, whole. The other half is a plain list. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width vis" x-data="{ on: 0 }">
    <div class="vis-world" aria-hidden="true">
        @foreach ($shelf as $at => $one)
        <span x-show="on === {{ $at }}" x-transition.opacity.duration.250ms @if ($at) x-cloak @endif>@include('roost::parts.art', ['src' => $one['hero'], 'width' => 1200, 'lazy' => $at > 0, 'class' => 'absolute inset-0 size-full object-cover'])</span>
        @endforeach
    </div>
    <div class="vis-list">
        <h1>{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.vista')) }}</h1>
        <p class="text-muted-foreground">{{ Design::get('shopText') ?: __('roost::shop.soon') }}</p>
        <ul>
            @foreach ($shelf as $at => $one)
            <li wire:key="{{ $one['key'] }}"><a href="{{ $one['url'] }}" wire:navigate x-on:mouseenter.debounce.120ms="on = {{ $at }}" x-on:focus="on = {{ $at }}" x-bind:data-on="on === {{ $at }}"><strong>{{ $one['name'] }}</strong><span class="tabular-nums">{{ $one['sold'] ? ($one['price'] ?? '') : __('roost::shop.gone') }}</span></a></li>
            @endforeach
        </ul>
    </div>
</div>
