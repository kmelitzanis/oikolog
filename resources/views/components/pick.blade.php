{{-- The control of an <x-row>: a bare select or input, aligned right. --}}
@props(['as' => 'select', 'type' => 'text'])
@php $c = 'min-w-0 w-full max-w-full bg-transparent border-0 outline-none text-right text-base sm:text-[0.9375rem] font-medium text-gray-900 dark:text-white rounded-lg focus-visible:ring-2 focus-visible:ring-amber-500 placeholder:font-normal placeholder:text-gray-400 dark:placeholder:text-slate-500'; @endphp
@if($as === 'select')
    <select {{ $attributes->class([$c, 'appearance-none truncate cursor-pointer dark:[&>option]:bg-slate-800']) }}>{{ $slot }}</select><span class="material-icons-round text-lg text-gray-400 dark:text-slate-500 self-center -mr-1.5 pointer-events-none" aria-hidden="true">expand_more</span>
@else
    <input type="{{ $type }}" {{ $attributes->class($c) }}>
@endif
