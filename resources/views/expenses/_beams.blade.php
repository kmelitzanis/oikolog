{{-- The month and the three before it. $light: on the amber top of a phone. --}}
<div class="grid grid-cols-4 gap-1.5 items-end">
    @foreach($months as $m)
        <a href="{{ $url($m['month']) }}" @if($loop->last) aria-current="page" @endif class="min-w-0 flex flex-col gap-1.5 text-center" aria-label="{{ $name($m['month']) }}: {{ money($m['total'], $currency) }}">
            <span class="text-[0.8125rem] tabular-nums {{ $light ? '' : 'text-gray-900 dark:text-white' }} {{ $loop->last ? 'font-medium' : '' }}">{{ num($m['total'], 0) }}</span>
            <span class="rounded-[18px] {{ $loop->last ? ($light ? 'bg-slate-900' : 'bg-slate-900 dark:bg-white') : ($light ? 'bg-white/60' : 'bg-gray-200 dark:bg-slate-600') }}" style="height: {{ 14 + round(56 * $m['total'] / $top) }}px"></span>
            <span class="text-[0.8125rem] {{ $light ? '' : 'text-gray-500 dark:text-slate-400' }}">{{ $m['month']->translatedFormat('M') }}</span>
        </a>
    @endforeach
</div>
