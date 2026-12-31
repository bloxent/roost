@use('Paymenter\Extensions\Others\Roost\Ui')
@php $quiet = 'cursor-pointer text-sm text-muted-foreground no-underline transition-colors hover:text-foreground'; @endphp
<form method="POST" wire:submit="submit" id="reset" class="roost-box space-y-5 p-6">
    <h1 class="text-xl font-bold">{{ __('auth.reset_password') }}</h1>
    <x-form.input name="email" type="email" :label="__('general.input.email')" wire:model="email" required hideRequiredIndicator autofocus autocomplete="email" />
    <x-captcha :form="'reset'" />
    <button type="submit" wire:loading.attr="disabled" {{ Ui::at('Button', ['size' => 'xlarge']) }}>{{ __('auth.reset_password') }}</button>
    <p class="text-center"><a href="{{ route('login') }}" wire:navigate class="{{ $quiet }}">{{ __('auth.sign_in') }}</a></p>
</form>
