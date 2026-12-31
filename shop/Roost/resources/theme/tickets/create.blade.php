@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width space-y-5 py-6">
    <h1 class="text-[1.625rem] leading-tight font-bold">{{ __('ticket.create_ticket') }}</h1>
    <form wire:submit.prevent="create" {{ Ui::at('Card', [], 'root', 'space-y-5 p-6') }}>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input wire:model="subject" :label="__('ticket.subject')" name="subject" required divClass="sm:col-span-2" />
            @if (count($departments) > 0)
            <x-form.select wire:model="department" :label="__('ticket.department')" name="department" required>
                <option value="">{{ __('ticket.select_department') }}</option>
                @foreach ($departments as $department) <option value="{{ $department }}">{{ $department }}</option> @endforeach
            </x-form.select>
            @endif
            <x-form.select wire:model="priority" :label="__('ticket.priority')" name="priority" required>
                <option value="">{{ __('ticket.select_priority') }}</option>
                @foreach (['low', 'medium', 'high'] as $one) <option value="{{ $one }}">{{ __("ticket.$one") }}</option> @endforeach
            </x-form.select>
            @if (count($services))
            <x-form.select wire:model="service" :label="__('ticket.service')" name="service">
                <option value="">{{ __('ticket.select_service') }}</option>
                @foreach ($services as $one) <option value="{{ $one->id }}">{{ implode(' · ', array_unique([$one->label, $one->product->name, __('services.statuses.'.$one->status)])) }}</option> @endforeach
            </x-form.select>
            @endif
        </div>
        <div>
            <label for="editor" class="text-sm font-medium">{{ __('ticket.initial_message') }} <span class="text-destructive" aria-hidden="true">*</span></label>
            <div wire:ignore><textarea id="editor"></textarea></div>
            <x-easymde-editor />
            @error('message') <p class="mt-1.5 text-xs text-destructive">{{ $message }}</p> @enderror
        </div>
        @include('roost::parts.files')
        <x-button.primary type="submit" wire:target="create,attachments" wire:loading.attr="disabled">{{ __('ticket.create') }}</x-button.primary>
    </form>
</div>
