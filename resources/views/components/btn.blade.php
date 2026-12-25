{{--
    Button. Renders an <a> when `href` is present, otherwise a <button>.

    &lt;x-btn href="/bills/create" icon="add">{{ __('messages.add_bill') }}&lt;/x-btn>
    &lt;x-btn variant="success" block icon="check_circle">Mark as Paid&lt;/x-btn>
    &lt;x-btn variant="ghost" type="button" @click="open = false">Cancel&lt;/x-btn>
--}}
@props([
    'variant' => 'primary',
    'size'    => 'md',
    'href'    => null,
    'icon'    => null,
    'block'   => false,
    'type'    => 'submit',
])
@php
    $variantClass = match ($variant) {
        // Anthracite: the choice that is not the page's main one.
        'dark', 'success' => 'bg-slate-900 hover:bg-slate-700 text-white dark:bg-white dark:hover:bg-slate-200 dark:text-slate-900',
        'danger'  => 'bg-red-50 dark:bg-red-900/20 hover:bg-red-100 dark:hover:bg-red-900/40 text-red-700 dark:text-red-300',
        'ghost'   => 'bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-900 dark:text-white',
        'outline' => 'bg-white dark:bg-slate-800 hover:bg-gray-100 dark:hover:bg-slate-700 text-gray-900 dark:text-white',
        // Amber carries anthracite ink, never white: it is far too light for
        // white text to clear contrast.
        default   => 'bg-amber-500 hover:bg-amber-400 text-slate-900',
    };

    $sizeClass = match ($size) {
        'sm' => 'min-h-9 px-3.5 text-[0.8125rem] gap-1',
        'lg' => 'min-h-14 px-6 text-base gap-2',
        default => 'min-h-11 px-5 py-2 text-[0.9375rem] gap-1.5',
    };

    $classes = [
        'inline-flex items-center justify-center rounded-full font-medium transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed disabled:pointer-events-none',
        $variantClass,
        $sizeClass,
        'w-full' => $block,
    ];
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if($icon)<span class="material-icons-round text-lg">{{ $icon }}</span>@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if($icon)<span class="material-icons-round text-lg">{{ $icon }}</span>@endif
        {{ $slot }}
    </button>
@endif
