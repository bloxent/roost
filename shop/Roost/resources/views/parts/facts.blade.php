{{-- The numbers of a server, as under every server of the panel. The line shows how much it is next to the largest one in this shop. --}}
<div class="roost-facts {{ $class ?? '' }}">
    @foreach ($facts as $fact)
    <div class="roost-fact min-w-0 space-y-1 {{ ($large ?? false) ? 'text-sm' : 'text-xs' }}">
        <p class="truncate font-medium text-foreground tabular-nums {{ ($large ?? false) ? 'text-base' : '' }}"><bdi>{{ $fact['text'] }}</bdi></p>
        <p class="truncate text-muted-foreground">{{ $fact['label'] }}</p>
        <div data-ui="progress-bar" data-part="root" class="roost-bar" aria-hidden="true"><div data-ui="progress-bar" data-part="indicator" class="bg-accent" style="width: {{ round($fact['share'], 1) }}%"></div></div>
    </div>
    @endforeach
</div>
