@use('Paymenter\Extensions\Others\Roost\Ui')
@php $quiet = 'cursor-pointer text-sm text-muted-foreground no-underline transition-colors hover:text-foreground'; @endphp
<form method="POST" wire:submit.prevent="submit" id="register" class="roost-box space-y-5 p-6">
    <h1 class="text-xl font-bold">{{ __('auth.sign_up') }}</h1>
    <div class="grid gap-x-4 gap-y-5 sm:grid-cols-2">
        <x-form.input name="first_name" :label="__('general.input.first_name')" wire:model="first_name" required hideRequiredIndicator autocomplete="given-name" />
        <x-form.input name="last_name" :label="__('general.input.last_name')" wire:model="last_name" required hideRequiredIndicator autocomplete="family-name" />
        <x-form.input name="email" type="email" :label="__('general.input.email')" wire:model="email" required hideRequiredIndicator divClass="sm:col-span-2" autocomplete="email" />
        <x-form.input name="password" type="password" :label="__('general.input.password')" wire:model="password" required hideRequiredIndicator autocomplete="new-password" />
        <x-form.input name="password_confirm" type="password" :label="__('general.input.password_confirmation')" wire:model="password_confirmation" required hideRequiredIndicator autocomplete="new-password" />
        <x-form.properties :custom_properties="$custom_properties" :properties="$properties" />
    </div>
    @if (config('settings.tos'))
    <x-form.checkbox wire:model="tos" name="tos" required>{{ __('product.tos') }} <a href="{{ config('settings.tos') }}" target="_blank" class="text-accent">{{ __('product.tos_link') }}</a></x-form.checkbox>
    @endif
    <x-captcha :form="'register'" />
    <button type="submit" wire:loading.attr="disabled" {{ Ui::at('Button', ['size' => 'xlarge']) }}>{{ __('auth.sign_up') }}</button>
    <p class="text-center"><a href="{{ route('login') }}" wire:navigate class="{{ $quiet }}">{{ __('auth.already_have_account') }} {{ __('auth.sign_in') }}</a></p>
</form>
