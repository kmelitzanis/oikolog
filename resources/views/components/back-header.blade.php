{{-- The top of a page you go into and come back from. --}}
@props(['href', 'title', 'subtitle' => null])
<div {{ $attributes->class('flex items-center gap-3 mb-4 lg:mb-5') }}>
    <a href="{{ $href }}" aria-label="{{ __('messages.back') }}" class="w-11 h-11 rounded-full shrink-0 flex items-center justify-center bg-white dark:bg-slate-800 text-gray-900 dark:text-white hover:bg-gray-100 dark:hover:bg-slate-700 transition"><span class="material-icons-round" aria-hidden="true">arrow_back</span></a>
    <div class="flex-1 min-w-0">
        <h1 class="text-[1.5rem] lg:text-[2rem] leading-tight font-medium lg:font-normal tracking-[-0.035em] text-gray-900 dark:text-white truncate">{{ $title }}</h1>
        @if($subtitle)<p class="text-sm lg:text-[0.9375rem] text-gray-500 dark:text-slate-400 line-clamp-2">{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)<div class="flex items-center gap-2 shrink-0">{{ $actions }}</div>@endisset
</div>
