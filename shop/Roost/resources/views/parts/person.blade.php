<x-dropdown :showArrow="false" :up="! ($top ?? true)">
    <x-slot:trigger>
        <img src="{{ \Paymenter\Extensions\Others\Roost\Faces::of(auth()->user()) }}" data-roost-face alt="" width="28" height="28" class="size-7 rounded-lg object-cover">
        @unless ($top ?? true) <span class="roost-name min-w-0 truncate">{{ auth()->user()->first_name }}</span> @endunless
    </x-slot:trigger>
    <x-slot:content>
        <p class="px-2.5 pt-2 pb-1 text-sm font-bold break-words">{{ auth()->user()->name }}</p>
        @foreach (\App\Classes\Navigation::getAccountDropdownLinks() as $nav)
        <x-navigation.link :href="$nav['url']" :spa="$nav['spa'] ?? true">{{ $nav['name'] }}</x-navigation.link>
        @endforeach
        @if (\Paymenter\Extensions\Others\Roost\App::$on) <button type="button" hidden data-roost-install class="roost-choice w-full text-start">{{ __('roost::shop.app') }}</button> @endif
        <livewire:auth.logout />
    </x-slot:content>
</x-dropdown>
