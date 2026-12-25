{{--
    Page header: title, optional sub-line, and a right-aligned actions slot.

    &lt;x-page-header :title="__('messages.recipes')" :subtitle="$count">
        &lt;x-slot:actions>
            &lt;x-btn :href="route('recipes.create')" icon="add">{{ __('messages.add_recipe') }}&lt;/x-btn>
        &lt;/x-slot:actions>
    &lt;/x-page-header>
--}}
@props([
    'title' => '',
    'subtitle' => null,
])
<div {{ $attributes->class(['flex flex-wrap items-center justify-between gap-3 mb-5']) }}>
    <div class="min-w-0">
        <h1 class="text-[1.75rem] lg:text-[2.5rem] leading-[1.1] font-normal tracking-[-0.045em] text-gray-900 dark:text-white">{{ $title }}</h1>
        @if($subtitle)
            <p class="text-[0.9375rem] text-gray-500 dark:text-slate-400 mt-1">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex items-center gap-2 min-w-0 max-sm:has-[form]:w-full">{{ $actions }}</div>
    @endisset
</div>
