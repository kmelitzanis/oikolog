@extends('layouts.app')
@section('title', $income->name)

{{-- One income: how much, when it is expected, whether it came, and every time
     it was put into a wallet. --}}
@section('content')
    @php
        $currency = $income->currency_code;
        $recurring = $income->frequency !== 'once';
        $late = $income->daysLate();
        $days = $income->daysUntilNext();
        $delay = $income->lastReceiptDelay();
        $canReceive = $income->canReceiveNow();
        $card = 'rounded-[30px] bg-white dark:bg-slate-800 p-5';
        $h2 = 'text-xl font-medium tracking-[-0.03em] text-gray-900 dark:text-white';
        $when = match (true) {
            ! $recurring || ! $income->next_date || ! $income->is_active => null,
            $late > 0 => trans_choice('messages.income_late_by', $late, ['days' => $late]),
            $days === 0 => __('messages.expected_today'),
            $days === 1 => __('messages.due_tomorrow_short'),
            default => __('messages.due_in_days', ['days' => $days]),
        };
    @endphp

    <div class="max-w-[1040px] mx-auto">
        <x-back-header :href="route('income.index')" :title="$income->name" :subtitle="collect([$income->source, __('messages.freq_' . $income->frequency)])->filter()->join(' · ')">
            <x-slot:actions><x-icon-btn :href="route('income.edit', $income)" icon="edit" class="!w-11 !h-11 !bg-white dark:!bg-slate-800" title="{{ __('messages.edit') }}" /></x-slot:actions>
        </x-back-header>

        <div class="grid lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] gap-3 items-start">
            <div class="min-w-0 space-y-3">
                <section class="rounded-[30px] p-5 {{ $canReceive ? 'bg-amber-500 text-slate-900' : 'bg-white dark:bg-slate-800 text-gray-900 dark:text-white' }}">
                    <div class="flex items-start justify-between gap-3 text-[0.9375rem]">
                        <span>{{ __('messages.amount') }}</span>
                        @if(! $income->is_active)<x-badge>{{ __('messages.inactive') }}</x-badge>
                        @elseif($recurring && ! $canReceive && $income->isReceivedThisCycle())<x-badge tone="paid"><span class="material-icons-round !text-[14px]" aria-hidden="true">check</span>{{ __('messages.income_received_badge') }}</x-badge>
                        @elseif($when)<x-badge :tone="$late > 0 ? 'overdue' : 'neutral'">{{ $when }}</x-badge>@endif
                    </div>
                    <x-big-amount :value="$income->amount" :currency="$currency" quiet="{{ $canReceive ? 'text-slate-900/70' : 'text-gray-500 dark:text-slate-400' }}" class="block text-[2.875rem] lg:text-[3.25rem] leading-[1.14] !tracking-[-0.055em]" />
                    <p class="mt-2 text-[0.9375rem]">
                        @if($recurring && $income->next_date && $income->is_active){{ __('messages.expected_on_day', ['date' => $income->next_date->translatedFormat('l j F Y')]) }}@else{{ $income->start_date->translatedFormat('l j F Y') }}@endif
                    </p>
                    @if($canReceive)
                        <form method="POST" action="{{ route('income.receive', $income) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="w-full min-h-14 rounded-full bg-slate-900 text-white text-[1.0625rem] font-semibold">{{ __('messages.fab_income_received') }}</button>
                        </form>
                    @endif
                </section>

                <section class="{{ $card }}">
                    <div class="flex items-center justify-between gap-3 min-h-10"><h2 class="{{ $h2 }}">{{ __('messages.deposits') }}</h2><span class="text-[0.9375rem] text-gray-500 dark:text-slate-400 tabular-nums">{{ money($receivedTotal, $currency) }}</span></div>
                    @unless($income->account)
                        <div class="my-2 rounded-[22px] bg-gray-100 dark:bg-slate-700 px-4 py-3 text-[0.9375rem] text-gray-700 dark:text-slate-200">{{ __('messages.income_without_account') }} <a href="{{ route('income.edit', $income) }}" class="font-medium text-gray-900 dark:text-white underline underline-offset-4">{{ __('messages.edit') }}</a></div>
                    @endunless
                    @forelse($deposits as $d)
                        <a href="{{ $d->account ? route('accounts.show', $d->account) : route('income.index') }}" class="flex items-center gap-3 min-h-[58px]">
                            <span class="shrink-0 w-[42px] h-[42px] rounded-full bg-gray-100 dark:bg-slate-700 text-emerald-700 dark:text-emerald-400 flex items-center justify-center" aria-hidden="true"><span class="material-icons-round text-[20px]">check</span></span>
                            <span class="flex-1 min-w-0"><span class="block text-base font-medium text-gray-900 dark:text-white truncate">{{ $d->account?->name ?? __('messages.accounts') }}</span><span class="block text-sm text-gray-500 dark:text-slate-400">{{ $d->occurred_at->translatedFormat('j M Y') }}</span></span>
                            <span class="shrink-0 font-medium tabular-nums text-gray-900 dark:text-white">+{{ money($d->amount, $currency) }}</span>
                        </a>
                    @empty
                        <p class="py-3 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.no_deposits_yet') }}</p>
                    @endforelse
                </section>
            </div>

            <section class="{{ $card }} min-w-0">
                <h2 class="{{ $h2 }} mb-1">{{ __('messages.details') }}</h2>
                @php
                    $details = array_filter([
                        __('messages.goes_into') => $income->account?->name,
                        __('messages.how_often') => __('messages.freq_' . $income->frequency),
                        __('messages.monthly_equivalent') => $recurring && $income->frequency !== 'monthly' ? money($income->monthlyEquivalent(), $currency) : null,
                        __('messages.per_year') => $recurring ? money($income->monthlyEquivalent() * 12, $currency) : null,
                        __('messages.last_received') => $income->last_received_date ? $income->last_received_date->translatedFormat('j M Y') . match (true) {
                            $delay === null => '',
                            $delay > 0 => ' · ' . trans_choice('messages.income_came_late', $delay, ['days' => $delay]),
                            $delay < 0 => ' · ' . trans_choice('messages.income_came_early', -$delay, ['days' => -$delay]),
                            default => ' · ' . __('messages.income_came_on_time'),
                        } : ($recurring ? __('messages.never_received') : null),
                        __('messages.first_time') => $income->start_date->translatedFormat('j M Y'),
                        __('messages.end_date') => $income->end_date?->translatedFormat('j M Y'),
                    ]);
                @endphp
                <dl class="divide-y divide-gray-100 dark:divide-slate-700 text-[0.9375rem]">
                    @foreach($details as $key => $val)
                        <div class="flex items-center justify-between gap-4 min-h-12 py-1.5"><dt class="text-gray-500 dark:text-slate-400 shrink-0">{{ $key }}</dt><dd class="min-w-0 text-right font-medium text-gray-900 dark:text-white break-words">{{ $val }}</dd></div>
                    @endforeach
                </dl>
                @if($income->notes)
                    <div class="mt-3 rounded-[22px] bg-gray-100 dark:bg-slate-700 px-4 py-3"><div class="text-sm text-gray-500 dark:text-slate-400">{{ __('messages.notes') }}</div><div class="text-[0.9375rem] text-gray-900 dark:text-white whitespace-pre-line break-words">{{ $income->notes }}</div></div>
                @endif
            </section>
        </div>
    </div>
@endsection
