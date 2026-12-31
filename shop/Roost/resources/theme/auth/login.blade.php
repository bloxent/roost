@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php $others = array_filter(['github', 'google'], fn ($one) => config("settings.oauth_$one")); $quiet = 'cursor-pointer text-sm text-muted-foreground no-underline transition-colors hover:text-foreground'; @endphp
<form method="POST" wire:submit="submit" id="login" class="roost-box space-y-5 p-6">
    <h1 class="text-xl font-bold">{{ Design::get('signinHello') ?: __('auth.sign_in') }}</h1>
    <x-form.input name="email" type="email" :label="__('general.input.email')" wire:model="email" hideRequiredIndicator required autofocus autocomplete="email webauthn" />
    <x-form.input name="password" type="password" :label="__('general.input.password')" wire:model="password" hideRequiredIndicator required autocomplete="current-password" />
    <x-form.checkbox name="remember" :label="__('auth.remember_me')" wire:model="remember" />
    <x-captcha :form="'login'" />
    <button type="submit" wire:loading.attr="disabled" {{ Ui::at('Button', ['size' => 'xlarge']) }}>{{ Design::get('signinButton') ?: __('auth.sign_in') }}</button>
    {!! hook('auth.login') !!}
    <div x-data="passkeyLogin" x-cloak @if (! $others) x-show="supported" @endif class="space-y-2.5">
        <button type="button" x-show="supported" x-on:click="signIn" x-bind:disabled="loading" {{ Ui::at('Button', ['color' => 'grey', 'size' => 'xlarge']) }}><span class="inline-flex items-center gap-2">{{ Ui::icon('key-round') }} {{ __('auth.sign_in_with_passkey') }}</span></button>
        @foreach ($others as $one)
        <a href="{{ route('oauth.redirect', $one) }}" {{ Ui::at('Button', ['color' => 'grey', 'size' => 'xlarge'], 'root', 'block text-center') }}>{{ ucfirst($one) }}</a>
        @endforeach
        <p x-show="error" x-text="error" role="alert" class="text-xs text-destructive"></p>
    </div>
    <p class="flex flex-wrap justify-center gap-x-5 gap-y-2">
        <a href="{{ route('password.request') }}" wire:navigate class="{{ $quiet }}">{{ __('auth.forgot_password') }}</a>
        @unless (config('settings.registration_disabled', false)) <a href="{{ route('register') }}" wire:navigate class="{{ $quiet }}">{{ __('auth.sign_up') }}</a> @endunless
    </p>
</form>
