@use('Paymenter\Extensions\Others\Roost\Shelf')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php $one = Shelf::product($product); @endphp
<div class="page-width space-y-6 py-6">
    <header class="roost-head flex flex-col justify-end p-3 sm:p-4">
        @include('roost::parts.art', ['src' => $one['hero'], 'width' => 1900, 'lazy' => false, 'class' => 'absolute inset-0'])
        <div class="roost-plate relative flex flex-wrap items-center gap-x-8 gap-y-4 px-5 py-4">
            <div class="min-w-0 flex-1 basis-60">
                <h1 class="text-3xl leading-tight font-bold">{{ $product->name }}</h1>
                @if ($one['price']) <p class="mt-1 font-medium text-accent tabular-nums">{{ $one['price'] }}</p> @endif
            </div>
            @if ($one['sold']) <a href="{{ route('products.checkout', ['category' => $category, 'product' => $product->slug]) }}" wire:navigate class="roost-key" data-shape="square" data-tone="main">{{ __('roost::shop.start') }} {{ Ui::icon('arrow-right', 'size-5 rtl:-scale-x-100') }}</a>
            @else <p class="text-sm text-muted-foreground">{{ __('roost::shop.gone') }}</p> @endif
        </div>
    </header>
    @if ($product->description) <div {{ Ui::at('Card', [], 'root', 'prose p-6') }}>{!! $product->description !!}</div> @endif
</div>
