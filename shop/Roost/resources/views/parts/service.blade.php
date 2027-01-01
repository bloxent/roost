{{-- One of somebody's services: the picture its server has in the panel, its name, when it goes on. --}}
@use('Paymenter\Extensions\Others\Roost\Ui')
@php $of = $service->product?->category; @endphp
@php
    $picture = ['one' => ['words' => $of?->name ?? $service->label, 'key' => 'Service'.$service->id], 'src' => $of ? Ui::picture($of, in_array($as ?? null, ['covers', 'slots'], true) ? 'tall' : 'hero') : null, 'class' => 'absolute inset-0 size-full object-cover'];
    $tone = ['active' => 'running', 'pending' => 'waiting'][$service->status] ?? 'off';
    $word = __('services.statuses.'.$service->status);
@endphp
@if (in_array($as ?? null, ['covers', 'slots'], true))
<li>
    <a href="{{ route('services.show', $service) }}" wire:navigate class="roost-thing {{ $as === 'covers' ? 'roost-cover' : 'roost-slot' }}" aria-label="{{ $service->label }}, {{ $word }}">@include('roost::parts.art', $picture)</a>
    <span class="roost-thing-name block truncate text-sm">{{ $service->label }}</span>
    <span class="roost-sign mt-1 justify-center text-xs" data-tone="{{ $tone }}">{{ $word }}</span>
</li>
@elseif (($as ?? null) === 'trail')
<li class="roost-stop"><div class="roost-stop-box roost-line-of">
    <span class="roost-stop-art">@include('roost::parts.art', $picture)</span>
    <div class="roost-stop-in">
        <a href="{{ route('services.show', $service) }}" wire:navigate class="roost-row-link block truncate font-bold text-foreground no-underline">{{ $service->label }}</a>
        <span class="roost-sign text-sm" data-tone="{{ $tone }}">{{ $word }}</span>
        <p class="text-sm text-muted-foreground"><bdi>{{ $service->formattedPrice }}</bdi>@if ($service->expires_at?->isFuture()) · <bdi>{{ __('roost::shop.renews', ['time' => $service->expires_at->diffForHumans()]) }}</bdi>@endif</p>
    </div>
</div></li>
@elseif ($as ?? null)
<li class="{{ ['rooms' => 'roost-room', 'column' => 'roost-entry', 'lanes' => 'roost-lane', 'lines' => 'roost-box roost-strip relative flex min-h-14 flex-wrap items-center gap-x-4 gap-y-2 px-4 py-2.5'][$as] }} roost-line-of">
    @if ($as === 'rooms') <span class="roost-room-band relative block overflow-hidden">@include('roost::parts.art', $picture)</span>
    @elseif ($as === 'lanes') <span class="roost-lane-art">@include('roost::parts.art', $picture)</span>
    @elseif ($as === 'column') <span class="roost-entry-picture roost-picture relative block shrink-0 overflow-hidden">@include('roost::parts.art', $picture)</span> @endif
    <div class="{{ $as === 'rooms' ? 'roost-room-in' : 'min-w-0 flex-[1_1_12rem]' }}"><div class="min-w-0">
        <a href="{{ route('services.show', $service) }}" wire:navigate class="roost-row-link block truncate text-lg font-bold text-foreground no-underline">{{ $service->label }}</a>
        <p class="mt-1 text-sm text-muted-foreground"><bdi>{{ $service->formattedPrice }}</bdi>@if ($service->expires_at?->isFuture()) · <bdi>{{ __('roost::shop.renews', ['time' => $service->expires_at->diffForHumans()]) }}</bdi>@endif</p>
    </div></div>
    <span class="{{ $as === 'rooms' ? 'roost-room-foot' : '' }}"><span class="roost-sign text-sm" data-tone="{{ $tone }}">{{ $word }}</span></span>
</li>
@else
<li class="roost-tile">
    <a href="{{ route('services.show', $service) }}" wire:navigate class="min-w-0 flex-1 text-foreground no-underline">
        <span class="roost-scene relative block aspect-[16/10] min-h-32">
            @include('roost::parts.art', ['one' => ['words' => $of?->name ?? $service->label, 'key' => 'Service'.$service->id], 'src' => $of ? Ui::picture($of) : null, 'class' => 'absolute inset-0'])
            <span class="roost-sign roost-plate absolute start-3 top-3" data-tone="{{ ['active' => 'running', 'pending' => 'waiting'][$service->status] ?? 'off' }}">{{ __('services.statuses.'.$service->status) }}</span>
        </span>
        <span class="block px-4 pt-3.5 pb-4">
            <span class="block truncate text-lg leading-tight font-bold">{{ $service->label }}</span>
            <span class="mt-1 block truncate text-sm text-muted-foreground"><bdi>{{ $service->formattedPrice }}</bdi>@if ($service->expires_at?->isFuture()) · <bdi>{{ __('roost::shop.renews', ['time' => $service->expires_at->diffForHumans()]) }}</bdi>@endif</span>
        </span>
    </a>
</li>
@endif
