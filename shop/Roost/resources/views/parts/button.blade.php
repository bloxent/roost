@use('Paymenter\Extensions\Others\Roost\Ui')
@php $submit = $attributes->get('type') === 'submit'; $wait = $attributes->only('wire:target'); @endphp
<button {{ $attributes->merge(['type' => 'button', ...Ui::piece('Button', ['color' => $color, 'size' => 'small'])]) }}>
    @if ($submit)
    <span class="absolute inset-0 hidden items-center justify-center" wire:loading.class.remove="hidden" wire:loading.class="flex" {{ $wait }}><span class="roost-wait" role="status"><span class="sr-only">{{ __('common.loading') }}</span></span></span>
    <span class="inline-flex items-center justify-center gap-2" wire:loading.class="invisible" {{ $wait }}>{{ $slot }}</span>
    @else
    <span class="inline-flex items-center justify-center gap-2">{{ $slot }}</span>
    @endif
</button>
