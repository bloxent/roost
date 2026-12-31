@use('Paymenter\Extensions\Others\Roost\Ui')
<div><button type="button" wire:click="logout" wire:loading.attr="disabled" class="roost-choice w-full">{{ Ui::icon('log-out', 'size-4 shrink-0') }} {{ __('auth.logout') }}</button></div>
