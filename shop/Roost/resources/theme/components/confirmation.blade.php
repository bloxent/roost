@use('Paymenter\Extensions\Others\Roost\Ui')
<div x-data x-show="$store.confirmation.show" x-cloak class="roost" x-on:keydown.escape.window="! $store.confirmation.loading && $store.confirmation.close()">
    <div {{ Ui::at('Dialog', [], 'backdrop') }}></div>
    <div {{ Ui::at('Dialog', [], 'viewport') }}>
        <div {{ Ui::at('Dialog', [], 'container') }}>
            <div role="alertdialog" aria-modal="true" aria-labelledby="ask-title" x-trap="$store.confirmation.show" {{ Ui::at('Dialog') }}>
                <div class="px-6 pt-5 pb-6">
                    <h2 id="ask-title" class="text-xl font-bold" x-text="$store.confirmation.title"></h2>
                    <p class="mt-2 text-sm text-muted-foreground" x-text="$store.confirmation.message"></p>
                </div>
                <div {{ Ui::at('Dialog', [], 'footer') }}>
                    <button type="button" {{ Ui::at('Button', ['color' => 'grey', 'size' => 'small']) }} x-text="$store.confirmation.cancelText" x-bind:disabled="$store.confirmation.loading" x-on:click="$store.confirmation.close()"></button>
                    <button type="button" {{ Ui::at('Button', ['size' => 'small']) }} x-text="$store.confirmation.confirmText" x-bind:disabled="$store.confirmation.loading" x-on:click="$store.confirmation.execute()"></button>
                </div>
            </div>
        </div>
    </div>
</div>
