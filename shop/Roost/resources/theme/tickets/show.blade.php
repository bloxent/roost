{{-- A talk with the people of the shop. What was said on one side, what it is about on the other. --}}
@use('Paymenter\Extensions\Others\Roost\Ui')
@php
    $tone = ['open' => 'waiting', 'replied' => 'running'][$ticket->status] ?? 'off';
    $facts = array_filter([__('ticket.priority') => Lang::has("ticket.$ticket->priority") ? __("ticket.$ticket->priority") : ucfirst((string) $ticket->priority), __('ticket.department') => $ticket->department, __('ticket.service') => $ticket->service?->label, __('ticket.created_at') => $ticket->created_at->translatedFormat('j M Y')]);
@endphp
<div class="page-width space-y-5 py-6">
    <h1 class="text-[1.625rem] leading-tight font-bold break-words"><bdi>{{ $ticket->subject }}</bdi></h1>
    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_19rem]">
        <div class="min-w-0 space-y-5">
            <ol class="roost-rows" wire:poll.10s>
                @foreach ($ticket->messages()->with(['user', 'attachments'])->get() as $message)
                @php $mine = $message->user_id === $ticket->user_id; @endphp
                <li wire:key="message-{{ $message->id }}" class="roost-said" data-mine="{{ $mine ? 'yes' : 'no' }}">
                    <div class="flex items-center gap-3">
                        <img src="{{ \Paymenter\Extensions\Others\Roost\Faces::of($message->user) }}" alt="" class="size-9 rounded-lg object-cover">
                        <p class="min-w-0"><bdi class="block truncate font-semibold">{{ $message->user->name }}</bdi><time datetime="{{ $message->created_at->toIso8601String() }}" class="text-sm text-muted-foreground">{{ $message->created_at->diffForHumans() }}</time></p>
                    </div>
                    <div class="prose mt-3 max-w-full break-words">{!! Str::markdown($message->message, ['html_input' => 'escape', 'allow_unsafe_links' => false, 'renderer' => ['soft_break' => '<br>']]) !!}</div>
                    @if ($message->attachments->isNotEmpty())
                    <div class="mt-3 flex flex-wrap gap-2.5">
                        @foreach ($message->attachments as $file)
                        <a href="{{ route('tickets.attachments.show', $file) }}" class="max-w-full text-sm font-medium text-accent underline-offset-4 hover:underline">@if ($file->canPreview())<img src="{{ route('tickets.attachments.show', $file) }}" alt="{{ $file->filename }}" loading="lazy" class="max-h-72 max-w-full rounded-lg">@else<span class="inline-flex max-w-full items-center gap-2">{{ Ui::icon('download', 'size-4 shrink-0') }} <bdi class="truncate">{{ $file->filename }}</bdi></span>@endif</a>
                        @endforeach
                    </div>
                    @endif
                </li>
                @endforeach
            </ol>
            <form wire:submit.prevent="save" {{ Ui::at('Card', [], 'root', 'space-y-5 p-6') }}>
                <div>
                    <label for="editor" class="text-sm font-medium">{{ __('ticket.reply') }}</label>
                    <div wire:ignore><textarea id="editor"></textarea></div>
            <x-easymde-editor />
                    @error('message') <p class="mt-1.5 text-xs text-destructive">{{ $message }}</p> @enderror
                </div>
                @include('roost::parts.files')
                <x-button.primary type="submit" wire:target="save,attachments" wire:loading.attr="disabled">{{ __('ticket.reply') }}</x-button.primary>
            </form>
        </div>
        <aside {{ Ui::at('Card', [], 'root', 'order-first space-y-5 p-6 lg:sticky lg:top-6 lg:order-last') }}>
            <p class="flex items-center justify-between gap-3"><span class="text-sm text-muted-foreground">#{{ $ticket->id }}</span><span class="roost-sign px-0" data-tone="{{ $tone }}">{{ __('roost::shop.state.'.$ticket->status) }}</span></p>
            <dl class="space-y-2 text-sm">@foreach ($facts as $name => $value)<div class="flex justify-between gap-4"><dt class="text-muted-foreground">{{ $name }}</dt><dd class="min-w-0 text-end font-medium break-words"><bdi>{{ $value }}</bdi></dd></div>@endforeach</dl>
            @if (! config('settings.ticket_client_closing_disabled', false) && $ticket->status !== 'closed')
            <x-button.secondary class="w-full" x-on:click.prevent="$store.confirmation.confirm({ title: {{ Js::from(__('ticket.close_ticket')) }}, message: {{ Js::from(__('ticket.close_ticket_confirmation')) }}, confirmText: {{ Js::from(__('common.confirm')) }}, cancelText: {{ Js::from(__('common.cancel')) }}, callback: () => $wire.closeTicket() })">{{ __('ticket.close_ticket') }}</x-button.secondary>
            @endif
        </aside>
    </div>
</div>
