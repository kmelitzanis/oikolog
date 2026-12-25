{{--
    A sheet: slides up from the bottom on a phone, sits centred on a computer.

    <x-sheet name="purchase" :title="__('messages.expense_add')">…</x-sheet>
    <button @click="$dispatch('open-sheet', 'purchase')">

    `tabs` keeps the floating tab bar on top of it (menu and "+").
    `side` makes it a panel down the right edge on a computer.
--}}
@props(['name', 'title' => null, 'subtitle' => null, 'tabs' => false, 'side' => false, 'show' => false])
<div x-data="{ open: {{ $show ? 'true' : 'false' }} }"
     @open-sheet.window="open = $event.detail === '{{ $name }}'; if (open) $nextTick(() => $refs.panel.focus())"
     @close-sheets.window="open = false"
     @keydown.escape.window="open = false">
    <div x-show="open" x-cloak :data-sheet-open="open ? '' : null"
         class="fixed inset-0 {{ $tabs ? 'z-[39] lg:hidden' : 'z-[60]' }}">
        <div x-show="open" x-transition.opacity.duration.200ms @click="open = false" class="absolute inset-0 bg-slate-950/60"></div>
        <div x-show="open" x-ref="panel" tabindex="-1" role="dialog" aria-modal="true" aria-label="{{ $title }}"
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="translate-y-full lg:translate-y-6 lg:opacity-0"
             x-transition:enter-end="translate-y-0 lg:opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="translate-y-0 lg:opacity-100"
             x-transition:leave-end="translate-y-full lg:translate-y-6 lg:opacity-0"
             {{ $attributes->class([
                'absolute inset-x-0 bottom-0 max-h-[calc(100dvh-2rem-env(safe-area-inset-top))] overflow-y-auto overscroll-contain outline-none',
                'rounded-t-[34px] bg-white dark:bg-slate-900 px-4 pt-5 space-y-3.5',
                'pb-[calc(6.5rem+env(safe-area-inset-bottom))]' => $tabs,
                'pb-[calc(1.25rem+env(safe-area-inset-bottom))]' => ! $tabs,
                'lg:inset-x-auto lg:left-1/2 lg:-ml-[230px] lg:bottom-auto lg:top-[6vh] lg:w-[460px] lg:max-h-[88vh] lg:rounded-[30px] lg:p-5' => ! $side && ! $tabs,
                'lg:left-auto lg:right-4 lg:top-4 lg:bottom-4 lg:max-h-none lg:w-[560px] lg:rounded-[30px] lg:p-5' => $side,
             ]) }}>
            @if($title)
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0 pl-1">
                        <h2 class="text-[1.5625rem] leading-tight font-medium tracking-[-0.035em] text-gray-900 dark:text-white">{{ $title }}</h2>
                        @if($subtitle)<p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">{{ $subtitle }}</p>@endif
                    </div>
                    <button type="button" @click="open = false" aria-label="{{ __('messages.close') }}"
                            class="shrink-0 w-11 h-11 rounded-full bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white flex items-center justify-center">
                        <span class="material-icons-round text-xl">close</span>
                    </button>
                </div>
            @endif
            {{ $slot }}
        </div>
    </div>
</div>
