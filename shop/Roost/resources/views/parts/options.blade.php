{{-- The questions Paymenter keeps for a product. $options, $plan --}}
@foreach ($options as $option)
@php
    $cost = fn ($one) => $one->price(billing_period: $plan->billing_period, billing_unit: $plan->billing_unit);
    $priced = $option->children->contains(fn ($one) => ! $cost($one)->is_free);
    $list = $option->children->mapWithKeys(fn ($one) => [$one->id => [$one->name, $priced && ($price = $cost($one))->available && ! $price->is_free ? (string) $price : null]])->all();
@endphp
{{-- Paymenter asks for these always and never says so. --}}
@include('roost::parts.option', ['config' => (object) [...$option->only(['type', 'name', 'label', 'description', 'default', 'placeholder']), 'children' => $option->children, 'required' => in_array($option->type, ['text', 'number'], true)], 'name' => 'configOptions.'.$option->id])
@endforeach
