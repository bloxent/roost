{{-- The panel's sign-in page (SignInLayout.tsx) around the shop's forms. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@php
    $name = config('app.name'); $side = Design::get('signin') === 'side';
    $form = Design::get('signinForm'); $words = Design::get('signinWords');
    $rows = ['t' => 'justify-start', 'm' => 'justify-center', 'b' => 'justify-end'];
    $columns = ['l' => 'items-start text-start', 'c' => 'items-center text-center', 'r' => 'items-end text-end'];
    $at = fn (string $spot): string => $rows[$spot[0]].' '.$columns[$spot[1]];
    $spot = $words === 'none' ? null : ($words === 'form' || (! $side && $words === $form) ? 'form' : $words);
    $title = Design::get('signinTitle') ?: $name;
    $letters = max(8, ...array_map(mb_strlen(...), preg_split('/\s+/', $title)));
@endphp
<div class="flex min-h-dvh flex-col">
<div class="roost roost-signin relative isolate flex min-h-full flex-1 flex-col {{ $side ? ($form[1] === 'l' ? 'lg:flex-row-reverse' : 'lg:flex-row') : '' }}" data-signin="{{ Design::get('signin') }}">
    <div class="roost-back" aria-hidden="true"></div>
    @if ($side)
    <section class="relative isolate flex min-h-64 flex-col overflow-hidden p-6 lg:w-(--roost-signin-split,56%) lg:p-10 {{ $spot && $spot !== 'form' ? $at($spot) : '' }}">
        @include('roost::parts.enter-picture', ['width' => 640]) @if ($spot && $spot !== 'form') @include('roost::parts.enter-words') @endif
    </section>
    @else
        @include('roost::parts.enter-picture', ['width' => 1100])
        @if ($spot && $spot !== 'form') <div class="flex flex-col p-6 pb-0 lg:pointer-events-none lg:absolute lg:inset-0 lg:p-12 {{ $at($spot) }}">@include('roost::parts.enter-words')</div> @endif
    @endif
    <div class="flex flex-1 flex-col p-6 lg:p-12 max-lg:items-center {{ $side ? $rows[$form[0]].' items-center' : preg_replace('/text-\w+/', '', $at($form)) }}">
        <main class="roost-signin-form w-full space-y-4" @if ($side && Design::get('signinFace') === 'bare') data-bare @endif>
            @if ($spot === 'form') @include('roost::parts.enter-words') @endif
            {{ $slot }}
            <p class="roost-plate mx-auto flex w-fit items-center gap-1 px-3"><a href="{{ route('home') }}" wire:navigate class="text-sm text-muted-foreground no-underline transition-colors hover:text-foreground">{{ __('roost::shop.back') }}</a><x-theme-toggle /></p>
        </main>
    </div>
</div>
</div>
