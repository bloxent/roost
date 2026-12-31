<div class="page-width space-y-5 py-6">
    <x-navigation.breadcrumb />
    @if (count($services)) @include('roost::parts.services')
    @else @include('roost::parts.none', ['words' => __('services.no_services')]) @endif
    {{ $services->links() }}
</div>
