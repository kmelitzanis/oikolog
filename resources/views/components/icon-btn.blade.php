{{--
    40×40 icon action — the row-action vocabulary (pay, undo, edit, delete).

    &lt;x-icon-btn tone="pay" icon="check_circle" title="…" />
    &lt;x-icon-btn tone="undo" icon="undo" type="submit" />
    &lt;x-icon-btn tone="neutral" icon="edit" :href="route('bills.edit', $bill)" />
--}}
@props([
    'tone' => 'neutral',
    'icon' => 'more_horiz',
    'href' => null,
    'type' => 'submit',
])
@php
    $toneClass = match ($tone) {
        'pay'    => 'bg-slate-900 text-white hover:bg-slate-700 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200',
        'danger' => 'bg-gray-100 dark:bg-slate-700 text-red-700 dark:text-red-300 hover:bg-red-50 dark:hover:bg-red-900/30',
        default  => 'bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-slate-300 hover:bg-gray-200 dark:hover:bg-slate-600',
    };

    $classes = [
        'w-10 h-10 flex items-center justify-center rounded-full transition cursor-pointer',
        $toneClass,
    ];
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        <span class="material-icons-round" aria-hidden="true">{{ $icon }}</span>
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        <span class="material-icons-round" aria-hidden="true">{{ $icon }}</span>
    </button>
@endif
