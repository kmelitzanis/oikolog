@extends('layouts.app')
@section('title', $recipe->name)

@php
    $total = $recipe->totalMinutes();
    $stepGroups = $recipe->stepsBySection();
    $ingredientGroups = $recipe->ingredientsBySection();
@endphp

@section('content')
    @php
        $image = $recipe->imageUrl();
        $card = 'rounded-[30px] bg-white dark:bg-slate-800 p-5';
        $h2 = 'text-xl font-medium tracking-[-0.03em] text-gray-900 dark:text-white';
        $sub = 'text-[0.9375rem] text-gray-500 dark:text-slate-400';
        $seg = 'min-h-11 rounded-full text-[0.9375rem] font-medium';
    @endphp
    <div class="max-w-[1040px] mx-auto"
         x-data="{
            servings: {{ max($recipe->servings, 1) }},
            baseServings: {{ max($recipe->servings, 1) }},
            listMode: '{{ $shoppingLists->isNotEmpty() ? 'existing' : 'new' }}',
            listId: '{{ $shoppingLists->first()->id ?? '' }}',
            newListName: @js($recipe->name),
            working: false,
            scaled(q) { return (Math.round(q * this.servings / this.baseServings * 100) / 100).toLocaleString(document.documentElement.lang); },
            async sendToList() {
                this.working = true;
                const body = { servings: this.servings };
                if (this.listMode === 'existing') body.shopping_list_id = this.listId; else body.new_list_name = this.newListName;
                try {
                    const res = await fetch('{{ route('recipes.to-shopping-list', $recipe) }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                        body: JSON.stringify(body),
                    });
                    const data = await res.json();
                    if (! res.ok) { window.toast(data.message, { error: true }); return; }
                    $dispatch('close-sheets');
                    window.toast(data.msg || data.message);
                    setTimeout(() => { if (data.url) location.assign(data.url); }, 900);
                } catch (e) { window.toast(@js(__('messages.save_failed')), { error: true }); } finally { this.working = false; }
            },
         }">

        <x-back-header :href="route('recipes.index')" :title="$recipe->name" :subtitle="collect([
            $recipe->difficulty ? __('messages.' . $recipe->difficulty) : null,
            $recipe->prep_minutes ? __('messages.prep_time') . ' ' . $recipe->prep_minutes . '′' : null,
            $recipe->cook_minutes ? __('messages.cook_time') . ' ' . $recipe->cook_minutes . '′' : null,
        ])->filter()->join(' · ')">
            <x-slot:actions>
                <x-icon-btn :href="route('recipes.edit', $recipe)" icon="edit" class="!w-11 !h-11 !bg-white dark:!bg-slate-800" title="{{ __('messages.edit') }}" aria-label="{{ __('messages.edit') }}" />
            </x-slot:actions>
        </x-back-header>

        <div class="grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] gap-3 items-start">
            <aside class="min-w-0 space-y-3">
                @if($image)<img src="{{ $image }}" alt="{{ $recipe->name }}" class="w-full aspect-[4/3] object-cover rounded-[30px]">@endif
                @if($recipe->description || $recipe->source_url)
                    <section class="{{ $card }} text-[0.9375rem] text-gray-700 dark:text-slate-200 space-y-2">
                        @if($recipe->description)<p class="whitespace-pre-line">{{ $recipe->description }}</p>@endif
                        {{-- Attribution: an imported recipe is someone else's work. --}}
                        @if($recipe->source_url)<a href="{{ $recipe->source_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 min-h-9 max-w-full font-medium text-gray-900 dark:text-white underline underline-offset-4 decoration-gray-300"><span class="truncate">{{ parse_url($recipe->source_url, PHP_URL_HOST) }}</span><span class="material-icons-round !text-[18px]" aria-hidden="true">open_in_new</span></a>@endif
                    </section>
                @endif

                <section class="{{ $card }}">
                    <div class="flex items-center justify-between gap-3 mb-2"><h2 class="{{ $h2 }}">{{ __('messages.ingredients') }}</h2>
                        <div class="flex items-center rounded-full bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white" role="group" aria-label="{{ __('messages.servings') }}">
                            <button type="button" @click="servings = Math.max(1, servings - 1)" aria-label="{{ __('messages.fewer') }}" class="w-11 h-11 flex items-center justify-center"><span class="material-icons-round text-xl" aria-hidden="true">remove</span></button>
                            <span class="min-w-6 text-center font-medium tabular-nums" aria-live="polite" x-text="servings"></span>
                            <button type="button" @click="servings = Math.min(50, servings + 1)" aria-label="{{ __('messages.more') }}" class="w-11 h-11 flex items-center justify-center"><span class="material-icons-round text-xl" aria-hidden="true">add</span></button>
                        </div></div>
                    {{-- Grouped by section; the heading only appears when the
                         recipe is actually written in parts. --}}
                    @forelse($ingredientGroups as $section => $items)
                        @if(filled($section))<h3 class="{{ $sub }} mt-3">{{ $section }}</h3>@endif
                        <ul class="divide-y divide-gray-100 dark:divide-slate-700">
                            @foreach($items as $ing)<li class="flex items-center justify-between gap-4 min-h-12 text-base text-gray-900 dark:text-white"><span>{{ $ing->name }}</span><span class="shrink-0 font-medium tabular-nums"><span x-text="scaled({{ (float) $ing->quantity }})"></span> <span class="font-normal text-gray-500 dark:text-slate-400">{{ $ing->unitLabel() }}</span></span></li>@endforeach
                        </ul>
                    @empty
                        <p class="{{ $sub }} py-2">{{ __('messages.no_ingredients') }}</p>
                    @endforelse
                    @if($ingredientGroups->isNotEmpty())<button type="button" @click="$dispatch('open-sheet', 'to-list')" class="w-full mt-3 min-h-14 rounded-full bg-amber-500 hover:bg-amber-400 text-slate-900 text-[1.0625rem] font-semibold">{{ __('messages.add_to_list') }}</button>@endif
                </section>

                {{-- Per serving, so it does not follow the stepper above. --}}
                @php($facts = $recipe->nutritionFacts())
                @if($facts)
                    <section class="{{ $card }}">
                        <h2 class="{{ $h2 }} mb-1">{{ __('messages.nutrition_per_serving') }}</h2>
                        <dl class="divide-y divide-gray-100 dark:divide-slate-700 text-[0.9375rem]">
                            @foreach($facts as $key => $value)<div class="flex items-center justify-between gap-3 min-h-11"><dt class="text-gray-500 dark:text-slate-400">{{ __('messages.nutrient_' . $key) }}</dt><dd class="font-medium text-gray-900 dark:text-white tabular-nums">{{ qty($value, 1) }} {{ match ($key) { 'calories' => 'kcal', 'sodium' => 'mg', default => 'g' } }}</dd></div>@endforeach
                        </dl>
                    </section>
                @endif
            </aside>

            <section class="{{ $card }} lg:p-7 min-w-0">
                <h2 class="{{ $h2 }} mb-4">{{ __('messages.instructions') }}</h2>
                @forelse($stepGroups as $section => $groupSteps)
                    @if(filled($section))<h3 class="{{ $sub }} {{ $loop->first ? '' : 'mt-6' }} mb-3">{{ $section }}</h3>@endif
                    <ol class="space-y-5">
                        {{-- A step can be ticked off while cooking; it is not saved. --}}
                        @foreach($groupSteps as $i => $step)
                            <li x-data="{ done: false }"><button type="button" @click="done = ! done" :aria-pressed="done" class="w-full text-left flex gap-4">
                                <span class="w-9 h-9 shrink-0 rounded-full font-medium flex items-center justify-center" :class="done ? 'bg-gray-100 dark:bg-slate-700 text-emerald-700 dark:text-emerald-400' : 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'"><span x-show="! done">{{ $i + 1 }}</span><span x-show="done" x-cloak class="material-icons-round text-xl" aria-hidden="true">check</span></span>
                                <span class="pt-1.5 text-base lg:text-[1.0625rem] leading-relaxed" :class="done ? 'text-gray-500 dark:text-slate-400' : 'text-gray-900 dark:text-white'">{{ $step->text }}</span></button></li>
                        @endforeach
                    </ol>
                @empty
                    <p class="{{ $sub }}">{{ __('messages.no_instructions') }}</p>
                    <x-btn variant="ghost" :href="route('recipes.edit', $recipe)" class="mt-3">{{ __('messages.edit_recipe') }}</x-btn>
                @endforelse
            </section>
        </div>

        <x-sheet name="to-list" :title="__('messages.add_to_list')">
            <p class="{{ $sub }} ml-1 !-mt-1">{{ __('messages.servings') }}: <span x-text="servings"></span></p>
            @if($shoppingLists->isNotEmpty())
                <div class="grid grid-cols-2 gap-1 p-1 rounded-full bg-gray-100 dark:bg-slate-800">
                    @foreach(['existing' => 'existing_list', 'new' => 'new_list'] as $mode => $key)<button type="button" @click="listMode = '{{ $mode }}'" :aria-pressed="listMode === '{{ $mode }}'" class="{{ $seg }}" :class="listMode === '{{ $mode }}' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'text-gray-900 dark:text-white'">{{ __('messages.' . $key) }}</button>@endforeach
                </div>
                <div x-show="listMode === 'existing'" class="space-y-2">
                    @foreach($shoppingLists as $l)<label class="flex items-center gap-3 min-h-14 px-[18px] rounded-3xl bg-gray-100 dark:bg-slate-800 cursor-pointer has-checked:bg-slate-900 has-checked:text-white dark:has-checked:bg-white dark:has-checked:text-slate-900 text-gray-900 dark:text-white"><input type="radio" class="sr-only" value="{{ $l->id }}" x-model="listId"><span class="flex-1 text-base font-medium truncate">{{ $l->name }}</span><span class="material-icons-round" x-show="listId === '{{ $l->id }}'" aria-hidden="true">check</span></label>@endforeach
                </div>
            @endif
            <input x-show="listMode === 'new'" type="text" x-model="newListName" placeholder="{{ __('messages.new_list_name') }}" aria-label="{{ __('messages.new_list_name') }}" class="w-full h-14 px-[18px] rounded-full bg-gray-100 dark:bg-slate-800 border-0 outline-none focus:ring-2 focus:ring-amber-500 text-base text-gray-900 dark:text-white">
            <button type="button" @click="sendToList()" :disabled="working" class="w-full min-h-14 rounded-full bg-amber-500 hover:bg-amber-400 disabled:opacity-60 text-slate-900 text-[1.0625rem] font-semibold">{{ __('messages.send_to_list') }}</button>
        </x-sheet>
    </div>
@endsection
