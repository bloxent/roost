@use('Paymenter\Extensions\Others\Roost\Ui')
@php $quiet = 'cursor-pointer text-sm text-muted-foreground no-underline transition-colors hover:text-foreground'; @endphp
<form wire:submit.prevent="submit" id="verify-email" class="roost-box space-y-5 p-6">
    <h1 class="text-xl font-bold">{{ __('auth.verification.notice') }}</h1>
    <p class="text-sm">{{ __('auth.verification.check_your_email') }}</p>
    <x-captcha :form="'verify-email'" />
    <p class="text-sm text-muted-foreground">{{ __('auth.verification.not_received') }}</p>
    <button type="submit" wire:loading.attr="disabled" {{ Ui::at('Button', ['size' => 'xlarge']) }}>{{ __('auth.verification.request_another') }}</button>
</form>
