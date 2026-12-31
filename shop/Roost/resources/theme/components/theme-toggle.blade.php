@use('Paymenter\Extensions\Others\Roost\Ui')
<button type="button" data-roost-scheme class="roost-item" title="{{ __('roost::shop.scheme') }}" aria-label="{{ __('roost::shop.scheme') }}">
    {{ Ui::icon('sun', 'size-4.5 shrink-0 roost-if-dark') }}{{ Ui::icon('moon', 'size-4.5 shrink-0 roost-if-light') }}
</button>
