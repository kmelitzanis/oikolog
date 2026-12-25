{{--
    The places money is kept: what each holds and how this month moved it. An
    envelope shows its cycle instead: what is left of it and when it refills.

    Expects: $rows (account / balance / cycle / movements).
--}}
@forelse($rows as $row)
    @php($a = $row['account'])
    @php($c = $row['cycle'])
    <a href="{{ route('accounts.show', $a) }}" class="flex items-center gap-3 min-h-[62px] py-1.5 rounded-2xl lg:-mx-2 lg:px-2 lg:hover:bg-gray-50 lg:dark:hover:bg-slate-700/50 {{ $a->is_active ? '' : 'opacity-60' }}">
        <span class="shrink-0 w-[42px] h-[42px] rounded-full bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 flex items-center justify-center" aria-hidden="true"><span class="material-icons-round text-[20px]">{{ $a->icon }}</span></span>
        <span class="flex-1 min-w-0">
            <span class="flex items-baseline justify-between gap-3 text-base tracking-[-0.015em]">
                <span class="font-medium text-gray-900 dark:text-white truncate">{{ $a->name }}@if($a->is_shared) <span class="material-icons-round !text-[16px] text-gray-500 dark:text-slate-400 align-[-2px]" title="{{ __('messages.shared_with_family') }}">group</span>@endif</span>
                <span class="shrink-0 font-medium tabular-nums {{ ($c ? $c['over'] > 0 : $row['balance'] < 0) ? 'text-red-700 dark:text-red-300' : 'text-gray-900 dark:text-white' }}">{{ money($c ? $c['left'] : $row['balance'], $a->currency_code) }}</span>
            </span>
            @if($c)
                @php($pct = $c['available'] > 0 ? min(100, round($c['spent'] / $c['available'] * 100)) : 100)
                <span class="block my-1.5 h-1.5 rounded-full bg-gray-200 dark:bg-slate-600 overflow-hidden"><span class="block h-full rounded-full {{ $c['over'] > 0 ? 'bg-red-600' : 'bg-amber-500' }}" style="width: {{ $pct }}%"></span></span>
                <span class="block text-sm text-gray-500 dark:text-slate-400 tabular-nums">{{ $c['over'] > 0 ? __('messages.cycle_over', ['amount' => money($c['over'], $a->currency_code)]) : __('messages.cycle_spent_of', ['spent' => num($c['spent']), 'total' => money($c['available'], $a->currency_code)]) }} · {{ __('messages.cycle_resets', ['date' => $c['end']->copy()->addSecond()->translatedFormat('j M')]) }}</span>
            @else
                <span class="block text-sm text-gray-500 dark:text-slate-400 truncate tabular-nums">
                    @if(! $a->is_active){{ __('messages.inactive') }}
                    @elseif($row['movements']['in'] > 0 || $row['movements']['out'] > 0){{ collect([$row['movements']['in'] > 0 ? '+' . money($row['movements']['in'], $a->currency_code) : null, $row['movements']['out'] > 0 ? '−' . money($row['movements']['out'], $a->currency_code) : null])->filter()->join('  ') }} {{ __('messages.this_month_low') }}
                    @else{{ __('messages.no_movements_this_month') }}@endif
                </span>
            @endif
        </span>
    </a>
@empty
    <x-empty-state quiet icon="account_balance_wallet" :title="__('messages.no_accounts')" :text="__('messages.no_accounts_hint')">
        <x-btn :href="route('accounts.create')" icon="add">{{ __('messages.add_account') }}</x-btn>
    </x-empty-state>
@endforelse
