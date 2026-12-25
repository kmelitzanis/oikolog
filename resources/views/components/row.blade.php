{{--
    One line of a grouped form: the label left, the control right, the way a
    phone's own settings read. Use inside <x-rows>.
--}}
@props(['label', 'name' => null, 'hint' => null, 'switch' => false, 'required' => false])
<div {{ $attributes->class('px-[18px] py-2') }}>
    <label class="flex items-center gap-3 min-h-[42px] {{ $switch ? 'cursor-pointer' : '' }}">
        <span class="{{ $switch ? 'flex-1' : 'shrink-0 max-w-[45%]' }} min-w-0">
            <span class="block text-[0.9375rem] {{ $switch ? 'font-medium text-gray-900 dark:text-white' : 'text-gray-500 dark:text-slate-400' }}">{{ $label }}</span>
            @if($hint && $switch)<span class="block text-[0.8125rem] text-gray-500 dark:text-slate-400">{{ $hint }}</span>@endif
        </span>
        <span class="{{ $switch ? 'shrink-0 flex' : 'flex-1 min-w-0 flex justify-end' }}">{{ $slot }}</span>
    </label>
    @if($hint && ! $switch)<p class="text-[0.8125rem] text-gray-500 dark:text-slate-400 pb-1">{{ $hint }}</p>@endif
    @if($name) @error($name)<p class="text-[0.8125rem] text-red-700 dark:text-red-300 pb-1">{{ $message }}</p>@enderror @endif
</div>
