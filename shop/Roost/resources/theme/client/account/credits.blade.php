@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width space-y-5 py-6">
    <x-navigation.breadcrumb />
    <section {{ Ui::at('Card', [], 'root', 'p-6') }}>
        @if (($credits = Auth::user()->credits)->isNotEmpty())
        <ul class="flex flex-wrap gap-x-10 gap-y-4">@foreach ($credits as $credit)<li><p class="text-3xl leading-tight font-bold tabular-nums"><bdi>{{ $credit->formattedAmount }}</bdi></p><p class="mt-1 text-sm text-muted-foreground">{{ $credit->currency->code }}</p></li>@endforeach</ul>
        @else <p>{{ __('account.no_credit') }}</p> @endif
    </section>
    <form wire:submit.prevent="addCredit" {{ Ui::at('Card', [], 'root', 'space-y-5 p-6') }}>
        <h2 class="text-lg font-bold">{{ __('account.add_credit') }}</h2>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input x-mask:dynamic="$money($input, '.', '', 2)" name="amount" type="number" :label="__('account.input.amount')" :placeholder="__('account.input.amount_placeholder')" wire:model.live.debounce.250ms="amount" required />
            <x-form.select name="currency" :label="__('account.input.currency')" wire:model.live="currency" required>@foreach (\App\Models\Currency::all() as $one)<option value="{{ $one->code }}">{{ $one->code }}</option>@endforeach</x-form.select>
        </div>
        <fieldset>
            <legend class="mb-1.5 text-sm font-medium">{{ __('product.payment_method') }} <span class="text-destructive" aria-hidden="true">*</span></legend>
            <div class="grid gap-2.5 sm:grid-cols-2">@foreach ($gateways as $one)<label class="roost-choose" wire:key="gateway-{{ $one->id }}"><input type="radio" class="sr-only" name="gateway" value="{{ $one->id }}" wire:model.live="gateway"><span class="min-w-0 flex-1 truncate font-semibold"><bdi>{{ $one->name }}</bdi></span></label>@endforeach</div>
            @error('gateway') <p class="mt-1.5 text-xs text-destructive">{{ $message }}</p> @enderror
        </fieldset>
        <x-button.primary type="submit" wire:target="addCredit" wire:loading.attr="disabled">{{ __('account.add_credit') }}</x-button.primary>
    </form>
</div>
