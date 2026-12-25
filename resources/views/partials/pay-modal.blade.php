{{--
    Global "Mark as Paid" confirmation modal.
    Triggered by dispatching a custom event from anywhere on the page:

    $dispatch('open-pay-modal', {
        billName: '...',
        amount:   '123.00',
        currency: 'EUR',
        payRoute: '/bills/{id}/pay',
        costVaries: false,
        remainingBalance: null   // pass if there's an outstanding partial balance
    })
--}}
@php
    $familyMembers = collect();
    $userAccounts  = collect();

    if (auth()->check()) {
        $authUser = auth()->user();

        if ($authUser->family_id) {
            $familyMembers = \App\Models\User::where('family_id', $authUser->family_id)
                ->orderBy('name')
                ->get(['id', 'name']);
        }

        // The picker labels each account with its live balance, so you can see
        // what you are about to spend against before you spend it.
        $userAccounts = \App\Support\PayDefaults::accounts();
        $fallbackAccountId = \App\Support\PayDefaults::fallback()?->id;
    }
@endphp

<div
    x-data="{
        open: false,
        billName: '',
        amount: '',
        currency: '',
        payRoute: '',
        costVaries: false,
        customAmount: '',
        partialAmount: '',
        paidByUserId: '{{ auth()->id() }}',
        accountId: '',
        paidAt: '{{ now()->toDateString() }}',
        paymentMode: 'full',
        remainingBalance: null,
        due: '',
        recent: [],
        submitting: false,

        currencySymbols: {'EUR':'€','USD':'$','GBP':'£','CHF':'Fr','CAD':'CA$','AUD':'A$','JPY':'¥'},
        get currencySymbol() { return this.currencySymbols[this.currency] ?? this.currency; },

        get displayAmount() {
            return formatAmount(this.remainingBalance ?? this.amount);
        },
        // The amount has to be typed: it varies, and nothing is part-paid yet.
        get asks() { return this.costVaries && this.remainingBalance === null; },
        get paying() {
            if (this.paymentMode === 'partial') return parseAmount(this.partialAmount);
            return this.asks ? parseAmount(this.customAmount) : (this.remainingBalance ?? this.amount);
        },

        openModal(data) {
            this.billName        = data.billName         ?? '';
            this.amount          = data.amount           ?? '';
            this.currency        = data.currency         ?? '';
            this.payRoute        = data.payRoute         ?? '';
            this.costVaries      = data.costVaries       ?? false;
            this.customAmount    = data.lastPaidAmount ? formatAmount(data.lastPaidAmount) : '';
            this.due             = data.due              ?? '';
            this.recent          = data.recent           ?? [];
            this.remainingBalance = data.remainingBalance ?? null;
            this.partialAmount   = '';
            this.paidByUserId    = @js(auth()->id());
            // Precedence: the bill's own account, then the user's default,
            // then whichever happens to sort first.
            this.accountId       = data.defaultAccountId || @js($fallbackAccountId ?? '');
            this.paidAt          = '{{ now()->toDateString() }}';
            this.paymentMode     = 'full';
            this.submitting      = false;
            this.open            = true;
            this.$nextTick(() => this.$refs.panel?.focus());
        },

        submit() {
            // One tap, one payment: a second tap while the first is on its
            // way recorded the bill as paid twice.
            if (!this.payRoute || this.submitting) return;

            const paying = Number(this.paying);
            if (!(paying > 0)) {
                toast(this.paymentMode === 'partial' ? @js(__('messages.enter_partial_amount')) : @js(__('messages.enter_total_amount')), { error: true });
                return;
            }
            if (this.paymentMode === 'partial') {
                const max = Number(this.remainingBalance ?? (this.asks ? parseAmount(this.customAmount) : this.amount));
                if (max > 0 && paying > max) {
                    toast(@js(__('messages.amount_exceeds_balance')).replace(':max', formatAmount(max) + ' ' + this.currencySymbol), { error: true });
                    return;
                }
            }

            this.submitting = true;
            this.$refs.payForm.action = this.payRoute;
            this.$refs.payForm.requestSubmit();
            // Sent in place: the sheet closes when the page has the answer.
            setTimeout(() => this.submitting = false, 1500);
        }
    }"
    @open-pay-modal.window="openModal($event.detail)"
    @close-sheets.window="open = false"
    @keydown.escape.window="if (open && !submitting) open = false"
