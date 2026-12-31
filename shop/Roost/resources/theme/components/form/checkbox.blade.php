@props(['name', 'label' => null, 'id' => null, 'divClass' => null, 'required' => false])
<div class="{{ $divClass }}">
    <label class="flex cursor-pointer items-start gap-2.5 text-sm" for="{{ $id ?? $name }}">
        <input type="checkbox" name="{{ $name }}" id="{{ $id ?? $name }}" {{ $attributes->except('class') }} @required($required) class="roost-tick">
        <span class="min-w-0">{{ $label ?? $slot }}</span>
    </label>
    @include('roost::parts.error')
</div>
