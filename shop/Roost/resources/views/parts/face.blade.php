{{-- Somebody's own picture. It is cut to a square and made small in the browser, before it is sent. --}}
@use('Paymenter\Extensions\Others\Roost\Faces')
@use('Paymenter\Extensions\Others\Roost\Ui')
<section {{ Ui::at('Card', [], 'root', 'flex flex-wrap items-center gap-5 p-6') }} wire:ignore data-roost-own-face data-to="{{ route('roost.face') }}" data-bad="{{ __('roost::shop.face.bad') }}">
    <img src="{{ Faces::of(auth()->user()) }}" alt="" width="80" height="80" class="size-20 shrink-0 rounded-xl object-cover" data-roost-face>
    <div class="min-w-0 flex-1 basis-56">
        <h2 class="text-lg font-bold">{{ __('roost::shop.face.head') }}</h2>
        <p class="mt-1 text-sm text-muted-foreground">{{ __('roost::shop.face.who') }}</p>
        <p class="mt-1 text-sm text-destructive" role="alert" data-say hidden></p>
    </div>
    <div class="flex flex-wrap gap-2.5">
        <label {{ Ui::at('Button', [], 'root', 'cursor-pointer') }}>{{ __('roost::shop.face.choose') }}<input type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="sr-only"></label>
        <button type="button" {{ Ui::at('Button', ['color' => 'grey']) }} data-off @if (Faces::own(auth()->user()) === null) hidden @endif>{{ __('roost::shop.face.off') }}</button>
    </div>
</section>
