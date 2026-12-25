{{--
    Empty state: a tile, a line of copy and the way forward. `quiet` is the
    smaller one, for an empty section inside a page that has other content.

    &lt;x-empty-state icon="restaurant_menu" :title="…" :text="…">&lt;x-btn>…&lt;/x-btn>&lt;/x-empty-state>
--}}
@props([
    'icon'  => null,
    'title' => null,
    'text'  => null,
    'quiet' => false,
])
<div {{ $attributes->class(['text-center', $quiet ? 'py-10' : 'py-12 px-4']) }}>
    @if($icon)
        <div @class([
            'mx-auto mb-4 flex items-center justify-center rounded-full',
            'w-16 h-16 bg-amber-500' => ! $quiet,
            'w-14 h-14 bg-gray-100 dark:bg-slate-700' => $quiet,
        ])>
                <span @class([
                    'material-icons-round text-3xl',
                    'text-slate-900' => ! $quiet,
                    'text-gray-700 dark:text-slate-200' => $quiet,
                ])>{{ $icon }}</span>
        </div>
    @endif

    @if($title)
        <h3 class="text-xl font-medium tracking-[-0.03em] text-gray-900 dark:text-white">{{ $title }}</h3>
    @endif
    @if($text)
        <p class="text-[0.9375rem] text-gray-500 dark:text-slate-400 mt-1.5 max-w-md mx-auto">{{ $text }}</p>
    @endif

    @if(trim($slot) !== '')
        <div class="mt-6 flex justify-center">{{ $slot }}</div>
    @endif
</div>
