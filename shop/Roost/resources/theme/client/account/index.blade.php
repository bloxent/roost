@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width space-y-5 py-6">
    <x-navigation.breadcrumb />
    @include('roost::parts.face')
    <form wire:submit="submit" {{ Ui::at('Card', [], 'root', 'space-y-5 p-6') }}>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input name="first_name" type="text" :label="__('general.input.first_name')" :placeholder="__('general.input.first_name_placeholder')" wire:model="first_name" required dirty autocomplete="given-name" />
            <x-form.input name="last_name" type="text" :label="__('general.input.last_name')" :placeholder="__('general.input.last_name_placeholder')" wire:model="last_name" required dirty autocomplete="family-name" />
            <x-form.input name="email" type="email" :label="__('general.input.email')" :placeholder="__('general.input.email_placeholder')" required wire:model="email" dirty autocomplete="email" />
            <x-form.properties :custom_properties="$custom_properties" :properties="$properties" dirty />
        </div>
        <x-button.primary type="submit" wire:target="submit" wire:loading.attr="disabled">{{ __('general.update') }}</x-button.primary>
    </form>
</div>
