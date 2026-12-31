@props(['width' => null, 'content' => null, 'trigger' => null, 'showArrow' => true, 'up' => false])
@use('Paymenter\Extensions\Others\Roost\Ui')
{{-- The panel's menu that opens on a key. Leaves with Escape, a press beside it, or the choice. --}}
<div class="relative min-w-0" x-data="{ open: false }" x-on:keydown.escape="if (open) { open = false; $refs.key.focus() }" x-on:click.outside="open = false">
    <button type="button" x-ref="key" class="roost-item w-full" x-bind:aria-expanded="open" aria-haspopup="true" x-on:click="open = ! open">
        {{ $trigger }}
        @if ($showArrow) {{ Ui::icon('chevron-down', 'roost-turn size-4 shrink-0') }} @endif
    </button>
    <div x-show="open" x-cloak x-anchor.{{ $up ? 'top-start' : 'bottom-end' }}.offset.6="$refs.key" x-transition.opacity.duration.120ms {{ Ui::at('DropdownMenu', [], 'root', 'z-50 '.($width ?? 'w-56')) }}>{{ $content }}</div>
</div>
