{{-- The save of a long form, always in view above the tab bar. --}}
<div {{ $attributes->class('sticky z-10 bottom-[calc(5.75rem+env(safe-area-inset-bottom))] lg:bottom-4 in-[[role=dialog]]:bottom-0') }}>
    <button type="submit" class="w-full min-h-14 rounded-full bg-amber-500 hover:bg-amber-400 text-slate-900 text-[1.0625rem] font-semibold shadow-[0_8px_24px_rgba(12,12,14,0.16)] transition">{{ $slot->isEmpty() ? __('messages.save') : $slot }}</button>
</div>
