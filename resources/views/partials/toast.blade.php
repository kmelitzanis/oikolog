{{--
    Toasts and the confirm dialog.

    What the last request flashed is written as JSON, so a form saved without a
    page load can read it from the page that comes back (see resources/js/ui.js).
    `undo_route` gives the toast its Undo button; `toast_note` a second line.
--}}
@php
    $flashErrors = $errors->any();
    $flash = ($message = session('success') ?? session('error') ?? ($flashErrors ? $errors->first() : null)) ? [
        'title'  => $message,
        'note'   => session('toast_note'),
        'undo'   => session('undo_route'),
        'error'  => session()->has('error') || $flashErrors,
        'errors' => $flashErrors,
    ] : null;
@endphp
<script type="application/json" id="flash">{!! json_encode($flash, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
<div id="ui-text" hidden data-failed="{{ __('messages.try_again_failed') }}"></div>

<div x-data="{
        show: false, t: {}, timer: null,
        pop(toast) {
            clearTimeout(this.timer);
            this.t = toast;
            this.show = true;
            if (! toast.error) this.timer = setTimeout(() => this.show = false, toast.undo ? 8000 : 5000);
        },
     }"
     x-init="const flash = JSON.parse(document.getElementById('flash').textContent); if (flash && ! (flash.errors && document.querySelector('[data-errors]'))) $nextTick(() => pop(flash))"
     @toast.window="pop($event.detail)">
    <div x-show="show" x-cloak role="status" aria-live="polite"
         x-transition:enter="transition ease-out duration-250" x-transition:enter-start="opacity-0 translate-y-3" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0"
         class="fixed z-[90] inset-x-3 bottom-[calc(5.75rem+env(safe-area-inset-bottom))] lg:inset-x-auto lg:left-1/2 lg:-ml-[220px] lg:w-[440px] lg:bottom-7
                min-h-[62px] flex items-center gap-2.5 rounded-[31px] py-2 pl-5 pr-2
                bg-slate-900 text-white dark:bg-white dark:text-slate-900 shadow-[0_16px_40px_rgba(12,12,14,0.35)]">
        <span x-show="t.error" class="material-icons-round text-xl text-red-300 dark:text-red-700" aria-hidden="true">error</span>
        <span class="flex-1 min-w-0">
            <span class="block text-[0.9375rem] font-medium leading-snug" x-text="t.title"></span>
            <span x-show="t.note" class="block text-[0.8125rem] opacity-75 truncate" x-text="t.note"></span>
        </span>
        <template x-if="t.undo">
            <form method="POST" :action="t.undo" class="shrink-0" data-inplace>
                @csrf @method('DELETE')
                <button type="submit" class="h-[46px] px-[18px] rounded-full bg-amber-500 text-slate-900 text-sm font-semibold">{{ __('messages.undo') }}</button>
            </form>
        </template>
        <button x-show="! t.undo" type="button" @click="show = false" aria-label="{{ __('messages.close') }}"
                class="shrink-0 w-11 h-11 rounded-full flex items-center justify-center opacity-75 hover:opacity-100">
            <span class="material-icons-round text-xl">close</span>
        </button>
    </div>
</div>

<div x-data="{
        open: false, question: '', ok: '', resolve: null,
        ask(d) { this.question = d.question; this.ok = d.ok || @js(__('messages.confirm_yes')); this.resolve = d.resolve; this.open = true; this.$nextTick(() => this.$refs.no.focus()); },
        answer(yes) { this.open = false; this.resolve?.(yes); this.resolve = null; },
     }"
     @ask-confirm.window="ask($event.detail)" @keydown.escape.window="open && answer(false)">
    <div x-show="open" x-cloak x-transition.opacity.duration.150ms :data-sheet-open="open ? '' : null"
         class="fixed inset-0 z-[95] bg-slate-950/60 flex items-end sm:items-center justify-center p-4 pb-[calc(1rem+env(safe-area-inset-bottom))]" @click.self="answer(false)">
        <div role="dialog" aria-modal="true" aria-labelledby="confirm-question" class="w-full max-w-[400px] rounded-[30px] bg-white dark:bg-slate-800 p-5">
            <p id="confirm-question" class="text-lg font-medium tracking-[-0.02em] leading-snug text-gray-900 dark:text-white px-1 pt-1 pb-5" x-text="question"></p>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" x-ref="no" @click="answer(false)" class="min-h-12 rounded-full bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white text-[0.9375rem] font-medium">{{ __('messages.cancel') }}</button>
                <button type="button" @click="answer(true)" class="min-h-12 px-4 rounded-full bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-[0.9375rem] font-medium" x-text="ok"></button>
            </div>
        </div>
    </div>
</div>
