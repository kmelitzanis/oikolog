{{--
    "Paid": one tap records the usual payment (the bill's own account, today,
    by you) and the toast offers Undo. A bill whose amount is not known yet
    opens the payment sheet instead. Late bills get the solid pill.
--}}
@props(['bill'])
@php
    $solid = $bill->status() === 'overdue';
    $pill = 'h-9 px-3.5 rounded-full text-sm font-medium whitespace-nowrap flex items-center '
        . ($solid ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'bg-gray-100 text-gray-900 dark:bg-slate-700 dark:text-white');
    $label = __('messages.pay_named', ['name' => $bill->name]);
@endphp
@if(\App\Support\PayDefaults::oneTap($bill))
    <form method="POST" action="{{ route('bills.pay', $bill) }}" data-inplace {{ $attributes->class('shrink-0') }}>
        @csrf
        <input type="hidden" name="payment_mode" value="full">
        <input type="hidden" name="account_id" value="{{ \App\Support\PayDefaults::accountFor($bill)?->id }}">
        <button type="submit" aria-label="{{ $label }}" class="h-11 flex items-center disabled:opacity-50"><span class="{{ $pill }}">{{ __('messages.i_paid') }}</span></button>
    </form>
@else
    <button type="button" aria-label="{{ $label }}" x-data
            @click="$dispatch('open-pay-modal', {{ \Illuminate\Support\Js::from($bill->payModalPayload()) }})"
            {{ $attributes->class('shrink-0 h-11 flex items-center') }}><span class="{{ $pill }}">{{ __('messages.i_paid') }}</span></button>
@endif
