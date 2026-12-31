@use('Paymenter\Extensions\Others\Roost\Design')
<div class="roost-signin-words flex max-w-2xl min-w-0 flex-col gap-3 wrap-anywhere {{ $spot === 'form' ? 'items-center pb-3 text-center' : $columns[$spot[1]] }}" @if (Design::get('signinPlate') && $spot !== 'form') data-plate @endif>
    @if (config('settings.logo')) @include('roost::parts.name') @endif
    <p class="roost-signin-title font-bold text-balance" style="--letters:{{ $letters }}">{{ $title }}</p>
    @if (Design::get('signinText')) <p class="max-w-md">{{ Design::get('signinText') }}</p> @endif
</div>
