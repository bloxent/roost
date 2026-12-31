@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width space-y-5 py-6">
    <x-navigation.breadcrumb />
    @if ($this->supportsPush())
    <section {{ Ui::at('Card', [], 'root', 'p-6') }} x-data="pushNotifications">
        <h2 class="text-lg font-bold">{{ __('account.push_notifications') }}</h2>
        <p class="mt-1 text-sm text-muted-foreground">{{ __('account.push_notifications_description') }}</p>
        <x-button.primary class="mt-4" x-on:click="subscribe" x-show="! ['subscribed', 'not_supported'].includes(subscriptionStatus)" x-bind:disabled="subscriptionStatus !== 'not_subscribed'">{{ __('account.enable_push_notifications') }}</x-button.primary>
        <p x-cloak x-show="subscriptionStatus === 'subscribed'" class="mt-4"><span class="roost-sign px-0" data-tone="running">{{ __('account.push_status.subscribed') }}</span></p>
        <p x-cloak x-show="subscriptionStatus === 'not_supported'" class="mt-4 text-sm">{{ __('account.push_status.not_supported') }}</p>
        <p x-cloak x-show="subscriptionStatus === 'denied'" class="mt-4 text-sm text-destructive">{{ __('account.push_status.denied') }}</p>
    </section>
@script
<script>
    Alpine.data('pushNotifications', () => ({
            subscriptionStatus: 'unknown',

            init() {
                if ('serviceWorker' in navigator && 'PushManager' in window) {
                    navigator.serviceWorker.ready.then((registration) => {
                        registration.pushManager.getSubscription().then((subscription) => {
                            if (subscription) {
                                this.subscriptionStatus = 'subscribed';
                            } else {
                                this.subscriptionStatus = Notification.permission === 'denied' ? 'denied' : 'not_subscribed';
                            }
                        });
                    });
                } else {
                    this.subscriptionStatus = 'not_subscribed';
                }
            },

            subscribe() {
                if ('serviceWorker' in navigator && 'PushManager' in window) {
                    navigator.serviceWorker.ready.then((registration) => {
                        registration.pushManager.getSubscription().then((subscription) => {
                            if (subscription) {
                                @this.call('storePushSubscription', JSON.stringify(subscription));
                                this.subscriptionStatus = 'subscribed';
                                return;
                            }

                            // Subscribe the user
                            registration.pushManager.subscribe({
                                userVisibleOnly: true,
                                applicationServerKey: urlBase64ToUint8Array('{{ config('settings.vapid_public_key') }}')
                            }).then((newSubscription) => {
                                @this.call('storePushSubscription', JSON.stringify(newSubscription));
                                this.subscriptionStatus = 'subscribed';
                            }).catch((e) => {
                                if (Notification.permission === 'denied') {
                                    this.subscriptionStatus = 'denied';
                                } else {
                                    console.error('Failed to subscribe the user: ', e);
                                    this.subscriptionStatus = 'not_subscribed';
                                }
                            });
                        });
                    });
                } else {
                    this.subscriptionStatus = 'not_supported';
                }
            }
        }));
        function urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - base64String.length % 4) % 4);
            const base64 = (base64String + padding)
                .replace(/\-/g, '+')
                .replace(/_/g, '/');

            const rawData = window.atob(base64);
            const outputArray = new Uint8Array(rawData.length);

            for (let i = 0; i < rawData.length; ++i) {
                outputArray[i] = rawData.charCodeAt(i);
            }
            return outputArray;
        }

</script>
@endscript
    @endif
    <form wire:submit="savePreferences" {{ Ui::at('Card', [], 'root', 'p-6') }}>
        <table class="w-full">
            <thead><tr class="text-sm text-muted-foreground"><th scope="col" class="pb-3 text-start font-medium">{{ __('account.notification') }}</th><th scope="col" class="w-[4.75rem] pb-3 text-center text-xs font-medium sm:w-24 sm:text-sm">{{ __('account.email_notifications') }}</th><th scope="col" class="w-[4.75rem] pb-3 text-center text-xs font-medium sm:w-24 sm:text-sm">{{ __('account.in_app_notifications') }}</th></tr></thead>
            <tbody class="divide-y divide-border">
                @foreach ($this->notifications as $one)
                <tr wire:key="notice-{{ $one->key }}">
                    <th scope="row" class="py-3 pe-4 text-start font-medium">{{ $one->name }}</th>
                    @foreach (['mail' => __('account.email_notifications'), 'in_app' => __('account.in_app_notifications')] as $way => $word)
                    <td class="py-3 text-center"><input type="checkbox" role="switch" class="roost-switch" aria-label="{{ $one->name }}, {{ $word }}" wire:model="preferences.{{ $one->key }}.{{ $way }}_enabled" @disabled(! $one->{$way.'_controllable'})></td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
        <x-button.primary type="submit" class="mt-5" wire:target="savePreferences" wire:loading.attr="disabled">{{ __('general.save') }}</x-button.primary>
    </form>
</div>
