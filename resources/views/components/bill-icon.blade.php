@props(['bill', 'late' => false])
<span {{ $attributes->class(['shrink-0 w-[42px] h-[42px] rounded-full flex items-center justify-center',
    $late ? 'bg-red-50 dark:bg-red-900/40 text-red-700 dark:text-red-300' : 'bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200']) }} aria-hidden="true">
    @if($bill->provider?->logo_url)
        <img src="{{ $bill->provider->logo_url }}" alt="" class="w-[30px] h-[30px] object-contain rounded-full bg-white">
    @else
        <span class="material-icons-round text-[20px]">{{ $bill->category?->icon ?? 'receipt' }}</span>
    @endif
</span>
