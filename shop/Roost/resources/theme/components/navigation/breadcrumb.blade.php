{{-- The name of the page, as big as the panel writes it. --}}
@php
    $here = request()->livewireUrl();
    $all = collect([App\Classes\Navigation::getLinks(), App\Classes\Navigation::getAccountDropdownLinks(), App\Classes\Navigation::getDashboardLinks()])->collapse();
    $all = $all->concat($all->pluck('children')->filter()->collapse());
    $name = $all->first(fn ($one) => ($one['url'] ?? null) === $here && ! isset($one['children']))['name'] ?? null;
@endphp
@if ($name) <h1 class="text-[1.625rem] leading-tight font-bold">{{ $name }}</h1> @endif
