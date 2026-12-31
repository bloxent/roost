{{-- Everything about the customer's own account, beside each of its pages. Extensions put theirs in here, so there may be many. --}}
@use('App\Classes\Navigation')
@php
    $about = auth()->check() ? collect(Navigation::getDashboardLinks())->first(fn ($one) => isset($one['children']) && ($one['active'] ?? false)) : null;
    $pages = collect($about['children'] ?? [])->filter(fn ($one) => $one['condition'] ?? true);
    $now = $pages->firstWhere('active', true);
@endphp
@if ($now && $pages->count() > 1)
<div class="roost-mine">
    <div class="page-width pt-4 lg:hidden">
        <x-dropdown width="w-[calc(100vw-2rem)] max-h-[70dvh] overflow-y-auto">
            <x-slot:trigger><span class="roost-name min-w-0 flex-1 truncate text-start">{{ $now['name'] }}</span></x-slot:trigger>
            <x-slot:content>
                @foreach ($pages as $one) <x-navigation.link :href="$one['url']" :spa="$one['spa'] ?? true">{{ $one['name'] }}</x-navigation.link> @endforeach
            </x-slot:content>
        </x-dropdown>
    </div>
    <nav aria-label="{{ $about['name'] }}" class="roost-mine-list hidden flex-col gap-(--roost-menu-gap) lg:flex">
        @foreach ($pages as $one) @include('roost::parts.item', ['area' => 'mine', 'nav' => array_diff_key($one, ['icon' => 1])]) @endforeach
    </nav>
    <div class="min-w-0">{{ $slot }}</div>
</div>
@else
{{ $slot }}
@endif
