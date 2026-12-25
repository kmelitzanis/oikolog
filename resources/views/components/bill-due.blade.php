{{-- When a bill is due, in a few words, coloured only when it matters. --}}
@props(['bill'])
@php
    $days = $bill->daysUntilDue();
    $status = $bill->status();
    $date = $bill->next_due_date?->translatedFormat('j M');
    [$text, $tone] = match (true) {
        $status === 'paid' => [__('messages.paid_on_short', ['date' => $bill->last_paid_date?->translatedFormat('j M')]), 'text-emerald-700 dark:text-emerald-400'],
        $days === null     => ['', ''],
        $days < 0          => [__('messages.expired_on', ['date' => $date]), 'text-red-700 dark:text-red-300'],
        $days === 0        => [__('messages.due_today_short'), 'text-amber-800 dark:text-amber-400'],
        $days === 1        => [__('messages.due_tomorrow_short'), 'text-amber-800 dark:text-amber-400'],
        $days <= 4         => [__('messages.due_in_days', ['days' => $days]), 'text-amber-800 dark:text-amber-400'],
        $days <= 13        => [__('messages.due_in_days', ['days' => $days]), 'text-gray-500 dark:text-slate-400'],
        default            => [$bill->next_due_date->translatedFormat($bill->next_due_date->isCurrentYear() ? 'j M' : 'j M Y'), 'text-gray-500 dark:text-slate-400'],
    };
@endphp
<span {{ $attributes->class($tone) }}>{{ $text }}</span>
