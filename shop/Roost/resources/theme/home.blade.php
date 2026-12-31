@use('Paymenter\Extensions\Others\Roost\Ui')
@php $shelf = \Paymenter\Extensions\Others\Roost\Shelf::of($categories); @endphp
<div>
    @includeFirst(['roost::home.'.Ui::style(), 'roost::home.roost'])
    {!! hook('pages.home') !!}
</div>
