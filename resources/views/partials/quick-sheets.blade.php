{{--
    The two things written down on the go, each on one screen and from any
    page: a purchase and a fill-up. Also the income that is due to come in.
--}}
@php
    $qa = $quickActions;
    $row = 'flex items-center gap-3 min-h-[58px] px-[18px] py-2';
    $label = 'text-[0.9375rem] text-gray-500 dark:text-slate-400';
    $pick = 'min-w-0 flex-1 bg-transparent border-0 outline-none text-right text-[0.9375rem] font-medium text-gray-900 dark:text-white dark:[&>option]:bg-slate-800 focus-visible:underline';
    $box = 'rounded-3xl bg-gray-100 dark:bg-slate-800 divide-y divide-gray-200 dark:divide-slate-700';
    $chip = 'min-h-11 px-[17px] rounded-full text-[0.9375rem] font-medium transition';
    $chipOn = 'bg-slate-900 text-white dark:bg-white dark:text-slate-900';
    $chipOff = 'bg-gray-100 text-gray-900 dark:bg-slate-800 dark:text-white';
    $save = 'w-full min-h-14 rounded-full bg-amber-500 hover:bg-amber-400 disabled:opacity-60 text-slate-900 text-[1.0625rem] font-semibold transition';
    $sign = currency_sign(auth()->user()->currency_code);
@endphp

{{-- ── Purchase ─────────────────────────────────────────────────────── --}}
<x-sheet name="purchase" :title="__('messages.expense_add')">
    <form method="POST" action="{{ route('expenses.store') }}" data-inplace="reset" class="space-y-3.5"
          x-data="{
              shops: @js($qa['shops']), name: '', other: @js(! $qa['shops']), category: 'groceries',
              account: @js($qa['account'] ?? ''), home: @js($qa['account'] ?? ''),
              pick(shop) { this.other = false; this.name = shop.name; this.category = shop.category; this.account = shop.account && [...this.$refs.account.options].some(o => o.value === shop.account) ? shop.account : this.home; },
          }"
          @reset="name = ''; other = @js(! $qa['shops']); category = 'groceries'; account = home"
          @open-sheet.window="if ($event.detail === 'purchase') setTimeout(() => $refs.amount.focus(), 60)">
        @csrf
        <input type="hidden" name="stay" value="1">

        <label class="block text-center py-1">
            <span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.how_much') }}</span>
            <span class="flex items-baseline justify-center gap-1.5">
                <input x-ref="amount" name="amount" data-amount type="text" inputmode="decimal" required placeholder="{{ num(0) }}" autocomplete="off"
                       class="field-sizing-content min-w-[2ch] max-w-[80%] bg-transparent border-0 outline-none text-center text-[3.25rem] leading-tight font-normal tracking-[-0.055em] tabular-nums text-gray-900 dark:text-white placeholder:text-gray-300 dark:placeholder:text-slate-600">
                <span class="text-[1.75rem] text-gray-400 dark:text-slate-400">{{ $sign }}</span>
            </span>
        </label>

        <div>
            <span class="block text-sm text-gray-500 dark:text-slate-400 ml-1.5 mb-2">{{ __('messages.from_where') }}</span>
            <div class="flex flex-wrap gap-2" x-show="shops.length">
                <template x-for="shop in shops" :key="shop.name">
                    <button type="button" @click="pick(shop)" :aria-pressed="! other && name === shop.name" x-text="shop.name"
                            class="{{ $chip }} max-w-full truncate" :class="! other && name === shop.name ? '{{ $chipOn }}' : '{{ $chipOff }}'"></button>
                </template>
                <button type="button" @click="other = true; name = ''; $nextTick(() => $refs.name.focus())" :aria-pressed="other"
                        class="{{ $chip }}" :class="other ? '{{ $chipOn }}' : '{{ $chipOff }}'">{{ __('messages.other_one') }}</button>
            </div>
            <input x-ref="name" x-show="other" name="name" x-model="name" required maxlength="160" autocomplete="off" aria-label="{{ __('messages.expense_what') }}"
                   placeholder="{{ __('messages.expense_what_short_ph') }}"
                   class="w-full mt-2 h-14 px-[18px] rounded-full bg-gray-100 dark:bg-slate-800 border-0 outline-none focus:ring-2 focus:ring-amber-500 text-base text-gray-900 dark:text-white">
        </div>

        <div class="{{ $box }}">
            <label class="{{ $row }}"><span class="{{ $label }}">{{ __('messages.category') }}</span>
                <span class="flex-1 min-w-0 flex"><x-pick name="category" x-model="category">
                    @foreach(\App\Models\Expense::CATEGORIES as $category => $icon)
                        <option value="{{ $category }}">{{ __('messages.expense_category_' . $category) }}</option>
                    @endforeach
                </x-pick></span></label>
            <label class="{{ $row }}" @if($qa['accounts']->isEmpty()) hidden @endif><span class="{{ $label }}">{{ __('messages.from') }}</span>
                <span class="flex-1 min-w-0 flex"><x-pick name="account_id" x-ref="account" x-model="account">
                    @foreach($qa['accounts'] as $account)
                        <option value="{{ $account->id }}">{{ $account->name }}</option>
                    @endforeach
                </x-pick></span></label>
            <label class="{{ $row }}"><span class="{{ $label }}">{{ __('messages.when') }}</span>
                <span class="ml-auto w-32"><input type="date" name="spent_at" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required
                       class="w-full bg-transparent border-0 outline-none text-right text-[0.9375rem] font-medium text-gray-900 dark:text-white"></span></label>
            @if(auth()->user()->family_id)
                <label class="{{ $row }} cursor-pointer"><span class="flex-1 text-[0.9375rem] font-medium text-gray-900 dark:text-white">{{ __('messages.expense_share') }}</span>
                    <input type="hidden" name="is_shared" value="0"><input type="checkbox" name="is_shared" value="1" checked class="switch"></label>
            @endif
        </div>
        <button type="submit" class="{{ $save }}">{{ __('messages.save') }}</button>
    </form>
