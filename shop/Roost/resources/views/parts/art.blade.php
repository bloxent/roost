{{-- A real picture where there is one, else the landscape the panel draws for the same words. --}}
@if ($src)
<img src="{{ $src }}" alt="" class="roost-art {{ $class ?? '' }}" @if ($lazy ?? true) loading="lazy" @endif decoding="async">
@else
<roost-world class="roost-art {{ $class ?? '' }}" aria-hidden="true" data-words="{{ $one['words'] }}" data-seed="{{ $one['key'] }}" data-width="{{ $width ?? 560 }}"></roost-world>
@endif
