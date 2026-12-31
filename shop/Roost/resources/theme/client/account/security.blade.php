@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width space-y-5 py-6">
    <x-navigation.breadcrumb />
    <section {{ Ui::at('Card', [], 'root', 'p-6') }} x-data="passkeyManager">
        <h2 class="text-lg font-bold">{{ __('account.passkeys') }}</h2>
        <p class="mt-1 text-sm text-muted-foreground">{{ __('account.passkeys_description') }}</p>
        <p x-cloak x-show="!supported" class="mt-3 text-sm">{{ __('account.passkeys_unsupported') }}</p>
        <p x-cloak x-show="error" x-text="error" role="alert" class="mt-3 text-sm text-destructive"></p>
        @if (count($passkeys))
        <ul class="mt-4 divide-y divide-border">
            @foreach ($passkeys as $passkey)
            <li class="flex flex-wrap items-center gap-3 py-3">
                <p class="min-w-0 flex-1"><bdi class="block truncate font-semibold">{{ $passkey->name }}</bdi><span class="text-sm text-muted-foreground">{{ __('account.passkey_added', ['date' => $passkey->created_at->diffForHumans()]) }}@if ($passkey->last_used_at) · {{ __('account.passkey_last_used', ['date' => $passkey->last_used_at->diffForHumans()]) }}@endif</span></p>
                <x-button.secondary x-on:click="removing = { id: '{{ $passkey->id }}', name: {{ Js::from($passkey->name) }} }">{{ __('account.remove_passkey') }}</x-button.secondary>
            </li>
            @endforeach
        </ul>
        @else <p class="mt-4 text-sm">{{ __('account.no_passkeys') }}</p> @endif
        <x-button.primary x-show="supported" x-on:click="register" x-bind:disabled="loading" class="mt-4">{{ __('account.add_passkey') }}</x-button.primary>
        <template x-teleport="body">
            <div class="roost contents">
                <div x-show="removing" x-cloak x-transition.opacity {{ Ui::at('Dialog', [], 'backdrop') }}></div>
                <div x-show="removing" x-cloak {{ Ui::at('Dialog', [], 'viewport') }} x-on:keydown.escape.window="removing = null">
                    <div {{ Ui::at('Dialog', [], 'container') }}>
                        <form role="dialog" aria-modal="true" aria-label="{{ __('account.remove_passkey') }}" x-trap.noscroll="removing" x-show="removing" x-transition x-on:submit.prevent="submitRemove" {{ Ui::at('Dialog', [], 'root', 'max-w-lg') }}>
                            <div class="space-y-4 p-6">
                                <h2 class="text-xl font-bold">{{ __('account.remove_passkey') }}</h2>
                                <p class="text-sm" x-text="{{ Js::from(__('account.remove_passkey_password')) }}.replace(':name', removing?.name ?? '')"></p>
                                <x-form.input name="passkey_password" type="password" :label="__('general.input.password')" :placeholder="__('general.input.password_placeholder')" wire:model="passkey_password" hideRequiredIndicator required autocomplete="current-password" x-ref="removePassword" />
                                <div class="flex flex-wrap justify-end gap-2.5"><x-button.secondary x-on:click="removing = null">{{ __('account.cancel') }}</x-button.secondary><x-button.danger type="submit" x-bind:disabled="loading">{{ __('account.confirm') }}</x-button.danger></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </section>

    <section {{ Ui::at('Card', [], 'root', 'p-6') }}>
        <h2 class="text-lg font-bold">{{ __('account.two_factor_authentication') }}</h2>
        @if ($twoFactorEnabled)
        <p class="mt-1 text-sm text-muted-foreground">{{ __('account.two_factor_authentication_enabled') }}</p>
        <x-button.secondary class="mt-4" x-on:click="$store.confirmation.confirm({ title: {{ Js::from(__('account.two_factor_authentication_disable')) }}, message: {{ Js::from(__('account.two_factor_authentication_disable_description')) }}, confirmText: {{ Js::from(__('account.confirm')) }}, cancelText: {{ Js::from(__('account.cancel')) }}, callback: () => $wire.disableTwoFactor() })">{{ __('account.two_factor_authentication_disable') }}</x-button.secondary>
        @else
        <p class="mt-1 text-sm text-muted-foreground">{{ __('account.two_factor_authentication_description') }}</p>
        <x-button.primary wire:click="enableTwoFactor" wire:loading.attr="disabled" wire:target="enableTwoFactor" class="mt-4">{{ __('account.two_factor_authentication_enable') }}</x-button.primary>
        @if ($showEnableTwoFactor)
        <x-modal :title="__('account.two_factor_authentication_enable')" open="true" width="max-w-lg">
            <p>{{ __('account.two_factor_authentication_enable_description') }}</p>
            <img src="{{ $twoFactorData['image'] }}" alt="QR code" class="mx-auto mt-5 size-56 rounded-lg bg-white p-2">
            <p class="mt-4 text-center text-sm text-muted-foreground">{{ __('account.two_factor_authentication_secret') }} <bdi dir="ltr" class="block font-semibold break-all text-foreground select-all">{{ $twoFactorData['secret'] }}</bdi></p>
            <form wire:submit.prevent="enableTwoFactor" class="mt-6 space-y-4">
                <x-form.input name="two_factor_code" type="text" :label="__('account.input.two_factor_code')" :placeholder="__('account.input.two_factor_code_placeholder')" wire:model="twoFactorCode" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" required />
                <x-button.primary type="submit" class="w-full" wire:target="enableTwoFactor">{{ __('account.two_factor_authentication_enable') }}</x-button.primary>
            </form>
            <x-slot name="closeTrigger"><button type="button" x-on:click="document.location.reload()" class="roost-press cursor-pointer text-muted-foreground hover:text-foreground" aria-label="{{ __('roost::shop.close') }}">{{ Ui::icon('x', 'size-5') }}</button></x-slot>
        </x-modal>
        @endif
        @endif
    </section>

    <section {{ Ui::at('Card', [], 'root', 'p-6') }}>
        <h2 class="text-lg font-bold">{{ __('account.change_password') }}</h2>
        <form wire:submit="changePassword" class="mt-4 space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input divClass="sm:col-span-2" name="current_password" type="password" :label="__('account.input.current_password')" autocomplete="current-password" :placeholder="__('account.input.current_password_placeholder')" wire:model="current_password" required />
                <x-form.input name="password" type="password" :label="__('account.input.new_password')" :placeholder="__('account.input.new_password_placeholder')" wire:model="password" required autocomplete="new-password" />
                <x-form.input name="password_confirmation" type="password" :label="__('account.input.confirm_password')" :placeholder="__('account.input.confirm_password_placeholder')" wire:model="password_confirmation" required autocomplete="new-password" />
            </div>
            <x-button.primary type="submit" wire:target="changePassword" wire:loading.attr="disabled">{{ __('account.change_password') }}</x-button.primary>
        </form>
    </section>

    <section {{ Ui::at('Card', [], 'root', 'p-6') }}>
        <h2 class="text-lg font-bold">{{ __('account.sessions') }}</h2>
        <ul class="mt-3 divide-y divide-border">
            @foreach (Auth::user()->sessions->sortByDesc(fn ($one) => [$one->is_current_device, $one->last_activity]) as $session)
            <li class="flex flex-wrap items-center gap-3 py-3" wire:key="session-{{ $session->id }}">
                <p class="min-w-0 flex-1"><bdi class="block truncate font-semibold">{{ $session->formatted_device }}</bdi><span class="text-sm text-muted-foreground"><bdi dir="ltr">{{ $session->ip_address }}</bdi> · {{ $session->last_activity->diffForHumans() }}</span></p>
                @if ($session->is_current_device) <span class="roost-sign px-0" data-tone="running">{{ __('account.current_device') }}</span>
                @else <x-button.secondary wire:click="logoutSession('{{ $session->id }}')" wire:loading.attr="disabled">{{ __('account.logout_sessions') }}</x-button.secondary> @endif
            </li>
            @endforeach
        </ul>
    </section>
</div>
