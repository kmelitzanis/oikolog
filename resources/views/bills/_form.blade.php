{{--
    A bill on one screen: what, how much, how often; the rest is already filled
    in, and what few bills need sits folded at the end. Save is always in view.
    Used by the create and edit pages and by the panel beside the bills list.
--}}
@php
    $bill = $bill ?? null;
    $editing = (bool) $bill;
    $symbol = currency_sign($editing ? $bill->currency_code : auth()->user()->currency_code);
    $vehicles = $vehicles ?? collect();
    $amount = old('amount', $editing ? $bill->amount : null);
    $extras = ['debt_remaining', 'provider_id', 'default_account_id', 'end_date', 'url', 'notes', 'receipts', 'vehicle_id'];
    $panel = 'rounded-3xl bg-white dark:bg-slate-800 in-[[role=dialog]]:bg-gray-100';
    $bare = 'w-full min-w-0 bg-transparent border-0 outline-none p-0 text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500';
    $error = 'text-[0.8125rem] text-red-700 dark:text-red-300 px-[18px] pb-2';
@endphp
<form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('bills.update', $bill) : route('bills.store') }}" class="space-y-3.5"
      x-data="billForm({
          freq: @js(old('frequency', $editing ? $bill->frequency : 'monthly')),
          categoryId: @js((string) old('category_id', $editing ? $bill->category_id : '')),
          providerId: @js((string) old('provider_id', $editing ? $bill->provider_id : '')),
          varies: @js((bool) old('cost_varies', $editing ? $bill->cost_varies : false)),
          notify: @js((string) (old('notify_enabled', $editing ? (int) $bill->notify_enabled : 1) ? old('notify_days_before', $editing ? $bill->notify_days_before : 3) : '0')),
          vehicleCategories: @js($categories->whereNotNull('vehicle_expense')->pluck('id')->values()),
          categories: @js($categories->map(fn ($c) => ['id' => (string) $c->id, 'name' => $c->name, 'icon' => $c->icon ?: 'receipt'])->values()),
          providers: @js($providers),
          chosen: @js($editing || old('category_id')),
      })">
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="{{ $panel }} divide-y divide-gray-200 dark:divide-slate-700">
        <label class="flex items-center gap-3 min-h-[72px] px-[18px]">
            <span class="flex-1 min-w-0">
                <span class="block text-sm text-gray-500 dark:text-slate-400">{{ __('messages.what_is_it') }}</span>
                <input name="name" required maxlength="120" autocomplete="off" value="{{ old('name', $bill?->name) }}" @input="guess($el.value)" placeholder="{{ __('messages.bill_name_ph') }}" class="{{ $bare }} text-[1.3125rem] font-medium tracking-[-0.025em]">
            </span>
            <span class="shrink-0 w-[42px] h-[42px] rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-900 flex items-center justify-center" aria-hidden="true"><span class="material-icons-round text-[22px]" x-text="icon">receipt</span></span>
        </label>
        @error('name')<p class="{{ $error }}">{{ $message }}</p>@enderror
        <label class="block px-[18px] pt-2.5 pb-2">
            <span class="block text-sm text-gray-500 dark:text-slate-400" x-text="varies ? @js(__('messages.how_much_about')) : @js(__('messages.how_much'))">{{ __('messages.how_much') }}</span>
            <span class="flex items-baseline gap-2">
                <input name="amount" data-amount type="text" inputmode="decimal" autocomplete="off" :required="! varies" value="{{ is_numeric($amount) && ! ($editing && $bill->cost_varies && (float) $amount == 0) ? num($amount) : $amount }}" placeholder="{{ num(0) }}" class="{{ $bare }} text-[2.625rem] leading-[1.15] tracking-[-0.05em] tabular-nums">
                <span class="text-[1.75rem] text-gray-400 dark:text-slate-400">{{ $symbol }}</span>
            </span>
        </label>
        @error('amount')<p class="{{ $error }}">{{ $message }}</p>@enderror
        <x-row :label="__('messages.cost_varies_each')" :hint="__('messages.cost_varies_each_hint')" switch>
            <input type="hidden" name="cost_varies" value="0"><input type="checkbox" name="cost_varies" value="1" x-model="varies" class="switch"></x-row>
    </div>

    <fieldset>
        <legend class="text-sm text-gray-500 dark:text-slate-400 ml-1.5 mb-2">{{ __('messages.how_often') }}</legend>
        <div class="grid grid-cols-3 gap-2">
            @foreach(['monthly','bimonthly','quarterly','semiannual','yearly','once','weekly','biweekly'] as $val)
                <label class="cursor-pointer {{ in_array($val, ['weekly', 'biweekly']) ? 'max-sm:text-[0.8125rem]' : '' }}">
                    <input type="radio" name="frequency" value="{{ $val }}" x-model="freq" class="sr-only peer">
                    <span class="min-h-11 px-1.5 rounded-full text-sm font-medium text-center leading-tight flex items-center justify-center transition peer-focus-visible:ring-2 peer-focus-visible:ring-amber-500"
                          :class="freq === '{{ $val }}' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'bg-white dark:bg-slate-800 in-[[role=dialog]]:bg-gray-100 text-gray-900 dark:text-white'">{{ __('messages.freq_' . $val) }}</span>
                </label>
            @endforeach
        </div>
        @error('frequency')<p class="{{ $error }}">{{ $message }}</p>@enderror
    </fieldset>

    <x-rows>
        <div class="px-[18px] py-2">
            <label class="flex items-center gap-3 min-h-[42px]"><span class="shrink-0 text-[0.9375rem] text-gray-500 dark:text-slate-400" x-text="freq === 'once' ? @js(__('messages.due_label')) : @js($editing ? __('messages.start_date') : __('messages.first_time'))"></span>
                <span class="flex-1 min-w-0"><x-pick as="input" type="date" name="start_date" required value="{{ old('start_date', $editing ? $bill->start_date->format('Y-m-d') : now()->format('Y-m-d')) }}" /></span></label>
            @error('start_date')<p class="{{ $error }} !px-0">{{ $message }}</p>@enderror
        </div>
        <x-row :label="__('messages.category')" name="category_id">
            <x-pick name="category_id" required x-model="categoryId" @change="chosen = true; providerId = ''">
                <option value="">{{ __('messages.choose') }}</option>
                @foreach($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach
            </x-pick></x-row>
        @if($vehicles->isNotEmpty())
            <div x-show="vehicleCategories.includes(categoryId)" x-cloak>
                <x-row :label="__('messages.bill_vehicle')" name="vehicle_id">
                    @php $selectedVehicle = old('vehicle_id', $editing ? $bill->vehicle_id : request('vehicle_id')); @endphp
                    <x-pick name="vehicle_id" ::disabled="! vehicleCategories.includes(categoryId)">
                        <option value="">{{ __('messages.bill_no_vehicle') }}</option>
                        @foreach($vehicles as $v)<option value="{{ $v->id }}" @selected((string) $selectedVehicle === (string) $v->id)>{{ $v->plate ? $v->plate . ' · ' . $v->name : $v->name }}</option>@endforeach
                    </x-pick></x-row>
            </div>
        @endif
        <x-row :label="__('messages.reminder')" name="notify_days_before">
            <input type="hidden" name="notify_enabled" :value="notify === '0' ? 0 : 1">
            <input type="hidden" name="notify_days_before" :value="notify === '0' ? 3 : notify">
            <x-pick x-model="notify">
                <option value="0">{{ __('messages.reminder_none') }}</option>
                @foreach(collect([1, 3, 7, 14])->push((int) old('notify_days_before', $editing ? $bill->notify_days_before : 3))->filter()->unique()->sort() as $d)<option value="{{ $d }}">{{ trans_choice('messages.days_before', $d, ['count' => $d]) }}</option>@endforeach
            </x-pick></x-row>
        @if(auth()->user()->family_id)
            <x-row :label="__('messages.who_sees_it')" name="is_shared">
                <x-pick name="is_shared">
                    <option value="1" @selected(old('is_shared', $editing ? $bill->is_shared : true))>{{ __('messages.whole_family') }}</option>
                    <option value="0" @selected(! old('is_shared', $editing ? $bill->is_shared : true))>{{ __('messages.only_me') }}</option>
                </x-pick></x-row>
        @endif
    </x-rows>

    <details class="group {{ $panel }}" @if($errors->hasAny($extras) || ($editing && ($bill->tracksDebt() || $bill->end_date || $bill->notes || $bill->url || $bill->provider_id))) open @endif>
        <summary class="list-none flex items-center gap-2 min-h-[58px] px-[18px] text-[0.9375rem] font-medium text-gray-900 dark:text-white"><span class="flex-1">{{ __('messages.bill_more') }}</span><span class="material-icons-round text-xl text-gray-500 dark:text-slate-400 transition-transform group-open:rotate-180" aria-hidden="true">expand_more</span></summary>
        <div class="border-t border-gray-200 dark:border-slate-700 divide-y divide-gray-200 dark:divide-slate-700">
            {{-- A loan or a card: the whole outstanding total, which each payment
                 chips away at until the bill retires itself. --}}
            <x-row :label="__('messages.debt_remaining')" name="debt_remaining" :hint="__('messages.debt_remaining_hint')">
                @php $debt = old('debt_remaining', $bill?->debt_remaining); @endphp
                <x-pick as="input" name="debt_remaining" data-amount inputmode="decimal" autocomplete="off" value="{{ is_numeric($debt) ? num($debt) : $debt }}" placeholder="{{ __('messages.no') }}" /></x-row>
            <div x-show="providers.length" class="divide-y divide-gray-200 dark:divide-slate-700">
                <x-row :label="__('messages.provider')" name="provider_id">
                    <x-pick name="provider_id" x-model="providerId">
                        <option value="">{{ __('messages.no_provider') }}</option>
                        <template x-for="p in offered" :key="p.id"><option :value="p.id" :selected="p.id === providerId" x-text="p.name"></option></template>
                    </x-pick></x-row>
            </div>
            @if($accounts->isNotEmpty())
                <x-row :label="__('messages.usually_paid_from')" name="default_account_id">
                    <x-pick name="default_account_id">
                        <option value="">{{ __('messages.no_default_account') }}</option>
                        @foreach($accounts as $acc)<option value="{{ $acc->id }}" @selected((string) old('default_account_id', $bill?->default_account_id) === (string) $acc->id)>{{ $acc->name }}</option>@endforeach
                    </x-pick></x-row>
            @endif
            <x-row :label="__('messages.end_date')" name="end_date"><x-pick as="input" type="date" name="end_date" value="{{ old('end_date', $bill?->end_date?->format('Y-m-d')) }}" /></x-row>
            <x-row :label="__('messages.service_url')" name="url"><x-pick as="input" type="url" name="url" value="{{ old('url', $bill?->url) }}" placeholder="https://" /></x-row>
            <label class="block px-[18px] py-3"><span class="block text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.notes') }}</span>
                <textarea name="notes" rows="2" maxlength="5000" class="{{ $bare }} mt-1 text-base sm:text-[0.9375rem] resize-none field-sizing-content">{{ old('notes', $bill?->notes) }}</textarea></label>
            <div class="px-[18px] py-3">
                <div id="receipts-drop-area" class="w-full min-h-14 flex flex-wrap items-center gap-2.5 cursor-pointer">
                    <span class="material-icons-round text-gray-500 dark:text-slate-400" aria-hidden="true">attach_file</span>
                    <span id="receipts-drop-text" class="flex-1 text-[0.9375rem] text-gray-900 dark:text-white font-medium">{{ __('messages.add_receipts') }}</span>
                    <input id="receipts-input" type="file" name="receipts[]" accept="image/*,application/pdf" class="hidden" multiple aria-label="{{ __('messages.receipts') }}">
                    <div id="receipts-preview" class="flex flex-wrap gap-2"></div>
                </div>
                @if($editing && ! empty($receiptItems = $bill->receiptItems()))
                    <div class="mt-2 flex gap-2 flex-wrap">
                        @foreach($receiptItems as $receipt)
                            <a href="{{ $receipt['url'] }}" target="_blank" rel="noopener noreferrer" title="{{ $receipt['name'] }}" class="w-20 h-20 overflow-hidden rounded-2xl flex items-center justify-center bg-gray-100 dark:bg-slate-700">
                                @if($receipt['is_image'])<img src="{{ $receipt['url'] }}" class="w-full h-full object-cover" alt="{{ $receipt['name'] }}" loading="lazy">
                                @else<span class="material-icons-round text-2xl text-gray-600 dark:text-slate-300" aria-hidden="true">picture_as_pdf</span>@endif
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </details>

    <x-save-bar />
</form>
