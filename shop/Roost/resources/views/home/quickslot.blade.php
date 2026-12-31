{{-- Quickslot: one question and one list that gets shorter with every letter. --}}
@use('Paymenter\Extensions\Others\Roost\Design')
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="page-width qui" x-data="{ ask: '', has(name) { return name.toLowerCase().includes(this.ask.trim().toLowerCase()) } }">
    <h1><label for="qui-ask">{{ str_replace(':name', config('app.name'), Design::get('shopTitle') ?: __('roost::shop.quickslot')) }}</label></h1>
    <input id="qui-ask" type="search" x-model="ask" autocomplete="off" spellcheck="false" placeholder="{{ $shelf[0]['name'] ?? '' }}" x-on:keydown.enter.prevent="[...$refs.list.children].find((one) => one.style.display !== 'none')?.querySelector('a').click()">
    <ul x-ref="list">
        @foreach ($shelf as $one)
        <li wire:key="{{ $one['key'] }}" x-show="has(@js($one['name'].' '.$one['words']))">
            <a href="{{ $one['url'] }}" wire:navigate>
                <span class="roost-picture relative block overflow-hidden">@include('roost::parts.art', ['src' => $one['wide'], 'class' => 'absolute inset-0 size-full object-cover'])</span>
                <strong>{{ $one['name'] }}</strong>
                <span class="qui-line">{{ $one['line'] }}</span>
                <span class="tabular-nums">{{ $one['sold'] ? ($one['price'] ?? '') : __('roost::shop.gone') }}</span>
            </a>
        </li>
        @endforeach
    </ul>
</div>
