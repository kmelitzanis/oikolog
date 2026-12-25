{{-- One bill on a phone or in the home list: what, how much, when, and "Paid". --}}
@props(['bill'])
@php
    $late = $bill->status() === 'overdue';
    $paid = $bill->isCurrentCyclePaid();
    $sum = match (true) {
        $paid && $bill->latestPayment !== null => money($bill->latestPayment->amount, $bill->latestPayment->currency_code),
        $bill->amountIsUnknown() => (float) $bill->amount > 0
            ? __('messages.about_amount', ['amount' => money($bill->amount, $bill->currency_code, 0)])
            : __('messages.varies'),
        default => money($bill->amountDueNow(), $bill->currency_code),
    };
@endphp
<div {{ $attributes->class('flex items-center gap-3 min-h-14') }} data-name="{{ mb_strtolower($bill->name . ' ' . $bill->provider?->name . ' ' . $bill->category?->name) }}">
    <x-bill-icon :bill="$bill" :late="$late" />
    <a href="{{ route('bills.show', $bill) }}" class="flex-1 min-w-0 self-stretch flex flex-col justify-center gap-px">
        <span class="text-base font-medium tracking-[-0.015em] text-gray-900 dark:text-white truncate">{{ $bill->name }}</span>
        <span class="text-sm text-gray-500 dark:text-slate-400 truncate">
            <span class="text-gray-900 dark:text-white tabular-nums">{{ $sum }}</span> · <x-bill-due :bill="$bill" />@if($bill->status() === 'partial') · {{ __('messages.partially_paid') }}@endif
        </span>
    </a>
    @if($paid)
        <span class="shrink-0 flex items-center gap-1 text-sm font-medium text-emerald-700 dark:text-emerald-400"><span class="material-icons-round text-lg" aria-hidden="true">check</span><span class="sr-only">{{ __('messages.paid') }}</span></span>
    @elseif($bill->is_active)
        <x-pay-button :bill="$bill" />
    @endif
</div>
