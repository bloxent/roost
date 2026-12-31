@php $logo ??= \Paymenter\Extensions\Others\Roost\Design::get('logo') ?: (config('settings.logo') ? Storage::url(config('settings.logo')) : null); @endphp
@if ($logo) <img src="{{ $logo }}" alt="{{ config('app.name') }}" class="roost-logo"> @else <span class="roost-brand truncate">{{ config('app.name') }}</span> @endif
