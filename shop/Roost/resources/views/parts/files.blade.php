{{-- Files for a ticket: drop them or choose them. --}}
@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="space-y-1.5" x-data="{
        over: false, files: [], going: false, part: 0,
        drop(event) { this.over = false; if (event.dataTransfer.files.length) { this.$refs.files.files = event.dataTransfer.files; this.$refs.files.dispatchEvent(new Event('change')); } },
        without(at) { const rest = new DataTransfer(); [...this.$refs.files.files].forEach((file, n) => n !== at && rest.items.add(file)); this.$refs.files.files = rest.files; this.$refs.files.dispatchEvent(new Event('change')); },
        init() { this.$watch('$wire.attachments', (value) => { if (! value.length && ! this.going) this.files = []; }); }
    }" x-on:livewire-upload-start="going = true" x-on:livewire-upload-finish="going = false; part = 0" x-on:livewire-upload-progress="part = $event.detail.progress" x-on:livewire-upload-error="going = false; files = []; part = 0" x-on:livewire-upload-cancel="going = false; part = 0">
    <span class="block text-sm font-medium">{{ __('ticket.attachments') }}</span>
    <label for="attachments" class="roost-drop" x-bind:data-over="over" x-on:dragover.prevent="over = true" x-on:dragleave.prevent="over = false" x-on:drop.prevent="drop($event)">
        <span x-show="! going"><span class="font-semibold text-accent">{{ __('ticket.upload_attachments') }}</span> {{ __('ticket.or_drag_and_drop') }} <span class="mt-0.5 block text-xs text-muted-foreground">{{ __('ticket.files_max') }}</span></span>
        <span x-show="going" x-cloak role="status">{{ __('ticket.uploading_files') }} <bdi class="tabular-nums" x-text="part + ' %'"></bdi><span class="roost-goes"><span x-bind:style="{ width: part + '%' }"></span></span></span>
    </label>
    <input id="attachments" type="file" multiple name="attachments[]" class="sr-only" wire:model.live="attachments" x-ref="files" x-on:change="files = [...$event.target.files].map((file) => file.name)">
    <ul x-show="files.length" x-cloak class="space-y-1 pt-1 text-sm" aria-label="{{ __('ticket.selected_files') }}">
        <template x-for="(name, at) in files" :key="at + name"><li class="flex items-center gap-2"><bdi class="min-w-0 flex-1 truncate" x-text="name"></bdi><button type="button" class="cursor-pointer p-1 text-muted-foreground hover:text-foreground" aria-label="{{ __('product.remove') }}" x-on:click="without(at)">{{ Ui::icon('x', 'size-4') }}</button></li></template>
    </ul>
    @foreach (['attachments', 'attachments.*'] as $field) @error($field) <p class="text-xs text-destructive">{{ $message }}</p> @enderror @endforeach
</div>
