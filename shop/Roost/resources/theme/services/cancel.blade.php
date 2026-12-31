<div class="space-y-5">
    <p>{{ __('services.cancel_are_you_sure') }}</p>
    <x-form.select name="type" :label="__('services.cancel_type')" required wire:model="type">
        @if ($service->expires_at) <option value="end_of_period">{{ __('services.cancel_end_of_period') }}</option> @endif
        <option value="immediate">{{ __('services.cancel_immediate') }}</option>
    </x-form.select>
    <x-form.textarea name="reason" :label="__('services.cancel_reason')" maxlength="255" required wire:model="reason" />
    <template x-if="$wire.type === 'immediate'"><p class="font-semibold text-destructive" role="alert">{{ __('services.cancel_immediate_warning') }}</p></template>
    <x-button.danger class="w-full" wire:confirm="{{ __('roost::shop.sure') }}" wire:click="cancelService" wire:loading.attr="disabled" wire:target="cancelService">{{ __('services.cancel') }}</x-button.danger>
</div>
