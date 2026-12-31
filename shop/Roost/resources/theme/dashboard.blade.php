@php $me = auth()->user(); @endphp
<div class="page-width space-y-9 py-6">
    <h1 class="text-[1.625rem] leading-tight font-bold">{{ __('roost::shop.hello', ['name' => $me->first_name ?: $me->name]) }}</h1>
    <section>
        <div class="mb-3.5 flex flex-wrap items-baseline gap-x-3"><h2 class="text-xl font-bold">{{ __('dashboard.active_services') }}</h2><span class="flex-1 text-muted-foreground tabular-nums">{{ $me->services()->where('status', 'active')->count() }}</span><a href="{{ route('services') }}" wire:navigate class="roost-more">{{ __('dashboard.view_all') }}</a></div>
        <livewire:services.widget status="active" />
    </section>
    <div class="grid items-start gap-9 lg:grid-cols-2">
    <section>
        <div class="mb-3.5 flex flex-wrap items-baseline gap-x-3"><h2 class="text-xl font-bold">{{ __('dashboard.unpaid_invoices') }}</h2><span class="flex-1 text-muted-foreground tabular-nums">{{ $me->invoices()->where('status', 'pending')->count() }}</span><a href="{{ route('invoices') }}" wire:navigate class="roost-more">{{ __('dashboard.view_all') }}</a></div>
        <livewire:invoices.widget :limit="3" />
    </section>
    @if (! config('settings.tickets_disabled', false))
    <section>
        <div class="mb-3.5 flex flex-wrap items-baseline gap-x-3"><h2 class="text-xl font-bold">{{ __('dashboard.open_tickets') }}</h2><span class="flex-1 text-muted-foreground tabular-nums">{{ $me->tickets()->where('status', '!=', 'closed')->count() }}</span><a href="{{ route('tickets.create') }}" wire:navigate class="roost-more">{{ __('ticket.create_ticket') }}</a><a href="{{ route('tickets') }}" wire:navigate class="roost-more">{{ __('dashboard.view_all') }}</a></div>
        <livewire:tickets.widget />
    </section>
    @endif
    </div>
    {!! hook('pages.dashboard') !!}
</div>
