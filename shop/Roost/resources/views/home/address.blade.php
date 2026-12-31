{{-- Address: the name first. What somebody writes here waits for them in the order (shop.ts puts it into the field for the name). --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
@php $first = $shelf[0] ?? null; @endphp
<div class="page-width adr pb-10" x-data="{ name: '', end: '.com', get whole() { return (this.name.trim().toLowerCase().replace(/\s+/g, '-') || '{{ __('roost::shop.yours') }}') + (this.name.includes('.') ? '' : this.end) }, get big() { return Math.max(2.6, Math.min(8.6, 74 / Math.max(8, this.whole.length))) + 'rem' } }" x-effect="name.trim() && sessionStorage.setItem('roost-name', whole)">
    <h1>{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.address')) }}</h1>
    <div class="adr-box" x-bind:style="innerWidth >= 1024 && { '--big': big }" x-on:click="$refs.name.focus()">
        <div class="adr-write" dir="ltr"><input x-ref="name" x-model="name" maxlength="40" spellcheck="false" autocomplete="off" autocapitalize="none" placeholder="{{ __('roost::shop.yours') }}" aria-label="{{ __('roost::shop.address') }}"><span x-show="! name.includes('.')" x-text="end">.com</span></div>
        @if ($first) <a href="{{ $first['url'] }}" wire:navigate {{ Ui::at('Button', ['size' => 'large'], 'root', 'shrink-0 text-center') }}>{{ __('roost::shop.start') }}</a> @endif
    </div>
    <div class="adr-ends" dir="ltr">
        @foreach (['.com', '.net', '.org', '.shop', '.gg', '.dev'] as $end)
        <button type="button" x-on:click="end = '{{ $end }}'; name = name.split('.')[0]" x-bind:aria-pressed="end === '{{ $end }}' && ! name.includes('.')">{{ $end }}</button>
        @endforeach
    </div>
    <div class="adr-low">
        <div class="adr-page"><p dir="ltr">{{ Ui::icon('globe', 'size-4.5 shrink-0') }} <span x-text="whole">{{ __('roost::shop.yours') }}.com</span></p>
            <div><roost-world class="roost-art" aria-hidden="true" data-words="web" data-seed="{{ config('app.name') }}" data-scene="avenue" data-width="640"></roost-world><strong x-text="name.trim().split('.')[0] || '{{ __('roost::shop.yours') }}'">{{ __('roost::shop.yours') }}</strong></div>
        </div>
        <div class="adr-list">
            <h2>{{ Design::get('shopText') ?: __('roost::shop.lunch') }}</h2>
            @foreach ($shelf as $one)
            <a href="{{ $one['url'] }}" wire:navigate><span>{{ $one['name'] }}</span><span class="tabular-nums">{{ $one['sold'] ? $one['amount'] : __('roost::shop.gone') }}</span></a>
            @endforeach
        </div>
    </div>
</div>
