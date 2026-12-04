@php($notifications = app(\App\Application\Notifications\FlashNotifications::class)->collect(request()->session()))
<div x-data="toastNotifications(@js($notifications))" data-toast-region role="region" aria-label="Notifications" @notify.window="$store.toasts.add($event.detail.type, $event.detail.message)" class="fixed bottom-lg left-lg right-lg sm:bottom-xl sm:left-xl sm:right-auto z-[100] flex max-h-[calc(100dvh-48px)] sm:w-[420px] flex-col gap-sm overflow-y-auto pointer-events-none">
    <template x-for="toast in $store.toasts.items" :key="toast.id">
        <div x-init="mount($el, toast.id)" x-show="toast.visible" x-cloak
             x-transition:enter="transition ease-out duration-150 motion-reduce:transition-none" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
             :role="toast.type === 'error' ? 'alert' : 'status'" :aria-live="toast.type === 'error' ? 'assertive' : 'polite'" aria-atomic="true"
             @mouseenter="$store.toasts.pause(toast.id, 'hovered')" @mouseleave="$store.toasts.resume(toast.id, 'hovered')"
             @focusin="$store.toasts.pause(toast.id, 'focused')" @focusout="if (!$el.contains($event.relatedTarget)) $store.toasts.resume(toast.id, 'focused')"
             :class="{ 'bg-success-container text-on-success-container border-success/30': toast.type === 'success', 'bg-info-container text-on-info-container border-info/30': toast.type === 'info', 'bg-warning-container text-on-warning-container border-warning/30': toast.type === 'warning', 'bg-light-error-container text-light-on-error-container border-light-error/30': toast.type === 'error' }"
             class="pointer-events-auto shrink-0 rounded-md px-lg py-md shadow-md flex items-start gap-md border">
            <span class="shrink-0 rounded p-xs bg-white/50">
                <span x-show="toast.type === 'success'"><x-kmail.icon name="check-circle-2" /></span>
                <span x-show="toast.type === 'info'"><x-kmail.icon name="info" /></span>
                <span x-show="toast.type === 'warning'"><x-kmail.icon name="alert-triangle" /></span>
                <span x-show="toast.type === 'error'"><x-kmail.icon name="alert-circle" /></span>
            </span>
            <div class="min-w-0 flex-1 flex flex-col gap-xs">
                <span class="font-label text-label-md capitalize" x-text="toast.type"></span>
                <p class="font-body text-body-sm whitespace-pre-line break-words" x-text="toast.message"></p>
            </div>
            <button type="button" @click="$store.toasts.dismiss(toast.id)" aria-label="Dismiss notification" class="inline-flex shrink-0 items-center justify-center w-7 h-7 rounded hover:bg-white/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-current"><x-kmail.icon name="x" /></button>
        </div>
    </template>
</div>
