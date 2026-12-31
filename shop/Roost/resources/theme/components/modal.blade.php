@props(['title' => '', 'closable' => true, 'closeTrigger' => '', 'open' => false, 'width' => 'max-w-3xl'])
@use('Paymenter\Extensions\Others\Roost\Ui')
<div x-data="{ open: {{ $open ? 'true' : 'false' }} }">
    <template x-teleport="body">
        <div class="roost contents">
            <div x-show="open" x-cloak x-transition.opacity {{ Ui::at('Dialog', [], 'backdrop') }}></div>
            <div x-show="open" x-cloak {{ Ui::at('Dialog', [], 'viewport') }} @if ($closable && ! $closeTrigger) x-on:keydown.escape.window="open = false" @endif>
                <div {{ Ui::at('Dialog', [], 'container') }}>
                    <div role="dialog" aria-modal="true" aria-label="{{ $title }}" x-trap.noscroll="open" x-show="open" x-transition {{ Ui::at('Dialog', [], 'root', $width) }}>
                        <div class="flex items-center gap-4 px-6 pt-5">
                            <h2 class="min-w-0 flex-1 text-xl font-bold">{{ $title }}</h2>
                            @if ($closable && ! $closeTrigger)
                            <button type="button" x-on:click="open = false" class="roost-press cursor-pointer text-muted-foreground hover:text-foreground" aria-label="{{ __('roost::shop.close') }}">{{ Ui::icon('x', 'size-5') }}</button>
                            @elseif ($closable) {{ $closeTrigger }} @endif
                        </div>
                        <div class="min-h-0 overflow-y-auto px-6 pt-4 pb-6">{{ $slot }}</div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
