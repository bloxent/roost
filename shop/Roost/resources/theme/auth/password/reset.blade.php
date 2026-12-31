@use('Paymenter\Extensions\Others\Roost\Ui')
@php $quiet = 'cursor-pointer text-sm text-muted-foreground no-underline transition-colors hover:text-foreground'; @endphp
<form method="POST" wire:submit="submit" id="reset" class="roost-box space-y-5 p-6">
    <h1 class="text-xl font-bold">{{ __('auth.reset_password') }}</h1>
    <x-form.input name="email" type="email" :label="__('general.input.email')" wire:model="email" required hideRequiredIndicator disabled />
    <x-form.input name="password" type="password" :label="__('general.input.password')" wire:model="password" required hideRequiredIndicator autofocus autocomplete="new-password" />
    <x-form.input name="password_confirm" type="password" :label="__('general.input.password_confirmation')" wire:model="password_confirmation" required hideRequiredIndicator autocomplete="new-password" />
    <x-captcha :form="'reset'" />
    <button type="submit" wire:loading.attr="disabled" {{ Ui::at('Button', ['size' => 'xlarge']) }}>{{ __('auth.reset_password') }}</button>
</form>
