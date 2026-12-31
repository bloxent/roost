{{-- Inkline: a page of a comic. The first panel says who we are, then one panel for each thing. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width space-y-4 py-6">
    <header class="roost-panel ink-first"><h1>{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.inkline')) }}</h1><p>{{ Design::get('shopText') ?: __('roost::shop.soon') }}</p></header>
    @include('roost::parts.tiles', ['rows' => $shelf])
</div>
