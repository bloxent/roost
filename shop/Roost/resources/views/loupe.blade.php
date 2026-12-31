@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
{{-- Loupe. Nothing of the page around it: whatever somebody does to the shop, this page stays as it is. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if(in_array(app()->getLocale(), config('app.rtl_locales'))) dir="rtl" @endif class="{{ Design::get('firstLook') }}" data-theme="roost" data-side="shop" {{ Ui::attributes(Design::attributes()) }}>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Loupe · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ Ui::asset('shop.css') }}">
    <link rel="stylesheet" href="{{ Ui::asset('loupe/loupe.css') }}">
    <style>{!! Design::style() !!}</style>
    <script type="application/json" id="roost-loupe">{!! json_encode($given, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="module" src="{{ Ui::asset('loupe/studio.js') }}"></script>
</head>
<body class="min-h-dvh bg-background font-sans text-foreground antialiased"><div id="roost-studio"></div></body>
</html>
