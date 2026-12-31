<div>
    @if (count($services)) @include('roost::parts.services')
    @else @include('roost::parts.none', ['words' => __('services.no_services')]) @endif
</div>
