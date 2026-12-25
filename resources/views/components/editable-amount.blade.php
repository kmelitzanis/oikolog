{{--
    The amount a varying bill costs this cycle, editable in place.

    A bill whose cost varies reads "varies" until someone knows the figure.
    Tap it to type it; Enter or blur saves, Escape
    cancels. Saving PATCHes bills.amount and leaves the rest of the row alone —
    the point is to record what is owed days before anyone pays it.

    &lt;x-editable-amount :bill="$bill" />
    &lt;x-editable-amount :bill="$bill" size="lg" />
--}}
@props([
    'bill',
    'size' => 'sm',
])
@php
    $big = $size === 'lg';
    $text = $big ? 'text-[2.875rem] leading-[1.14] tracking-[-0.055em]' : 'text-base font-medium';
    $field = $big ? 'w-44 text-[2rem] tracking-[-0.045em]' : 'w-24 h-10 text-base';
@endphp
<div x-data="editableAmount({
        url: '{{ route('bills.amount', $bill) }}',
        currency: '{{ currency_sign($bill->currency_code) }}',
        amount: {{ $bill->current_amount !== null ? (float) $bill->current_amount : 'null' }},
     })"
     {{ $attributes->class('inline-flex items-center justify-end') }}>
    <template x-if="!editing">
        <button type="button" @click.stop.prevent="edit()" :class="saving && 'opacity-50'" title="{{ __('messages.set_amount_hint') }}"
                class="group/amt inline-flex items-center gap-1 min-h-11 rounded-lg tabular-nums text-gray-900 dark:text-white">
            <span class="material-icons-round text-lg text-gray-400 dark:text-slate-500 group-hover/amt:text-gray-900 dark:group-hover/amt:text-white" aria-hidden="true">edit_note</span>
            <span x-show="amount === null" x-cloak class="text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.varies') }}</span>
            <span x-show="amount !== null" x-cloak class="{{ $text }}" x-text="format(amount) + '\u00a0' + currency"></span>
            <span class="sr-only">{{ __('messages.set_amount') }}</span>
        </button>
    </template>
    <template x-if="editing">
        <input type="text" inputmode="decimal" x-ref="input" x-model="draft" aria-label="{{ __('messages.set_amount') }}" @click.stop
               @keydown.enter.prevent="save()" @keydown.escape.prevent.stop="cancel()" @blur="save()"
               class="{{ $field }} bg-white dark:bg-slate-900 rounded-xl px-2.5 text-right text-gray-900 dark:text-white outline-none ring-2 ring-amber-500">
    </template>
</div>
