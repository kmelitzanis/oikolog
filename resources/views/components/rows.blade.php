@props(['title' => null])
<div {{ $attributes }}>
    @if($title)<h2 class="text-sm text-gray-500 dark:text-slate-400 ml-1.5 mb-2">{{ $title }}</h2>@endif
    <div class="rounded-3xl bg-white dark:bg-slate-800 in-[[role=dialog]]:bg-gray-100 divide-y divide-gray-200 dark:divide-slate-700">{{ $slot }}</div>
</div>
