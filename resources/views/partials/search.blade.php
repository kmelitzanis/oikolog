{{-- Find anything by name: bills, income, purchases, lists, recipes, vehicles. --}}
<x-sheet name="search" :title="__('messages.search')">
    <div x-data="{
            q: '', results: [], done: false, turn: 0,
            async find() {
                const q = this.q.trim(), turn = ++this.turn;
                if (q.length < 2) { this.results = []; this.done = false; return; }
                try {
                    const r = await fetch(@js(route('search')) + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
                    if (turn !== this.turn) return;
                    this.results = r.ok ? await r.json() : [];
                    this.done = true;
                } catch (e) { this.results = []; }
            },
         }"
         @open-sheet.window="if ($event.detail === 'search') setTimeout(() => $refs.q.focus(), 60)">
        <label class="flex items-center gap-2.5 h-14 px-[18px] rounded-full bg-gray-100 dark:bg-slate-800 focus-within:ring-2 focus-within:ring-amber-500">
            <span class="material-icons-round text-xl text-gray-500 dark:text-slate-400" aria-hidden="true">search</span>
            <input x-ref="q" type="search" x-model="q" @input.debounce.200ms="find()" autocomplete="off" aria-label="{{ __('messages.search_everywhere') }}" placeholder="{{ __('messages.search_everywhere_ph') }}"
                   class="flex-1 min-w-0 bg-transparent border-0 outline-none text-base text-gray-900 dark:text-white">
        </label>
        <div class="mt-2 max-h-[60vh] overflow-y-auto">
            <template x-for="r in results" :key="r.url">
                <a :href="r.url" class="flex items-center gap-3 min-h-14 px-1 rounded-2xl hover:bg-gray-100 dark:hover:bg-slate-800">
                    <span class="shrink-0 w-[42px] h-[42px] rounded-full bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 flex items-center justify-center"><span class="material-icons-round text-[20px]" x-text="r.icon" aria-hidden="true"></span></span>
                    <span class="flex-1 min-w-0"><span class="block text-base font-medium tracking-[-0.015em] text-gray-900 dark:text-white truncate" x-text="r.name"></span><span class="block text-sm text-gray-500 dark:text-slate-400 truncate" x-text="r.info"></span></span>
                </a>
            </template>
            <p x-show="done && ! results.length" class="text-[0.9375rem] text-gray-500 dark:text-slate-400 px-1 py-4">{{ __('messages.no_results') }}</p>
        </div>
    </div>
</x-sheet>
