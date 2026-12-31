{{-- One block the owner put on a page. The same shapes as in the panel (src/board/Own.tsx). --}}
@use('Paymenter\Extensions\Others\Roost\Own')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php
    $title = $block['title'] ?? null;
    $url = $block['url'] ?? null;
    $away = $url && preg_match('~^https?://~i', $url) ? 'target="_blank" rel="noopener noreferrer"' : '';
@endphp
@switch($block['kind'])
@case('text')
<div class="flow-root"><section class="roost-box roost-text p-5 wrap-anywhere">
    @if ($title) <h2 class="mb-1.5 flex items-center gap-2 text-lg font-bold">@if (Ui::known($block['icon'] ?? null)) {{ Ui::icon($block['icon'], 'size-5') }} @endif {{ $title }}</h2> @endif
    @if ($block['text'] ?? null) {{ Own::text($block['text']) }} @endif
</section></div>
@break
@case('link')
<a href="{{ $url ?? '/' }}" {!! $away !!} class="roost-key size-full flex-col gap-2 text-sm no-underline">
    {{ Ui::icon(Ui::known($block['icon'] ?? '') ? $block['icon'] : 'external-link', 'size-6') }}
    <span class="max-w-full truncate px-3">{{ $title }}</span>
</a>
@break
@case('picture')
@php $picture = Own::picture($block['picture'] ?? null); @endphp
<{{ $url ? 'a' : 'div' }} @if ($url) href="{{ $url }}" {!! $away !!} aria-label="{{ $title ?: __('roost::shop.picture') }}" @endif class="roost-picture relative block size-full overflow-hidden">
    @if ($picture) <img src="{{ $picture }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
    @else <roost-world data-scene="{{ $block['scene'] ?? 'fjord' }}" data-seed="{{ $block['id'] }}" data-width="{{ $block['w'] > 6 ? 1500 : 800 }}" class="absolute inset-0"></roost-world> @endif
    @if ($title) <span class="roost-plate absolute start-3.5 bottom-3.5 max-w-[calc(100%-1.75rem)] truncate px-4 py-2 font-bold">{{ $title }}</span> @endif
</{{ $url ? 'a' : 'div' }}>
@break
@case('clock')
<div class="roost-box roost-clock @container flex h-full flex-col justify-center overflow-hidden px-4 py-3" data-shows="{{ $block['shows'] ?? 'time' }}" data-zone="{{ $block['zone'] ?? '' }}">
    @if ($title || ($block['zone'] ?? null)) <p class="truncate text-xs text-muted-foreground">{{ $title ?: str_replace('_', ' ', \Illuminate\Support\Str::afterLast($block['zone'], '/')) }}</p> @endif
    @if (($block['shows'] ?? 'time') !== 'date') <p data-clock="time" class="truncate text-[clamp(1.25rem,18cqi,3rem)] leading-tight font-bold tabular-nums">&nbsp;</p> @endif
    @if (($block['shows'] ?? 'time') !== 'time') <p data-clock="date" class="{{ $block['shows'] === 'date' ? 'text-lg leading-tight font-bold' : 'truncate text-sm text-muted-foreground' }}">&nbsp;</p> @endif
</div>
@break
@case('divider')
<div class="roost-divider flex h-full items-center gap-4" role="separator">
    <span class="h-px flex-1 bg-border"></span>
    @if ($title) <span class="max-w-[80%] truncate text-sm font-bold">{{ $title }}</span><span class="h-px flex-1 bg-border"></span> @endif
</div>
@break
@endswitch
