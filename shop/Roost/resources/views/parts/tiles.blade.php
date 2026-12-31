@use('Paymenter\Extensions\Others\Roost\Design')
@php $poster = Design::get('card') === 'poster'; $picks = $picks ?? false; @endphp
<ul class="roost-worlds">
    @foreach ($rows as $at => $one)
    <li class="roost-tile" wire:key="{{ $one['key'] }}" @if ($picks) data-on="{{ $at ? 'false' : 'true' }}" x-bind:data-on="on === {{ $at }}" x-on:pointerenter="$event.pointerType === 'mouse' && pick({{ $at }}, 140)" x-on:pointerleave="clearTimeout(wait)" x-on:focusin="pick({{ $at }}, 0)" @endif>
        <a href="{{ $one['url'] }}" wire:navigate class="text-foreground no-underline">
            @if ($poster)
            <div class="roost-scene roost-poster relative flex h-full flex-col justify-end p-2">
                @include('roost::parts.art', ['src' => $one['tall'], 'width' => 400, 'class' => 'absolute inset-0'])
                <div class="roost-plate relative px-3.5 pt-3 pb-3.5">@include('roost::parts.tile-words')</div>
            </div>
            @else
            <div class="flex h-full flex-col">
                <div class="roost-scene relative aspect-[16/10] min-h-32 flex-1">
                    @include('roost::parts.art', ['src' => $one['wide'], 'class' => 'absolute inset-0'])
                    <span class="roost-sign roost-plate absolute start-3 top-3" data-tone="{{ $one['sold'] ? 'running' : 'off' }}">{{ __('roost::shop.'.($one['sold'] ? 'here' : 'gone')) }}</span>
                </div>
                <div class="px-4 pt-3.5 pb-4">@include('roost::parts.tile-words')</div>
            </div>
            @endif
        </a>
    </li>
    @endforeach
</ul>
