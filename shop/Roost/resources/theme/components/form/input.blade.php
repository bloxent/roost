@props(['name', 'label' => null, 'required' => false, 'divClass' => null, 'class' => null, 'placeholder' => null, 'id' => null, 'type' => null, 'hideRequiredIndicator' => false, 'dirty' => false])
@use('Paymenter\Extensions\Others\Roost\Ui')
@php $wrong = $errors->has($name); @endphp
<div class="w-full space-y-1.5 {{ $divClass }}">
    @include('roost::parts.label', ['for' => $id ?? $name])
    <input type="{{ $type ?? 'text' }}" id="{{ $id ?? $name }}" name="{{ $name }}" placeholder="{{ $placeholder ?? '' }}" {{ Ui::at('Input', ['error' => $wrong], 'root', ($type === 'color' ? 'h-11 p-1 ' : '').$class) }}
        @if ($wrong) aria-invalid="true" aria-describedby="{{ $name }}-help" @endif
        @if ($dirty && $attributes->has('wire:model')) wire:dirty.class="!border-warning" @endif {{ $attributes }} @required($required)>
    @include('roost::parts.error')
</div>
