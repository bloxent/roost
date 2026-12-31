@use('Paymenter\Extensions\Others\Roost\Shelf')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php $hero = ['words' => $category->name, 'key' => 'Category'.$category->id]; $under = $childCategories->map(Shelf::category(...))->all(); $worlds = Ui::style() === 'roost'; @endphp
<div class="page-width space-y-6 py-6">
    <header class="roost-head flex flex-col justify-end p-3 sm:p-4">
        @include('roost::parts.art', ['one' => $hero, 'src' => Ui::picture($category), 'width' => 1900, 'lazy' => false, 'class' => 'absolute inset-0'])
        <div class="roost-plate relative max-w-2xl px-5 py-4">
            <h1 class="text-3xl leading-tight font-bold">{{ $category->name }}</h1>
            @if ($category->description) <div class="prose mt-1 text-base text-muted-foreground">{!! $category->description !!}</div> @endif
        </div>
    </header>
    @if ($under) @include('roost::parts.tiles', ['rows' => $under]) @endif
    @if (count($products))
    <div class="roost-plans">
        @foreach ($products as $product)
        @php $one = Shelf::product($product); @endphp
        <article {{ Ui::at('Card', [], 'root', 'roost-price-card flex flex-col p-5') }}>
            @if ($worlds)
            <div class="roost-scene roost-price-art relative">@include('roost::parts.art', ['src' => $one['wide'], 'class' => 'absolute inset-0']) <span class="roost-sign roost-plate absolute start-3 top-3" data-tone="{{ $one['sold'] ? 'running' : 'off' }}">{{ __('roost::shop.'.($one['sold'] ? 'here' : 'gone')) }}</span></div>
            @endif
            <h2 class="text-xl font-bold">{{ $product->name }}</h2>
            @if ($one['price']) <p class="roost-price mt-3 tabular-nums">{{ $one['amount'] }} <small>{{ $one['each'] }}</small></p> @endif
            @if ($one['facts']) @include('roost::parts.facts', ['facts' => $one['facts'], 'class' => 'mt-4']) @endif
            @if ($product->description) <div class="prose mt-3 text-sm text-muted-foreground">{!! $product->description !!}</div> @endif
            <div class="mt-auto pt-5">
                @if ($one['sold'])
                <a href="{{ route('products.checkout', ['category' => $product->category, 'product' => $product->slug]) }}" wire:navigate {{ Ui::at('Button', ['size' => 'large'], 'root', 'block text-center') }}>{{ __('roost::shop.start') }}</a>
                @else
                <p class="py-2 text-sm text-muted-foreground">{{ __('roost::shop.gone') }}</p>
                @endif
            </div>
        </article>
        @endforeach
    </div>
    @endif
</div>
