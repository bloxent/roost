{{-- A page that is not there, or one that broke. --}}
@use('Paymenter\Extensions\Others\Roost\Ui')
<x-app-layout>
    <x-slot name="title">{{ $title }}</x-slot>
    <div class="page-width py-6">
        <section {{ Ui::at('Card', [], 'root', 'max-w-2xl p-8') }}>
            <h1 class="text-3xl leading-tight font-bold">{{ $title }}</h1>
            <p class="mt-3 text-muted-foreground">{{ $words }}</p>
            <a href="{{ route('home') }}" {{ Ui::at('Button', ['color' => 'primary', 'size' => 'small'], 'root', 'mt-6 no-underline') }}>{{ __('roost::shop.page.home') }}</a>
        </section>
    </div>
</x-app-layout>
