@props(['name', 'label' => null, 'options' => [], 'selected' => null, 'multiple' => false, 'required' => false, 'divClass' => null, 'hideRequiredIndicator' => false, 'id' => null])
<div class="w-full space-y-1.5 {{ $divClass }}">
    @include('roost::parts.label', ['for' => $id ?? $name])
    <select id="{{ $id ?? $name }}" name="{{ $name }}{{ $multiple ? '[]' : '' }}" @if ($multiple) multiple @endif {{ $attributes->merge(['class' => 'roost-select w-full']) }} @required($required)>
        @if (count($options) === 0) {{ $slot }} @else
        @foreach ($options as $key => $option)
        @php $value = is_array($options) ? $option : $key; @endphp
        <option value="{{ $value }}" @selected($multiple ? in_array($key, (array) $selected) : $selected == $option)>{{ $option }}</option>
        @endforeach
        @endif
    </select>
    @if ($multiple) <p class="text-xs text-muted-foreground">{{ __('common.select_multiple_tip') }}</p> @endif
    @include('roost::parts.error')
</div>
