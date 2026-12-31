@use('Paymenter\Extensions\Others\Roost\Own')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php $mine = Ui::iconFor($nav['icon'] ?? null); @endphp
<a href="{{ $nav['url'] ?? '#' }}" @if($nav['spa'] ?? true) wire:navigate @endif class="roost-item" data-entry="{{ ($id = Own::entry($nav)) && ($area ?? null) === 'mine' ? "mine/$id" : $id }}" data-key="{{ $area ?? 'main' }}:{{ $id }}" @if ($mine) data-icon="{{ $mine }}" @endif @if(($nav['active'] ?? false) || (in_array($nav['url'] ?? '', [route('services'), route('invoices'), route('tickets')], true) && str_starts_with(request()->url(), $nav['url'].'/'))) data-status="active" aria-current="page" @endif>
    @if ($mine) {{ Ui::icon($mine) }} @elseif (isset($nav['icon'])) <x-dynamic-component :component="$nav['icon']" class="size-4.5 shrink-0" /> @endif
    <span class="roost-name min-w-0 flex-1 truncate">{{ $nav['name'] }}</span>
</a>
