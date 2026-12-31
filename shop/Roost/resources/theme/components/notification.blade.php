@use('Paymenter\Extensions\Others\Roost\Ui')
<div class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4" x-data role="status" aria-live="polite">
    <template x-for="one in $store.notifications.notifications" :key="one.id">
        <button type="button" x-show="one.show" x-transition.opacity x-on:click="$store.notifications.removeNotification(one.id)" class="roost-note pointer-events-auto" x-bind:data-kind="one.type">
            <span x-text="one.message"></span>
        </button>
    </template>
</div>
