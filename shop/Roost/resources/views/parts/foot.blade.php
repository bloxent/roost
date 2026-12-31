@use('Paymenter\Extensions\Others\Roost\Design')
<footer class="roost-foot">
    {!! hook('roost.foot') !!}
    @if (Design::get('footer'))
    <p class="page-width pb-6 text-center text-xs text-muted-foreground">{{ Design::get('footer') }}</p>
    @endif
    @if (config('settings.tos'))
    <p class="page-width pb-3 text-center text-xs text-muted-foreground"><a href="{{ config('settings.tos') }}" class="underline-offset-4 hover:text-foreground hover:underline">{{ __('product.tos') }}</a></p>
    @endif
    <p class="page-width pb-6 text-center text-xs text-muted-foreground" dir="ltr">
        Bloxent by <a href="https://zrzur.com" target="_blank" rel="noopener noreferrer" class="underline-offset-4 hover:text-foreground hover:underline">zrzur.com</a> &copy; 2026
    </p>
</footer>
