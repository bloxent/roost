{{-- The six digits. One field: it takes what the phone fills in, a pasted code and one typed by hand. --}}
@use('Paymenter\Extensions\Others\Roost\Ui')
<form wire:submit="verify" class="roost-box space-y-5 p-6" x-data x-on:input="const digits = $refs.code.value.replace(/\D/g, '').slice(0, 6); if ($refs.code.value !== digits) $refs.code.value = digits; $wire.code = digits; if (digits.length === 6) $wire.verify()">
    <h1 class="text-xl font-bold">{{ __('auth.verify_2fa') }}</h1>
    <x-form.input name="code" type="text" :label="__('account.input.two_factor_code')" x-ref="code" inputmode="numeric" autocomplete="one-time-code" maxlength="12" class="text-center text-xl font-bold tracking-widest" dir="ltr" required hideRequiredIndicator autofocus />
    <button type="submit" wire:loading.attr="disabled" {{ Ui::at('Button', ['size' => 'xlarge']) }}>{{ __('auth.verify') }}</button>
    <p class="text-center"><a href="{{ route('login') }}" wire:navigate class="cursor-pointer text-sm text-muted-foreground no-underline transition-colors hover:text-foreground">{{ __('auth.sign_in') }}</a></p>
</form>
