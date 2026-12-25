@extends('layouts.app')
@section('title', $account->name)

{{--
    One wallet: its balance, the two things you can do to it by hand (move
    money to another one, record a movement), and the movements that explain
    the balance. Every row here is why the number above it is what it is.
--}}
@section('content')
    @php
        $currency = $account->currency_code;
        $today = now()->toDateString();
        $card = 'rounded-[30px] bg-white dark:bg-slate-800 p-5';
        $h2 = 'text-xl font-medium tracking-[-0.03em] text-gray-900 dark:text-white';
        $over = $cycle && $cycle['over'] > 0;
        $bare = 'w-full min-w-0 bg-transparent border-0 outline-none p-0 text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500';
        $sheetError = $errors->any() ? (old('to_account_id') ? 'transfer' : 'movement') : null;
    @endphp

    <div class="max-w-[1040px] mx-auto">
        <x-back-header :href="route('income.index')" :title="$account->name" :subtitle="$account->is_shared ? __('messages.shared_with_family') : null">
            <x-slot:actions><x-icon-btn :href="route('accounts.edit', $account)" icon="edit" class="!w-11 !h-11 !bg-white dark:!bg-slate-800" title="{{ __('messages.edit') }}" /></x-slot:actions>
        </x-back-header>

        <div class="grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] gap-3 items-start">
            <div class="min-w-0 space-y-3">
                <section class="rounded-[30px] bg-amber-500 text-slate-900 p-5" x-data>
                    <div class="flex items-start justify-between gap-3 text-[0.9375rem]"><span>{{ $cycle ? __('messages.cycle_left') : __('messages.balance') }}</span>@if($over)<x-badge tone="overdue">{{ __('messages.cycle_over', ['amount' => money($cycle['over'], $currency)]) }}</x-badge>@endif</div>
                    <x-big-amount :value="$cycle ? $cycle['left'] : $balance" :currency="$currency" quiet="text-slate-900/70" class="block text-[2.875rem] lg:text-[3.25rem] leading-[1.14] !tracking-[-0.055em]" />
                    @if($cycle)
                        @php $pct = $cycle['available'] > 0 ? min(100, round($cycle['spent'] / $cycle['available'] * 100)) : 100; @endphp
                        <div class="mt-2 h-3.5 rounded-full bg-slate-900/15 overflow-hidden"><div class="h-full rounded-full bg-slate-900" style="width: {{ $pct }}%"></div></div>
                        <p class="mt-2 text-[0.9375rem] tabular-nums">{{ __('messages.cycle_spent_of', ['spent' => num($cycle['spent']), 'total' => money($cycle['available'], $currency)]) }}</p>
                        <p class="text-sm">{{ __('messages.cycle_resets', ['date' => $cycle['end']->copy()->addSecond()->translatedFormat('j F')]) }}</p>
                    @else
                        <p class="mt-2 text-[0.9375rem] tabular-nums">+{{ money($movements['in'], $currency) }} · −{{ money($movements['out'], $currency) }} {{ __('messages.this_month_low') }}</p>
                    @endif
                    <div class="grid {{ $targets->isNotEmpty() ? 'grid-cols-2' : '' }} gap-2 mt-4">
                        @if($targets->isNotEmpty())<button type="button" @click="$dispatch('open-sheet', 'transfer')" class="min-h-14 rounded-full bg-slate-900 text-white font-semibold">{{ __('messages.account_transfer') }}</button>@endif
                        <button type="button" @click="$dispatch('open-sheet', 'movement')" class="min-h-14 rounded-full bg-white text-slate-900 font-semibold">{{ __('messages.movement') }}</button>
                    </div>
                </section>

                {{-- The last cycle closed with money left: ask once what to do
                     with it. Nothing moves unless the user says so. --}}
                @if($leftover)
                    <section class="{{ $card }}">
                        <h2 class="{{ $h2 }}">{{ __('messages.leftover_short', ['amount' => money($leftover['left'], $currency)]) }}</h2>
                        <p class="mt-1 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.leftover_period', ['from' => $leftover['start']->translatedFormat('j M'), 'to' => $leftover['end']->translatedFormat('j M')]) }} {{ __('messages.leftover_hint') }}</p>
                        @if($targets->isNotEmpty())
                            <form method="POST" action="{{ route('accounts.settle-cycle', $account) }}" class="mt-3 space-y-3" id="settle">
                                @csrf
                                <div class="rounded-3xl bg-gray-100 dark:bg-slate-700 divide-y divide-gray-200 dark:divide-slate-600">
                                    {{-- Savings first: that is where leftovers usually go. --}}
                                    <x-row :label="__('messages.transfer_to')" name="to_account_id"><x-pick name="to_account_id" required>@foreach($targets->sortBy(fn ($t) => $t->isBudget()) as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</x-pick></x-row>
                                    <x-row :label="__('messages.amount')" name="amount"><x-pick as="input" name="amount" data-amount inputmode="decimal" autocomplete="off" required value="{{ num($leftover['left']) }}" /></x-row>
                                </div>
                            </form>
                        @endif
                        <div class="flex gap-2 mt-3">
                            @if($targets->isNotEmpty())<x-btn form="settle" class="flex-1">{{ __('messages.leftover_move') }}</x-btn>@endif
                            <form method="POST" action="{{ route('accounts.settle-cycle', $account) }}" class="flex-1">@csrf<input type="hidden" name="action" value="keep"><x-btn variant="ghost" block>{{ __('messages.leftover_keep') }}</x-btn></form>
                        </div>
                    </section>
                @endif
                @if($account->notes)<section class="{{ $card }} text-[0.9375rem] whitespace-pre-line text-gray-900 dark:text-white">{{ $account->notes }}</section>@endif
            </div>

            <section class="{{ $card }} min-w-0">
                <h2 class="{{ $h2 }} min-h-9">{{ __('messages.movements') }}</h2>
                @forelse($transactions as $t)
                    @php
                        $incoming = $t->isIncoming();
                        $label = $t->description ?: ($t->income?->name ?? $t->payment?->bill?->name ?? $t->expense?->name ?? __('messages.type_' . $t->type));
                        $icon = match (true) {
                            (bool) $t->transfer_group => 'swap_horiz',
                            (bool) $t->payment_id => 'receipt_long',
                            (bool) $t->expense_id => 'shopping_bag',
                            (bool) $t->income_id => 'savings',
                            default => $incoming ? 'arrow_downward' : 'arrow_upward',
                        };
                        // The record that owns a movement is where it is changed.
                        $owner = match (true) {
                            (bool) $t->expense_id => route('expenses.edit', $t->expense_id),
                            (bool) $t->payment?->bill => route('bills.show', $t->payment->bill),
                            (bool) $t->income => route('income.show', $t->income),
                            default => null,
                        };
                        $tag = $owner ? 'a' : 'div';
                    @endphp
                    <div class="flex items-center gap-2">
                        <{{ $tag }} @if($owner) href="{{ $owner }}" @endif class="flex-1 min-w-0 flex items-center gap-3 min-h-[58px]">
                            <span class="shrink-0 w-[42px] h-[42px] rounded-full bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 flex items-center justify-center" aria-hidden="true"><span class="material-icons-round text-[20px]">{{ $icon }}</span></span>
                            <span class="flex-1 min-w-0"><span class="block text-base font-medium tracking-[-0.015em] text-gray-900 dark:text-white truncate">{{ $label }}</span><span class="block text-sm text-gray-500 dark:text-slate-400 truncate">{{ $t->occurred_at->translatedFormat('j M Y') }} · {{ __('messages.type_' . $t->type) }}</span></span>
                            <span class="shrink-0 font-medium tabular-nums {{ $incoming ? 'text-emerald-700 dark:text-emerald-400' : 'text-gray-900 dark:text-white' }}">{{ $incoming ? '+' : '−' }}{{ money($t->amount, $currency) }}</span>
                        </{{ $tag }}>
                        @unless($t->belongsToRecord())
                            <form method="POST" action="{{ route('accounts.movements.destroy', [$account, $t]) }}" data-confirm="{{ __('messages.confirm_delete_movement') }}" data-confirm-ok="{{ __('messages.delete') }}">
                                @csrf @method('DELETE')
                                <x-icon-btn tone="danger" icon="close" type="submit" title="{{ __('messages.delete') }}" />
                            </form>
                        @endunless
                    </div>
                @empty
                    <p class="py-3 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.no_movements_yet') }}</p>
                @endforelse
                @if($transactions->hasPages())<div class="pt-3">{{ $transactions->links() }}</div>@endif
            </section>
        </div>
    </div>

    @if($targets->isNotEmpty())
        <x-sheet name="transfer" :title="__('messages.account_transfer')" :subtitle="__('messages.transfer_from', ['account' => $account->name])" :show="$sheetError === 'transfer'">
            <form method="POST" action="{{ route('accounts.transfer', $account) }}" class="space-y-3.5">
                @csrf
                <label class="block rounded-3xl bg-gray-100 dark:bg-slate-800 px-[18px] pt-3 pb-2"><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.how_much') }}</span>
                    <span class="flex items-baseline gap-2"><input name="amount" data-amount type="text" inputmode="decimal" required autocomplete="off" placeholder="{{ num(0) }}" class="{{ $bare }} text-[2.625rem] leading-[1.15] tracking-[-0.05em] tabular-nums"><span class="text-[1.75rem] text-gray-400">{{ currency_sign($currency) }}</span></span>
                    @if($sheetError === 'transfer') @error('amount')<span class="text-[0.8125rem] text-red-700 dark:text-red-300">{{ $message }}</span>@enderror @endif</label>
                <x-rows>
                    <x-row :label="__('messages.transfer_to')"><x-pick name="to_account_id" required>@foreach($targets as $t)<option value="{{ $t->id }}" @selected(old('to_account_id') === (string) $t->id)>{{ $t->name }}</option>@endforeach</x-pick></x-row>
                    <x-row :label="__('messages.when')"><x-pick as="input" type="date" name="occurred_at" value="{{ $today }}" max="{{ $today }}" /></x-row>
                    <x-row :label="__('messages.note')"><x-pick as="input" name="description" maxlength="160" placeholder="{{ __('messages.optional') }}" /></x-row>
                </x-rows>
                <x-save-bar>{{ __('messages.record_transfer') }}</x-save-bar>
            </form>
        </x-sheet>
    @endif

    <x-sheet name="movement" :title="__('messages.movement')" :subtitle="$account->name" :show="$sheetError === 'movement'">
        <form method="POST" action="{{ route('accounts.movements.store', $account) }}" class="space-y-3.5">
            @csrf
            <fieldset class="grid grid-cols-2 gap-1 p-1 rounded-full bg-gray-100 dark:bg-slate-800"><legend class="sr-only">{{ __('messages.direction') }}</legend>
                @foreach(['in' => 'money_in', 'out' => 'money_out'] as $d => $key)
                    <label class="cursor-pointer"><input type="radio" name="direction" value="{{ $d }}" class="peer sr-only" @checked(old('direction', 'in') === $d)><span class="min-h-11 rounded-full flex items-center justify-center text-[0.9375rem] font-medium text-gray-900 dark:text-white peer-checked:bg-slate-900 peer-checked:text-white dark:peer-checked:bg-white dark:peer-checked:text-slate-900 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-500">{{ __('messages.' . $key) }}</span></label>
                @endforeach
            </fieldset>
            <label class="block rounded-3xl bg-gray-100 dark:bg-slate-800 px-[18px] pt-3 pb-2"><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.how_much') }}</span>
                <span class="flex items-baseline gap-2"><input name="amount" data-amount type="text" inputmode="decimal" required autocomplete="off" placeholder="{{ num(0) }}" class="{{ $bare }} text-[2.625rem] leading-[1.15] tracking-[-0.05em] tabular-nums"><span class="text-[1.75rem] text-gray-400">{{ currency_sign($currency) }}</span></span>
                @if($sheetError === 'movement') @error('amount')<span class="text-[0.8125rem] text-red-700 dark:text-red-300">{{ $message }}</span>@enderror @endif</label>
            <x-rows>
                <x-row :label="__('messages.when')"><x-pick as="input" type="date" name="occurred_at" value="{{ $today }}" max="{{ $today }}" /></x-row>
                <x-row :label="__('messages.note')"><x-pick as="input" name="description" maxlength="160" placeholder="{{ __('messages.optional') }}" /></x-row>
            </x-rows>
            <x-save-bar>{{ __('messages.record_movement') }}</x-save-bar>
            {{-- Purchases have a page of their own; this form is for money in
                 and cash taken out. --}}
            <a href="{{ route('expenses.create') }}" class="flex items-center justify-center min-h-11 text-[0.9375rem] font-medium text-gray-900 dark:text-white underline underline-offset-4 decoration-gray-300">{{ __('messages.movement_purchase_hint') }}</a>
        </form>
    </x-sheet>
@endsection
