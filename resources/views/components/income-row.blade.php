{{-- `tile`: the row sits on a grey tile on phones, so its greys turn white there. --}}
@props(['income', 'tile' => false])
@php
    $quiet = $tile ? 'bg-white dark:bg-slate-700 lg:bg-gray-100 lg:dark:bg-slate-700' : 'bg-gray-100 dark:bg-slate-700';
    $late = $income->daysLate() > 0;
    $days = $income->daysUntilNext();
@endphp
<div {{ $attributes->class('flex items-center gap-3 min-h-14') }}>
    <span class="shrink-0 w-[42px] h-[42px] rounded-full flex items-center justify-center {{ $late ? 'bg-red-50 dark:bg-red-900/40 text-red-700 dark:text-red-300' : $quiet . ' text-gray-700 dark:text-slate-200' }}" aria-hidden="true"><span class="material-icons-round text-[20px]">savings</span></span>
    <a href="{{ route('income.show', $income) }}" class="flex-1 min-w-0 self-stretch flex flex-col justify-center gap-px">
        <span class="text-base font-medium tracking-[-0.015em] text-gray-900 dark:text-white truncate">{{ $income->name }}</span>
        <span class="text-sm text-gray-500 dark:text-slate-400 truncate"><span class="text-gray-900 dark:text-white tabular-nums">{{ money($income->amount, $income->currency_code) }}</span> · <span @class(['text-red-700 dark:text-red-300' => $late])>{{ match (true) {
            $late => __('messages.awaited_since', ['date' => $income->next_date?->translatedFormat('j M')]),
            $days === 0 => __('messages.due_today_short'),
            $days === 1 => __('messages.due_tomorrow_short'),
            $days !== null => __('messages.due_in_days', ['days' => $days]),
            default => '',
        } }}</span></span>
    </a>
    @if($income->canReceiveNow())
        <form method="POST" action="{{ route('income.receive', $income) }}" data-inplace class="shrink-0">
            @csrf
            <button type="submit" aria-label="{{ __('messages.received_named', ['name' => $income->name]) }}" class="h-11 flex items-center disabled:opacity-50"><span class="h-9 px-3.5 rounded-full text-sm font-medium flex items-center {{ $late ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : $quiet . ' text-gray-900 dark:text-white' }}">{{ __('messages.fab_income_received') }}</span></button>
        </form>
    @endif
</div>