</x-sheet>

{{-- ── Fill-up ──────────────────────────────────────────────────────── --}}
@if($qa['vehicles']->isNotEmpty())
    <x-sheet name="fuel" :title="__('messages.fuel_short')">
        @php
            $cars = $qa['vehicles']->map(fn ($v) => [
                'id' => $v->id, 'name' => $v->name, 'km' => num($v->odometer_km, 0),
                'action' => route('vehicles.expenses.store', $v),
            ])->values();
            $field = 'min-w-0 rounded-[26px] bg-gray-100 dark:bg-slate-800 px-[18px] py-3 block focus-within:ring-2 focus-within:ring-amber-500';
            $big = 'w-full min-w-0 bg-transparent border-0 outline-none p-0 text-[2rem] leading-tight font-normal tracking-[-0.045em] tabular-nums text-gray-900 dark:text-white placeholder:text-gray-300 dark:placeholder:text-slate-600';
        @endphp
        <form method="POST" :action="cars[car].action" data-inplace="reset" class="space-y-3.5"
              x-data="{
                  cars: @js($cars), car: 0, cost: '', litres: '',
                  get price() { const p = parseAmount(this.cost) / parseAmount(this.litres, 'fine'); return isFinite(p) && p > 0 ? formatAmount(p, 3) : ''; },
              }"
              @reset="cost = ''; litres = ''"
              @open-sheet.window="if ($event.detail === 'fuel') setTimeout(() => $refs.cost.focus(), 60)"
              @fuel-for.window="car = Math.max(0, cars.findIndex(c => c.id === $event.detail)); $dispatch('open-sheet', 'fuel')">
            @csrf
            <input type="hidden" name="category" value="fuel">
            @if($cars->count() > 1)
                <div class="flex flex-wrap gap-2">
                    <template x-for="(c, i) in cars" :key="c.id">
                        <button type="button" @click="car = i" :aria-pressed="car === i" x-text="c.name" class="{{ $chip }} flex-1 truncate" :class="car === i ? '{{ $chipOn }}' : '{{ $chipOff }}'"></button>
                    </template>
                </div>
            @else
                <p class="text-sm text-gray-500 dark:text-slate-400 !-mt-0.5 ml-1">{{ $cars[0]['name'] }}</p>
            @endif
            <div class="grid grid-cols-2 gap-2">
                <label class="{{ $field }}"><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.you_paid') }}</span>
                    <span class="flex items-baseline gap-1.5"><input x-ref="cost" name="amount" data-amount x-model="cost" type="text" inputmode="decimal" required placeholder="0" autocomplete="off" class="{{ $big }}"><span class="text-xl text-gray-500 dark:text-slate-400">{{ $sign }}</span></span></label>
                <label class="{{ $field }}"><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.vehicle_litres') }}</span>
                    <span class="flex items-baseline gap-1.5"><input name="litres" data-amount="fine" x-model="litres" type="text" inputmode="decimal" required placeholder="0" autocomplete="off" class="{{ $big }}"><span class="text-xl text-gray-500 dark:text-slate-400">L</span></span></label>
            </div>
            <p x-show="price" class="text-sm text-gray-600 dark:text-slate-300 !-mt-1 ml-1.5 tabular-nums" x-text="@js(__('messages.fuel_price_is')).replace(':price', price)"></p>
            <label class="{{ $field }}"><span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.km_now') }}</span>
                <input name="odometer_km" data-amount="int" type="text" inputmode="numeric" autocomplete="off" placeholder="0" class="{{ $big }}">
                <span class="block text-[0.8125rem] text-gray-500 dark:text-slate-400 tabular-nums" x-text="@js(__('messages.km_last')).replace(':km', cars[car].km)"></span></label>
            <div class="{{ $box }}">
                <label class="{{ $row }}"><span class="{{ $label }}">{{ __('messages.vehicle_fuel_station') }}</span>
                    <input name="station" maxlength="120" list="fuel-stations" autocomplete="off" placeholder="{{ __('messages.optional') }}" class="{{ $pick }} placeholder:font-normal placeholder:text-gray-400 dark:placeholder:text-slate-500">
                    <datalist id="fuel-stations">@foreach(['Shell', 'EKO', 'Aegean', 'Avin', 'Revoil', 'BP', 'Elin'] as $station)<option value="{{ $station }}">@endforeach</datalist></label>
                <label class="{{ $row }}"><span class="{{ $label }}">{{ __('messages.when') }}</span>
                    <span class="ml-auto w-32"><input type="date" name="spent_at" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required class="w-full bg-transparent border-0 outline-none text-right text-[0.9375rem] font-medium text-gray-900 dark:text-white"></span></label>
                <label class="{{ $row }} cursor-pointer"><span class="flex-1"><span class="block text-[0.9375rem] font-medium text-gray-900 dark:text-white">{{ __('messages.filled_up') }}</span><span class="block text-[0.8125rem] text-gray-500 dark:text-slate-400">{{ __('messages.filled_up_hint') }}</span></span>
                    <input type="hidden" name="is_full_tank" value="0"><input type="checkbox" name="is_full_tank" value="1" checked class="switch"></label>
            </div>
            <button type="submit" class="{{ $save }}">{{ __('messages.save') }}</button>
        </form>
    </x-sheet>
@endif

{{-- ── Income that came in ──────────────────────────────────────────── --}}
<x-sheet name="income" :title="__('messages.fab_income')">
    <div class="space-y-1" data-live="incomes">
        @forelse($qa['incomes'] as $income)
            <x-income-row :income="$income" />
        @empty
            <p class="text-[0.9375rem] text-gray-500 dark:text-slate-400 px-1 py-2">{{ __('messages.no_income_due') }}</p>
        @endforelse
    </div>
    <x-btn variant="ghost" size="lg" block :href="route('income.create')" icon="add">{{ __('messages.add_income') }}</x-btn>
</x-sheet>