>
    <div x-show="open" x-cloak :data-sheet-open="open ? '' : null" class="fixed inset-0 z-[70]">
        <div x-show="open" x-transition.opacity.duration.200ms @click="submitting || (open = false)" class="absolute inset-0 bg-slate-950/60"></div>
        <div x-show="open" x-ref="panel" tabindex="-1" role="dialog" aria-modal="true" :aria-label="billName"
             x-transition:enter="transition ease-out duration-250" x-transition:enter-start="translate-y-full lg:translate-y-6 lg:opacity-0" x-transition:enter-end="translate-y-0 lg:opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-y-0 lg:opacity-100" x-transition:leave-end="translate-y-full lg:translate-y-6 lg:opacity-0"
             class="absolute inset-x-0 bottom-0 max-h-[calc(100dvh-2rem-env(safe-area-inset-top))] overflow-y-auto outline-none rounded-t-[34px] bg-white dark:bg-slate-900 px-4 pt-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] space-y-3.5
                    lg:inset-x-auto lg:left-1/2 lg:-ml-[230px] lg:bottom-auto lg:top-[6vh] lg:w-[460px] lg:max-h-[88vh] lg:rounded-[30px] lg:p-5">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0 pl-1">
                    <h2 class="text-[1.5625rem] leading-tight font-medium tracking-[-0.035em] text-gray-900 dark:text-white truncate" x-text="billName"></h2>
                    <p x-show="due" class="text-sm text-gray-500 dark:text-slate-400 mt-0.5" x-text="@js(__('messages.due_on')).replace(':date', due)"></p>
                </div>
                <button type="button" @click="open = false" aria-label="{{ __('messages.close') }}" class="shrink-0 w-11 h-11 rounded-full bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white flex items-center justify-center"><span class="material-icons-round text-xl" aria-hidden="true">close</span></button>
            </div>

            {{-- The figure: typed when it varies or only part is paid. --}}
            <label class="block text-center py-1">
                <span class="block text-sm text-gray-500 dark:text-slate-400" x-text="paymentMode === 'partial' ? @js(__('messages.how_much_paid')) : (asks ? @js(__('messages.how_much_came')) : (remainingBalance !== null ? @js(__('messages.left_of_it')) : @js(__('messages.how_much'))))"></span>
                <span class="flex items-baseline justify-center gap-1.5">
                    <input x-show="paymentMode === 'partial'" x-model="partialAmount" type="text" inputmode="decimal" autocomplete="off" placeholder="{{ num(0) }}" aria-label="{{ __('messages.partial_amount_label') }}" class="field-sizing-content min-w-[2ch] max-w-[80%] bg-transparent border-0 outline-none text-center text-[3.25rem] leading-tight tracking-[-0.055em] tabular-nums text-gray-900 dark:text-white placeholder:text-gray-300 dark:placeholder:text-slate-600">
                    <input x-show="paymentMode !== 'partial' && asks" x-ref="custom" x-model="customAmount" type="text" inputmode="decimal" autocomplete="off" placeholder="{{ num(0) }}" aria-label="{{ __('messages.payment_amount_label') }}" class="field-sizing-content min-w-[2ch] max-w-[80%] bg-transparent border-0 outline-none text-center text-[3.25rem] leading-tight tracking-[-0.055em] tabular-nums text-gray-900 dark:text-white placeholder:text-gray-300 dark:placeholder:text-slate-600">
                    <span x-show="paymentMode !== 'partial' && ! asks" class="text-[3.25rem] leading-tight tracking-[-0.055em] tabular-nums text-gray-900 dark:text-white" x-text="displayAmount"></span>
                    <span class="text-[1.75rem] text-gray-400 dark:text-slate-400" x-text="currencySymbol"></span>
                </span>
            </label>

            <div x-show="asks && recent.length">
                <span class="block text-sm text-gray-500 dark:text-slate-400 ml-1.5 mb-2">{{ __('messages.last_times') }}</span>
                <div class="grid grid-cols-3 gap-2">
                    <template x-for="(r, i) in recent" :key="i">
                        <button type="button" @click="customAmount = formatAmount(r.amount); paymentMode = 'full'" :aria-pressed="customAmount === formatAmount(r.amount)" class="h-14 rounded-[20px] flex flex-col items-center justify-center transition"
                                :class="customAmount === formatAmount(r.amount) ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'bg-gray-100 dark:bg-slate-800 text-gray-900 dark:text-white'">
                            <span class="text-[0.9375rem] font-medium tabular-nums" x-text="formatAmount(r.amount) + ' ' + currencySymbol"></span><span class="text-[0.8125rem] opacity-80" x-text="r.month"></span></button>
                    </template>
                </div>
            </div>

            <div class="rounded-3xl bg-gray-100 dark:bg-slate-800 divide-y divide-gray-200 dark:divide-slate-700">
                <label class="flex items-center gap-3 min-h-[58px] px-[18px]"><span class="shrink-0 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.when') }}</span>
                    {{-- A payment remembered late has to be datable to the day it
                         happened: that is when the balance really moved. --}}
                    <span class="flex-1 min-w-0"><x-pick as="input" type="date" x-model="paidAt" x-effect="$el._flatpickr && $el._flatpickr.setDate(paidAt, false)" max="{{ now()->toDateString() }}" /></span></label>
                @if($userAccounts->count() > 0)
                    <label class="flex items-center gap-3 min-h-[58px] px-[18px]"><span class="shrink-0 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.from') }}</span>
                        <span class="flex-1 min-w-0 flex"><x-pick x-model="accountId" required>
                            @foreach($userAccounts as $acc)<option value="{{ $acc->id }}">{{ $acc->name }} · {{ money($acc->available(), $acc->currency_code) }}</option>@endforeach
                        </x-pick></span></label>
                @endif
                @if($familyMembers->count() > 1)
                    <label class="flex items-center gap-3 min-h-[58px] px-[18px]"><span class="shrink-0 text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.who_paid') }}</span>
                        <span class="flex-1 min-w-0 flex"><x-pick x-model="paidByUserId">
                            @foreach($familyMembers as $member)<option value="{{ $member->id }}">{{ $member->id === auth()->id() ? __('messages.me') : $member->name }}</option>@endforeach
                        </x-pick></span></label>
                @endif
                <label class="flex items-center gap-3 min-h-[62px] px-[18px] py-2 cursor-pointer"><span class="flex-1"><span class="block text-[0.9375rem] font-medium text-gray-900 dark:text-white">{{ __('messages.paid_only_part') }}</span><span class="block text-[0.8125rem] text-gray-500 dark:text-slate-400">{{ __('messages.paid_only_part_hint') }}</span></span>
                    <input type="checkbox" class="switch" :checked="paymentMode === 'partial'" @change="paymentMode = $el.checked ? 'partial' : 'full'"></label>
            </div>

            <button type="button" @click="submit()" :disabled="submitting" class="w-full min-h-14 rounded-full bg-amber-500 hover:bg-amber-400 disabled:opacity-60 text-slate-900 text-[1.0625rem] font-semibold tabular-nums transition"
                    x-text="@js(__('messages.i_paid')) + (Number(paying) > 0 ? ' ' + formatAmount(paying) + ' ' + currencySymbol : '')">{{ __('messages.i_paid') }}</button>
        </div>
    </div>

    {{-- Hidden form submitted programmatically --}}
    <form method="POST" x-ref="payForm" style="display:none" data-inplace>
        @csrf
        <input type="hidden" name="payment_mode" :value="paymentMode">
        <input type="hidden" name="paid_by_user_id" :value="paidByUserId">
        <input type="hidden" name="account_id" :value="accountId">
        <input type="hidden" name="paid_at" :value="paidAt">
        <input type="hidden" name="custom_amount" :value="parseAmount(customAmount)">
        <input type="hidden" name="partial_amount" :value="parseAmount(partialAmount)">
    </form>
</div>
