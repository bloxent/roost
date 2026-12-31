{{-- One question of an order. $config, $name, $plan (or null when nothing has a price of its own), $list [value => [words, price]] --}}
@php $own = in_array($config->type, ['select', 'radio'], true); $label = __($config->label ?? $config->name); $required = (bool) ($config->required ?? false); @endphp
@if ($config->type === 'radio')
<fieldset class="space-y-1.5">
    <legend class="mb-1.5 text-sm font-medium">{{ $label }} @if ($required) <span class="text-destructive" aria-hidden="true">*</span> @endif</legend>
    <div class="grid gap-2.5 sm:grid-cols-2">
        @foreach ($list as $value => [$words, $price])
        <label class="roost-choose"><input type="radio" class="sr-only" name="{{ $name }}" value="{{ $value }}" wire:model.live="{{ $name }}"><span class="min-w-0 flex-1 font-semibold break-words"><bdi>{{ $words }}</bdi></span>@if ($price)<span class="shrink-0 text-sm text-muted-foreground tabular-nums"><bdi>{{ $price }}</bdi></span>@endif</label>
        @endforeach
    </div>
    @include('roost::parts.error')
    @if ($config->description ?? null) @include('roost::parts.option-help') @endif
</fieldset>
@elseif ($config->type === 'select')
<div class="space-y-1.5">
    <x-form.select :name="$name" :label="$label" :required="$required" :multiple="$config->multiple ?? false" wire:model.live="{{ $name }}">
        @foreach ($list as $value => [$words, $price]) <option value="{{ $value }}">{{ "\u{2068}$words\u{2069}" }}{{ $price ? " · \u{2068}$price\u{2069}" : '' }}</option> @endforeach
    </x-form.select>
    @if ($config->description ?? null) @include('roost::parts.option-help') @endif
</div>
@elseif ($config->type === 'slider' && count($list))
<div x-data="{ all: {{ Js::from(array_map(fn ($id, $one) => [(string) $id, ...$one], array_keys($list), $list)) }}, at: 0, take() { this.at = Math.max(0, this.all.findIndex((one) => one[0] === String($wire.get('{{ $name }}')))); }, init() { this.take(); this.$wire.$watch('{{ $name }}', () => this.take()); } }">
    <div class="flex items-baseline justify-between gap-4"><label for="{{ $name }}" class="text-sm font-medium">{{ $label }}</label><p class="text-end" aria-live="polite"><bdi class="font-semibold" x-text="all[at][1]"></bdi><span class="text-sm text-muted-foreground tabular-nums" x-show="all[at][2]"> · <bdi x-text="all[at][2]"></bdi></span></p></div>
    <input type="range" id="{{ $name }}" min="0" max="{{ count($list) - 1 }}" step="1" class="roost-range mt-3" x-model.number="at" x-on:change="$wire.set('{{ $name }}', all[at][0])" x-bind:aria-valuetext="all[at][1]">
    @if (count($list) <= 7) <div class="mt-1.5 flex justify-between gap-2 text-xs text-muted-foreground" aria-hidden="true">@foreach ($list as [$words])<bdi>{{ $words }}</bdi>@endforeach</div> @endif
    @include('roost::parts.error')
    @if ($config->description ?? null) @include('roost::parts.option-help') @endif
</div>
@elseif ($config->type === 'checkbox')
<div class="space-y-1.5">
    @php $price = array_values($list ?? [])[0][1] ?? null; @endphp
    <x-form.checkbox :name="$name" :required="$required" wire:model.live="{{ $name }}"><span class="font-medium">{{ $label }}</span>@if ($price)<span class="text-muted-foreground tabular-nums"> · <bdi>{{ $price }}</bdi></span>@endif</x-form.checkbox>
    @if ($config->description ?? null) @include('roost::parts.option-help') @endif
</div>
@else
<x-form.configoption :config="$config" :name="$name" :showPriceTag="$priced ?? false" :plan="$plan ?? null" />
@endif
