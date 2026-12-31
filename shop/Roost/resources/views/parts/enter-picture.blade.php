@use('Paymenter\Extensions\Others\Roost\Design')
<div class="roost-signin-picture absolute inset-0 -z-10" aria-hidden="true">
    @unless (Design::get('signinPicture')) <roost-world data-scene="{{ Design::get('signinWorld') }}" data-seed="{{ config('app.name') }}" data-mood="{{ Design::get('signinMood') }}" data-width="{{ $width }}"></roost-world> @endunless
</div>
