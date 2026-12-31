{{-- One line of a list of somebody's own things. $to, $name, $words, $amount, $state [colour, word]. --}}
<a href="{{ $to }}" wire:navigate class="roost-line">
    <span class="min-w-0 flex-1"><span class="block truncate font-semibold"><bdi>{{ $name }}</bdi></span>@if ($words ?? null)<span class="mt-0.5 block truncate text-sm text-muted-foreground">@foreach (array_filter((array) $words) as $word)@if (! $loop->first) · @endif<bdi>{{ $word }}</bdi>@endforeach</span>@endif</span>
    @if ($amount ?? null)<span class="shrink-0 font-semibold tabular-nums">{{ $amount }}</span>@endif
    <span class="roost-sign" data-tone="{{ $state[0] }}">{{ $state[1] }}</span>
</a>
