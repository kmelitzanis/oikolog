@extends('layouts.app')
@section('title', $bill->name)

{{--
    One bill: what is owed and when, the one thing to do about it, then its
    history. The state comes from Bill::status(), so it always agrees with the
    list.
--}}
@section('content')
    @php
        $status     = $bill->status();
        $isLate     = $status === 'overdue';
        $isPartial  = $status === 'partial';
        $currency   = $bill->currency_code;
        $lastPayment = $payments->first();
        $payData    = \Illuminate\Support\Js::from($bill->payModalPayload());
        $card       = 'rounded-[30px] bg-white dark:bg-slate-800 p-5';
        $h2         = 'text-xl font-medium tracking-[-0.03em] text-gray-900 dark:text-white';
        // Amber while there is something to pay; quiet once it is settled.
        $toPay      = $bill->is_active && $status !== 'paid';
    @endphp

    <div class="max-w-[1040px] mx-auto">
        <x-back-header :href="route('bills.index')" :title="$bill->name" :subtitle="collect([$bill->provider?->name ?? $bill->category?->name, __('messages.freq_' . $bill->frequency)])->filter()->join(' · ')">
            <x-slot:actions>
                <x-icon-btn :href="route('bills.edit', $bill)" icon="edit" class="!w-11 !h-11 !bg-white dark:!bg-slate-800" title="{{ __('messages.edit') }}" />
            </x-slot:actions>
        </x-back-header>

        <div class="grid lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] gap-3 items-start">
        <div class="min-w-0 space-y-3">
            {{-- ── What is owed, when, and what to do about it ─────────── --}}
            <section class="rounded-[30px] p-5 {{ $toPay ? 'bg-amber-500 text-slate-900' : 'bg-white dark:bg-slate-800 text-gray-900 dark:text-white' }}">
                <div class="flex items-start justify-between gap-3 text-[0.9375rem]">
                    <span>{{ $isPartial ? __('messages.left_of_it') : ($status === 'paid' ? __('messages.next_one') : __('messages.amount')) }}</span>
                    <x-bill-status :bill="$bill" />
                </div>
                @if(! $isPartial && $bill->cost_varies)
                    {{-- Editable in place: this is where you record what the
                         provider billed this period, before paying it. --}}
                    <div class="{{ $toPay ? '[&_button]:!text-slate-900 [&_button_span]:!text-slate-900 dark:[&_input]:!bg-white dark:[&_input]:!text-slate-900' : '' }}"><x-editable-amount :bill="$bill" size="lg" /></div>
                    <p class="text-sm">{{ $bill->hasCurrentAmount() ? __('messages.amount_this_period') : __('messages.set_amount_hint') }}</p>
                @else
                    <x-big-amount :value="$isPartial ? $bill->getEffectiveRemainingBalance() : $bill->amount" :currency="$currency" quiet="{{ $toPay ? 'text-slate-900/70' : 'text-gray-500 dark:text-slate-400' }}" class="block text-[2.875rem] lg:text-[3.25rem] leading-[1.14] !tracking-[-0.055em]" />
                    @if($isPartial)
                        @php $whole = max(0.01, $bill->periodAmount()); $done = min(100, max(0, round(($whole - $bill->getEffectiveRemainingBalance()) / $whole * 100))); @endphp
                        <div class="flex justify-between text-sm mt-2 tabular-nums"><span>{{ __('messages.of_amount', ['amount' => money($whole, $currency)]) }}</span><span>{{ $done }}%</span></div>
                        <div class="mt-2 h-3.5 rounded-full bg-slate-900/15 overflow-hidden"><div class="h-full rounded-full bg-slate-900" style="width: {{ $done }}%"></div></div>
                    @endif
                @endif
                @if($bill->next_due_date)
                    <p class="mt-2 text-[0.9375rem]">{{ __('messages.due_on', ['date' => $bill->next_due_date->translatedFormat('l j F Y')]) }}</p>
                @endif

                @if($bill->is_active)
                    <div class="mt-4" x-data>
                        @if($status === 'paid')
                            {{-- This cycle is settled. Another payment is still
                                 possible, e.g. next month's paid early, and it
                                 moves the due date on by one more cycle. --}}
                            <x-btn variant="ghost" size="lg" block type="button" icon="add" @click="$dispatch('open-pay-modal', {{ $payData }})">{{ __('messages.add_another_payment') }}</x-btn>
                            <p class="text-sm text-gray-500 dark:text-slate-400 mt-2 text-center">{{ __('messages.add_another_payment_hint', ['date' => $bill->next_due_date?->translatedFormat('j M Y')]) }}</p>
                        @else
                            <button type="button" @click="$dispatch('open-pay-modal', {{ $payData }})" class="w-full min-h-14 rounded-full bg-slate-900 text-white text-[1.0625rem] font-semibold">{{ __('messages.i_paid') }}</button>
                        @endif
                    </div>
                @endif
            </section>

            {{-- ── Parsed from the provider's mail, awaiting review ────── --}}
            @foreach($bill->amountSuggestions()->pending()->latest('email_date')->get() as $suggestion)
                <x-amount-suggestion :bill="$bill" :suggestion="$suggestion" />
            @endforeach

            {{-- ── Debt: how far along a loan or a card balance is ─────── --}}
            @if($bill->tracksDebt())
                @php $progress = $bill->debtProgress(); @endphp
                <section class="{{ $card }}">
                    <div class="flex items-center justify-between gap-3"><h2 class="{{ $h2 }}">{{ __('messages.debt_remaining') }}</h2>@if($bill->isPaidOff())<x-badge tone="paid">{{ __('messages.debt_paid_off') }}</x-badge>@endif</div>
                    <x-big-amount :value="$bill->debt_remaining" :currency="$currency" class="block text-[2.25rem] leading-[1.2] text-gray-900 dark:text-white" />
                    @if($progress !== null)
                        <div class="mt-2 h-3.5 rounded-full bg-gray-100 dark:bg-slate-700 overflow-hidden"><div class="h-full rounded-full bg-slate-900 dark:bg-white" style="width: {{ $progress }}%"></div></div>
                        @unless($bill->isPaidOff())<p class="mt-2 text-sm text-gray-500 dark:text-slate-400 tabular-nums">{{ __('messages.debt_progress', ['paid' => money($bill->debt_initial - $bill->debt_remaining, $currency), 'total' => money($bill->debt_initial, $currency)]) }}</p>@endunless
                    @endif

                    {{-- Both figures can be set. Changing only the balance moves the
                         total with it, so what was paid off stays paid off; the
                         total is there for when the lender states a new one. --}}
                    @php
                        $debtBalance = (float) old('debt_remaining', $bill->debt_remaining);
                        $debtTotal = (float) old('debt_initial', $bill->debt_initial ?? $bill->debt_remaining);
                        $debtState = ['balance' => num($debtBalance), 'total' => num($debtTotal), 'paid' => max(0, round($debtTotal - $debtBalance, 2))];
                        $bare = 'w-full min-w-0 bg-transparent border-0 outline-none p-0 text-[1.5rem] tracking-[-0.04em] tabular-nums text-gray-900 dark:text-white';
                    @endphp
                    <div x-data="{ open: {{ $errors->hasAny(['debt_remaining', 'debt_initial']) ? 'true' : 'false' }}, ...{{ \Illuminate\Support\Js::from($debtState) }} }" class="mt-3">
                        <x-btn variant="ghost" type="button" icon="edit" x-show="! open" @click="open = true; $nextTick(() => $refs.debt.focus())">{{ __('messages.debt_update') }}</x-btn>
                        <form x-show="open" x-cloak method="POST" action="{{ route('bills.debt', $bill) }}" class="space-y-3">
                            @csrf
                            @method('PATCH')
                            <div class="grid grid-cols-2 gap-2">
                                <label class="min-w-0 rounded-[22px] bg-gray-100 dark:bg-slate-700 px-4 py-2.5 focus-within:ring-2 focus-within:ring-amber-500"><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.debt_balance') }}</span>
                                    <input name="debt_remaining" data-amount type="text" inputmode="decimal" required autocomplete="off" x-ref="debt" x-model="balance" @input="total = formatAmount(Number(parseAmount(balance)) + paid)" class="{{ $bare }}"></label>
                                <label class="min-w-0 rounded-[22px] bg-gray-100 dark:bg-slate-700 px-4 py-2.5 focus-within:ring-2 focus-within:ring-amber-500"><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.debt_total') }}</span>
                                    <input name="debt_initial" data-amount type="text" inputmode="decimal" required autocomplete="off" x-model="total" @input="paid = Math.max(0, Math.round((parseAmount(total) - parseAmount(balance)) * 100) / 100)" class="{{ $bare }}"></label>
                            </div>
                            @foreach(['debt_remaining', 'debt_initial'] as $f) @error($f)<p class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p>@enderror @endforeach
                            <p class="text-sm text-gray-600 dark:text-slate-300 tabular-nums">{{ __('messages.debt_paid_so_far') }}: <span class="font-medium text-gray-900 dark:text-white" x-text="formatAmount(paid) + ' {{ currency_sign($currency) }}'"></span></p>
                            <p class="text-sm text-gray-500 dark:text-slate-400">{{ __('messages.debt_update_hint') }}</p>
                            <div class="flex gap-2"><x-btn type="submit">{{ __('messages.save') }}</x-btn><x-btn variant="ghost" type="button" @click="open = false">{{ __('messages.cancel') }}</x-btn></div>
                        </form>
                    </div>
                </section>
            @endif

            {{-- ── Payment history ─────────────────────────────────────── --}}
            <section class="{{ $card }}">
                <div class="flex items-center justify-between gap-3 min-h-10"><h2 class="{{ $h2 }}">{{ __('messages.payment_history') }}</h2>@if($payments->count())<span class="text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ $payments->count() }}</span>@endif</div>
                @forelse($payments as $payment)
                    @php
                        // A full payment that closes out earlier partial ones
                        // belongs to that series and says so.
                        $older       = $payments[$loop->index + 1] ?? null;
                        $settlesPart = ! $payment->is_partial && $older && $older->is_partial;
                    @endphp
                    <div id="payment-{{ $payment->id }}" class="flex items-center gap-3 min-h-[62px] py-1">
                        <span class="shrink-0 w-[42px] h-[42px] rounded-full bg-gray-100 dark:bg-slate-700 flex items-center justify-center {{ $payment->is_partial ? 'text-gray-700 dark:text-slate-200' : 'text-emerald-700 dark:text-emerald-400' }}" aria-hidden="true"><span class="material-icons-round text-[20px]">{{ $payment->is_partial ? 'timelapse' : 'check' }}</span></span>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap text-base font-medium tabular-nums text-gray-900 dark:text-white">{{ money($payment->amount, $payment->currency_code) }}
                                @if($payment->is_partial)<x-badge tone="partial">{{ __('messages.partial') }}</x-badge>@elseif($settlesPart)<x-badge tone="partial">{{ __('messages.payment_settles_partial') }}</x-badge>@endif
                            </div>
                            <div class="text-sm text-gray-500 dark:text-slate-400">{{ $payment->paid_at->translatedFormat('j M Y') }}@if($payment->paidBy) · {{ \Illuminate\Support\Str::before($payment->paidBy->name, ' ') }}@endif @if($payment->account) · {{ $payment->account->name }}@endif @if($payment->income) · {{ $payment->income->name }}@endif</div>
                            @if($payment->notes)<div class="text-sm text-gray-500 dark:text-slate-400">{{ $payment->notes }}</div>@endif
                        </div>
                        {{-- Undo is offered only on the latest entry: it rolls the
                             schedule back, which only makes sense for the payment
                             that moved it. Any other can be deleted outright. --}}
                        @if($loop->first)
                            <form method="POST" action="{{ route('bills.unpay', $bill) }}" data-confirm="{{ __('messages.undo_payment') }};" data-confirm-ok="{{ __('messages.undo') }}">
                                @csrf @method('DELETE')
                                <x-btn variant="ghost" type="submit" :title="__('messages.undo_payment')">{{ __('messages.undo') }}</x-btn>
                            </form>
                        @else
                            <form method="POST" action="{{ route('bills.payments.destroy', [$bill, $payment]) }}" data-confirm="{{ __('messages.confirm_delete_payment') }}" data-confirm-ok="{{ __('messages.delete') }}">
                                @csrf @method('DELETE')
                                <x-icon-btn tone="danger" icon="close" type="submit" :title="__('messages.delete_payment')" />
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="py-3 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.no_payments_yet') }}</p>
                @endforelse
            </section>
        </div>

        <div class="min-w-0 space-y-3">
            {{-- ── Details ─────────────────────────────────────────────── --}}
            <section class="{{ $card }}">
                <h2 class="{{ $h2 }} mb-1">{{ __('messages.details') }}</h2>
                @php
                    $details = array_filter([
                        __('messages.category')   => $bill->category?->name,
                        __('messages.provider')   => $bill->provider?->name,
                        __('messages.bill_vehicle') => $bill->vehicle ? trim(($bill->vehicle->plate ? $bill->vehicle->plate . ' · ' : '') . $bill->vehicle->name) : null,
                        __('messages.how_often')  => __('messages.freq_' . $bill->frequency),
                        // A one-off has no monthly rate to quote.
                        __('messages.monthly_equivalent') => $bill->isOneOff() || $bill->frequency === 'monthly' ? null : money($bill->monthlyEquivalent(), $currency),
                        __('messages.last_paid')  => $lastPayment?->paid_at->translatedFormat('j M Y') ?? __('messages.never_paid'),
                        __('messages.start_date') => $bill->start_date->translatedFormat('j M Y'),
                        __('messages.end_date')   => $bill->end_date?->translatedFormat('j M Y'),
                        __('messages.who_sees_it') => auth()->user()->family_id ? ($bill->is_shared ? __('messages.whole_family') : __('messages.only_me')) : null,
                        __('messages.reminder')   => $bill->notify_enabled ? trans_choice('messages.days_before', $bill->notify_days_before, ['count' => $bill->notify_days_before]) : __('messages.reminder_none'),
                    ]);
                @endphp
                <dl class="divide-y divide-gray-100 dark:divide-slate-700 text-[0.9375rem]">
                    @foreach($details as $key => $val)
                        <div class="flex items-center justify-between gap-4 min-h-12 py-1.5"><dt class="text-gray-500 dark:text-slate-400 shrink-0">{{ $key }}</dt><dd class="min-w-0 text-right font-medium text-gray-900 dark:text-white break-words">{{ $val }}</dd></div>
                    @endforeach
                    @if($bill->url)
                        <div class="flex items-center justify-between gap-4 min-h-12 py-1.5"><dt class="text-gray-500 dark:text-slate-400 shrink-0">{{ __('messages.website') }}</dt><dd class="min-w-0"><a href="{{ $bill->url }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-1 min-h-9 font-medium text-gray-900 dark:text-white underline underline-offset-4 decoration-gray-300"><span class="truncate">{{ \Illuminate\Support\Str::after(parse_url($bill->url, PHP_URL_HOST) ?: $bill->url, 'www.') }}</span><span class="material-icons-round !text-[18px]" aria-hidden="true">open_in_new</span></a></dd></div>
                    @endif
                </dl>
                @if($bill->notes)
                    <div class="mt-3 rounded-[22px] bg-gray-100 dark:bg-slate-700 px-4 py-3"><div class="text-sm text-gray-500 dark:text-slate-400">{{ __('messages.notes') }}</div><div class="text-[0.9375rem] text-gray-900 dark:text-white whitespace-pre-line break-words">{{ $bill->notes }}</div></div>
                @endif
            </section>

            @php $receipts = $bill->receiptItems(); @endphp
            @if(! empty($receipts))
                <section class="{{ $card }}">
                    <h2 class="{{ $h2 }} mb-3">{{ __('messages.attachments') }}</h2>
                    <div class="flex gap-2.5 flex-wrap">
                        @foreach($receipts as $receipt)
                            <div class="relative">
                                <a href="{{ $receipt['url'] }}" target="_blank" rel="noopener noreferrer" title="{{ $receipt['name'] }}" class="w-28 h-28 overflow-hidden rounded-[22px] flex flex-col items-center justify-center bg-gray-100 dark:bg-slate-700">
                                    @if($receipt['is_image'])<img src="{{ $receipt['url'] }}" class="w-full h-full object-cover" alt="{{ $receipt['name'] }}" loading="lazy">
                                    @else<span class="material-icons-round text-3xl text-gray-700 dark:text-slate-200" aria-hidden="true">picture_as_pdf</span><span class="mt-1 px-2 text-xs text-gray-500 dark:text-slate-400 truncate max-w-full">{{ $receipt['name'] }}</span>@endif
                                </a>
                                <form method="POST" action="{{ route('bills.receipts.destroy', [$bill, $receipt['id']]) }}" data-confirm="{{ __('messages.delete_receipt_confirm') }}" data-confirm-ok="{{ __('messages.delete') }}" class="absolute top-0 right-0">
                                    @csrf @method('DELETE')
                                    <button type="submit" aria-label="{{ __('messages.delete_receipt') }}" title="{{ __('messages.delete_receipt') }}" class="w-11 h-11 flex items-center justify-center"><span class="w-7 h-7 rounded-full bg-slate-900 text-white flex items-center justify-center"><span class="material-icons-round !text-[18px]" aria-hidden="true">close</span></span></button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
        </div>
    </div>
@endsection
