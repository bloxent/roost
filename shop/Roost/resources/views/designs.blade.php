@use('Paymenter\Extensions\Others\Roost\Ui')
@component('layouts.app', ['title' => __('roost::shop.designs')])
<div class="page-width space-y-6 py-8">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold">{{ __('roost::shop.designs') }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">{{ $joined ? __('roost::shop.joined') : __('roost::shop.alone') }}</p>
        </div>
        @if ($joined)
        <form method="POST" action="{{ route('roost.fetch') }}">@csrf <button type="submit" {{ Ui::at('Button', ['color' => 'grey', 'size' => 'small']) }}>{{ __('roost::shop.fetch') }}</button></form>
        @endif
    </header>
    @if (session('roost')) <div role="status" {{ Ui::at('Alert', ['type' => session('roost') === 'silent' ? 'danger' : 'success']) }}>{{ __('roost::shop.said.'.session('roost')) }}</div> @endif
    <ul class="roost-worlds">
        @foreach ($designs as $one)
        <li class="roost-tile" @if ($on === $one['id']) data-on="true" @endif>
            <form method="POST" action="{{ route('roost.choose') }}" class="flex h-full flex-col">@csrf
                <input type="hidden" name="design" value="{{ $one['id'] }}">
                @php $c = $one['settings']; @endphp
                <div class="roost-swatch" style="background:{{ $c['darkBackground'] }};color:{{ $c['darkText'] }}" aria-hidden="true">
                    <span style="background:{{ $c['darkMenu'] }}"></span>
                    <span><i style="background:{{ $c['darkSurface'] }}"></i><i style="background:{{ $c['darkPrimary'] }}"></i><i style="background:{{ $c['darkFrame'] }}"></i></span>
                </div>
                <div class="flex flex-1 items-center gap-3 px-4 py-3.5">
                    <div class="min-w-0 flex-1"><p class="truncate text-lg font-bold">{{ $one['name'] }}</p><p class="truncate text-xs text-muted-foreground">{{ $one['lines'][app()->getLocale()] ?? $one['line'] }}</p></div>
                    <button type="submit" {{ Ui::at('Button', ['size' => 'xsmall']) }} @disabled($on === $one['id'])>{{ $on === $one['id'] ? __('roost::shop.on') : __('roost::shop.wear') }}</button>
                </div>
            </form>
        </li>
        @endforeach
    </ul>
</div>
@endcomponent
