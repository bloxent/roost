@props(['href', 'spa' => true])
@use('Paymenter\Extensions\Others\Roost\Ui')
<a href="{{ $href }}" @if ($spa) wire:navigate @endif @if ($href === request()->url()) aria-current="page" @endif {{ $attributes->merge(['class' => 'roost-choice']) }}>{{ $slot }}</a>
