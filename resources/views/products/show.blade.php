@extends('layouts.app')
@section('title', $product->name)

{{--
    One product: what it is, what is in it, and when you bought it. The scores
    sit next to the image because they are the reason most people open this.
--}}

@section('content')
    @php
        $grade = $product->grade();
        $eco   = strtolower((string) $product->eco_score);
        $facts = $product->nutritionFacts();
        $units = [
            'calories' => 'kcal', 'protein' => 'g', 'carbs' => 'g', 'sugar' => 'g',
            'fat' => 'g', 'saturated_fat' => 'g', 'fiber' => 'g', 'salt' => 'g', 'sodium' => 'g',
        ];
        $card = 'rounded-[30px] bg-white dark:bg-slate-800 p-5 min-w-0';
        $h2 = 'text-xl font-medium tracking-[-0.03em] text-gray-900 dark:text-white';
        $sub = 'text-[0.9375rem] text-gray-500 dark:text-slate-400';
        $big = 'w-11 h-11 rounded-full inline-flex items-center justify-center text-lg font-medium shrink-0';
    @endphp

    <div class="max-w-[960px] mx-auto">
        <x-back-header :href="route('products.index')" :title="$product->name" :subtitle="$product->brand">
            <x-slot:actions>
                @if($product->isRefreshable())<form method="POST" action="{{ route('products.refresh', $product) }}">@csrf<x-icon-btn icon="sync" type="submit" class="!w-11 !h-11 !bg-white dark:!bg-slate-800" title="{{ __('messages.refresh_from_barcode') }}" aria-label="{{ __('messages.refresh_from_barcode') }}" /></form>@endif
                <x-icon-btn icon="edit" :href="route('products.edit', $product)" class="!w-11 !h-11 !bg-white dark:!bg-slate-800" title="{{ __('messages.edit') }}" aria-label="{{ __('messages.edit') }}" />
            </x-slot:actions>
        </x-back-header>

        <div class="grid lg:grid-cols-2 gap-3 items-start">
            <div class="min-w-0 space-y-3">
                @if($product->imageUrl() || $grade || $eco || $product->nova_group || $product->barcode || $product->category || $product->net_quantity || $product->serving_size || $product->description)
                <section class="{{ $card }}">
                    @if($product->imageUrl())<img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="w-full h-52 object-contain rounded-[22px] bg-white mb-4">@endif
                    @if($grade || in_array($eco, ['a','b','c','d','e'], true) || $product->nova_group)
                        <div class="space-y-3">
                            @if($grade)<div class="flex items-center gap-3"><x-nutri-score :grade="$grade" size="lg" class="shrink-0" /><div><div class="text-base font-medium text-gray-900 dark:text-white">{{ __('messages.nutri_score') }}</div><div class="{{ $sub }}">{{ __('messages.nutri_score_' . strtolower($grade)) }}</div></div></div>@endif
                            @if(in_array($eco, ['a','b','c','d','e'], true))<div class="flex items-center gap-3"><span class="{{ $big }} bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white">{{ strtoupper($eco) }}</span><div class="text-base font-medium text-gray-900 dark:text-white">{{ __('messages.eco_score') }}</div></div>@endif
                            @if($product->nova_group)<div class="flex items-center gap-3"><span class="{{ $big }} bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white">{{ $product->nova_group }}</span><div><div class="text-base font-medium text-gray-900 dark:text-white">{{ __('messages.nova_group') }}</div><div class="{{ $sub }}">{{ __('messages.nova_' . $product->nova_group) }}</div></div></div>@endif
                        </div>
                    @endif
                    <dl class="divide-y divide-gray-100 dark:divide-slate-700 text-[0.9375rem] {{ $grade || $product->nova_group ? 'mt-3' : '' }}">
                        @foreach(['barcode' => $product->barcode, 'category' => $product->category, 'net_quantity' => $product->net_quantity, 'serving_size' => $product->serving_size] as $key => $value)
                            @if($value)<div class="flex items-center justify-between gap-4 min-h-12"><dt class="text-gray-500 dark:text-slate-400">{{ __('messages.' . $key) }}</dt><dd class="font-medium text-gray-900 dark:text-white text-right">{{ $value }}</dd></div>@endif
                        @endforeach
                    </dl>
                    @if($product->description)<p class="{{ $sub }} mt-3 whitespace-pre-line">{{ $product->description }}</p>@endif
                    @if($product->last_synced_at)<p class="text-sm text-gray-500 dark:text-slate-400 mt-3">{{ __('messages.synced_at', ['date' => $product->last_synced_at->translatedFormat('j M Y')]) }}@if($product->is_edited) · {{ __('messages.manually_edited') }}@endif</p>@endif
                </section>
                @endif

                <section class="{{ $card }}">
                    <h2 class="{{ $h2 }}">{{ __('messages.purchase_history') }}</h2>
                    @if($product->purchases_count)<p class="{{ $sub }} mb-1">{{ $product->purchases_count === 1 ? __('messages.bought_once') : __('messages.bought_times', ['count' => $product->purchases_count]) }}@if($rhythm['every']) · {{ __('messages.bought_every', ['days' => $rhythm['every']]) }}@endif</p>@endif
                    @if($rhythm['every'] && $rhythm['next'])<p class="{{ $sub }} mb-1">{{ __('messages.expected_again', ['when' => $rhythm['next']->diffForHumans()]) }}</p>@endif
                    @if($openItems->isNotEmpty())
                        <div class="my-3 rounded-[22px] bg-amber-500 text-slate-900 px-4 py-2 flex flex-wrap items-center gap-x-3 text-[0.9375rem]"><span>{{ __('messages.on_a_list_now') }}:</span>@foreach($openItems as $item)<a href="{{ route('shopping-list.show', $item->shopping_list_id) }}" class="inline-flex items-center min-h-11 font-medium underline underline-offset-4">{{ $item->shoppingList?->name ?? __('messages.shopping_lists') }}</a>@endforeach</div>
                    @endif
                    @forelse($purchases as $purchase)
                        <div class="flex items-center gap-3 min-h-14 {{ $loop->first ? '' : 'border-t border-gray-100 dark:border-slate-700' }}">
                            <div class="min-w-0 flex-1"><div class="text-base font-medium text-gray-900 dark:text-white">{{ $purchase->purchased_at->translatedFormat('j M Y') }}</div><div class="text-sm text-gray-500 dark:text-slate-400 truncate">{{ collect([qty($purchase->quantity) . ' ' . \App\Support\Units::label($purchase->unit), $purchase->buyer?->name])->filter()->join(' · ') }}</div></div>
                            @if($purchase->price)<div class="text-base font-medium text-gray-900 dark:text-white tabular-nums">{{ money($purchase->price, auth()->user()->currency_code) }}</div>@endif
                        </div>
                    @empty
                        <p class="{{ $sub }} mt-2">{{ __('messages.never_bought') }}</p>
                    @endforelse
                </section>
            </div>

            <section class="{{ $card }}">
                <h2 class="{{ $h2 }}">{{ __('messages.nutrition_facts') }}</h2>
                @if($facts)
                    <p class="{{ $sub }}">{{ __('messages.per_100g') }}</p>
                    <dl class="mt-1 divide-y divide-gray-100 dark:divide-slate-700 text-[0.9375rem]">
                        @foreach($facts as $key => $value)<div class="flex items-center justify-between gap-3 min-h-12"><dt class="text-gray-500 dark:text-slate-400">{{ __('messages.nutrient_' . $key) }}</dt><dd class="font-medium text-gray-900 dark:text-white tabular-nums">{{ qty($value, 1) }} {{ $units[$key] ?? '' }}</dd></div>@endforeach
                    </dl>
                @else
                    <p class="{{ $sub }} mt-2">{{ __('messages.no_nutrition_yet') }}</p>
                    <x-btn variant="ghost" class="mt-3" :href="route('products.edit', $product)">{{ __('messages.add_manually') }}</x-btn>
                @endif
                @if($product->ingredients_text)<h3 class="text-base font-medium text-gray-900 dark:text-white mt-5 mb-1">{{ __('messages.product_ingredients') }}</h3><p class="{{ $sub }} leading-relaxed">{{ $product->ingredients_text }}</p>@endif
                @if(!empty($product->allergens))<div class="mt-3 flex flex-wrap gap-1.5">@foreach($product->allergens as $allergen)<span class="inline-flex items-center min-h-8 px-3 rounded-full bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300 text-sm font-medium">{{ ucfirst($allergen) }}</span>@endforeach</div>@endif
            </section>
        </div>
    </div>
@endsection
